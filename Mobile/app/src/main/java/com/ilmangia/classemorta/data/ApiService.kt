package com.ilmangia.classemorta.data

import android.content.Context
import android.util.Log
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL
import java.net.URLEncoder
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow

class ApiService(private val context: Context) {

    companion object {
        private const val BASE_URL = "https://classemorta.netsons.org"
        private const val PREFS_NAME = "session"
        private const val KEY_COOKIE = "cookie"

        @Volatile private var INSTANCE: ApiService? = null
        fun getInstance(context: Context): ApiService {
            return INSTANCE ?: synchronized(this) {
                INSTANCE ?: ApiService(context.applicationContext).also { INSTANCE = it }
            }
        }
    }

    private val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
    private val vault = LoginVault(prefs)
    private val session = MutableStateFlow(vault.read()?.cookie ?: sessionCookie(listOfNotNull(prefs.getString(KEY_COOKIE, null))))
    val currentSession = session.asStateFlow()
    private val authentication = Mutex()
    @Volatile private var generation = 0L
    private var lastAttempt = 0L
    internal val accountEpoch get() = generation

    init {
        prefs.edit().remove("saved_username").remove("saved_password").apply()
    }

    @Synchronized
    fun logout() {
        generation++
        session.value = null
        vault.clear()
        RegisterWorker.stop(context)
    }

    suspend fun login(username: String, password: String, remember: Boolean): Result<Unit> =
        withContext(Dispatchers.IO) {
            authentication.withLock {
                val result = authenticate(username,password,remember,generation)
                if (result.isSuccess) {
                    lastAttempt = 0
                    RegisterWorker.stop(context)
                }
                result
            }
        }

    private fun authenticate(username: String, password: String, remember: Boolean, epoch: Long): Result<Unit> {
        val body = "username=${URLEncoder.encode(username, "UTF-8")}&password=${URLEncoder.encode(password, "UTF-8")}&remember=$remember"
        return try {
            val (ok, response) = exchange("POST", "/api/auth/login", body, null)
            if (!ok || response == null) return Result.failure(Exception(response ?: "Accesso non riuscito"))
            synchronized(this) {
                check(generation == epoch) { "Accesso annullato" }
                if (remember) vault.save(SavedLogin(username,password,response)) else vault.clear()
                session.value = response
            }
            Result.success(Unit)
        } catch (_: Unauthorized) {
            synchronized(this) { if (epoch == generation) logout() }
            Result.failure(Exception("Credenziali non valide. Accedi di nuovo."))
        } catch (_: Exception) {
            Result.failure(Exception("Non è stato possibile salvare l’accesso in modo sicuro."))
        }
    }

    private suspend fun renew(expired: String, epoch: Long): String? = authentication.withLock {
        if (generation != epoch) return@withLock null
        if (session.value != expired) return@withLock session.value
        val saved = vault.read()
        if (saved == null) {
            synchronized(this) { if (generation == epoch) logout() }
            return@withLock null
        }
        val now = android.os.SystemClock.elapsedRealtime()
        if (lastAttempt != 0L && now - lastAttempt < 60000) return@withLock null
        lastAttempt = now
        if (authenticate(saved.username,saved.password,true,epoch).isSuccess) session.value else null
    }

    suspend fun getProfile(): Result<Profile> = requestJson("/api/classeviva/profile") { json ->
        Profile(
            nome = json.text("nome"),
            cognome = json.text("cognome"),
            classe_desc = json.text("classe_desc"),
            school_name = json.text("school_name"),
            sede_desc = json.text("sede_desc")
        )
    }

    suspend fun getGrades(): Result<List<Grade>> = requestJsonArray("/api/classeviva/grades") { arr ->
        val list = mutableListOf<Grade>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Grade(
                id = o.text("id"),
                teacher = o.text("teacher").trim().takeUnless { it in setOf("—","-","null") }.orEmpty(),
                subject = o.text("subject"),
                value = o.text("value"),
                date = o.text("date"),
                description = o.text("description"),
                type = o.text("type"),
                decimal = o.optDouble("decimal_value").takeIf { it.isFinite() },
                weight = o.optDouble("weight_factor", 100.0) / 100.0,
                canceled = o.optBoolean("canceled"),
                excluded = o.optBoolean("no_average") || o.text("color").equals("blue", true),
                period = o.text("period")
            ))
        }
        list
    }

    suspend fun getHomework(): Result<List<Homework>> = requestJsonArray("/api/classeviva/homework") { arr ->
        val list = mutableListOf<Homework>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Homework(
                subject = o.text("subject").ifBlank { "Compito" },
                due_date = o.text("due_date"),
                description = o.text("description"),
                completed = o.optBoolean("completed"),
                assigned = o.text("date").take(10)
            ))
        }
        list
    }

    suspend fun getAgenda(): Result<List<Event>> = requestJsonArray("/api/classeviva/agenda") { arr ->
        val list = mutableListOf<Event>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Event(
                subject = o.optString("subject", o.text("title")),
                title = o.text("title"),
                date = o.text("date"),
                description = o.text("description")
            ))
        }
        list
    }

    private val register = NetsonsRegister { path ->
        val (ok, html) = request("GET", path)
        if (!ok || html.isNullOrBlank()) error(html ?: "Netsons non ha restituito la pagina")
        html
    }

    private suspend fun <T> readRegister(load: suspend () -> T): Result<T> = withContext(Dispatchers.IO) {
        try {
            Result.success(load())
        } catch (e: kotlinx.coroutines.CancellationException) {
            throw e
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getLessons(month: java.time.YearMonth? = null) = readRegister { register.lessons(month) }

    suspend fun attendance() = readRegister { register.attendance() }

    suspend fun calendar(month: java.time.YearMonth) = requestJson("/api/classeviva/calendar?month=$month") { root ->
        val days = root.getJSONArray("days")
        val entries = mutableListOf<Plan>()
        for (i in 0 until days.length()) {
            val day = days.getJSONObject(i)
            val date = java.time.LocalDate.parse(day.getString("date"))
            for (key in listOf("events", "homework")) {
                val rows = day.optJSONArray(key) ?: continue
                for (j in 0 until rows.length()) {
                    val row = rows.getJSONObject(j)
                    val task = key == "homework"
                    val title = row.text("subject").ifBlank { row.text("title") }.ifBlank { if (task) "Compito" else "Evento" }
                    val details = row.text("description").ifBlank { row.text("title") }
                    entries.add(Plan(date, task, title, if (details == title) "" else details, row.text("time"),
                        homeworkId = if (task) row.text("id") else "", completed = task && row.optBoolean("completed")))
                }
            }
        }
        entries.sortedWith(compareBy({ it.date }, { it.time }))
    }

    suspend fun todos() = requestJsonArray("/api/todos") { rows ->
        List(rows.length()) { i ->
            val row = rows.getJSONObject(i)
            Todo(row.getLong("id"), row.getString("title"), row.getBoolean("completed"),
                row.text("due_date").take(10), row.text("description"),row.optInt("priority"))
        }.sortedBy { it.done }
    }

    suspend fun saveTodo(title: String, existing: Todo? = null, done: Boolean? = null,
                         due: String = existing?.due.orEmpty(), priority: Int = existing?.priority ?: 0): Result<Unit> {
        val data = JSONObject()
        if (done == null) data.put("title", title).put("priority",priority)
            .put("due_date",due.ifBlank { null } ?: JSONObject.NULL) else data.put("completed", done)
        val (ok, detail) = request(if (existing == null) "POST" else "PATCH",
            "/api/todos" + (existing?.let { "/${it.id}" } ?: ""), data.toString())
        return if (ok) Result.success(Unit) else Result.failure(Exception(detail))
    }

    suspend fun deleteTodo(todo: Todo): Result<Unit> {
        val (ok, detail) = request("DELETE", "/api/todos/${todo.id}")
        return if (ok) Result.success(Unit) else Result.failure(Exception(detail))
    }

    suspend fun getMaterials(): Result<List<Material>> = requestJsonArray("/api/classeviva/didactics") { teachers ->
        val list = mutableListOf<Material>()
        for (i in 0 until teachers.length()) {
            val teacher = teachers.optJSONObject(i) ?: continue
            val folders = teacher.optJSONArray("folders") ?: continue
            for (j in 0 until folders.length()) {
                val folder = folders.optJSONObject(j) ?: continue
                val contents = folder.optJSONArray("contents") ?: continue
                for (k in 0 until contents.length()) {
                    val item = contents.optJSONObject(k) ?: continue
                    list.add(Material(
                        id = item.optInt("id"),
                        subject = teacher.text("subject").ifBlank { teacher.text("teacher_name") },
                        title = item.text("name"),
                        description = folder.text("name"),
                        date = item.text("share_dt").take(10),
                        downloadUrl = item.text("url")
                    ))
                }
            }
        }
        list
    }

    private fun JSONObject.text(key: String) = if (isNull(key)) "" else optString(key)

    internal suspend fun notes() = readRegister { register.notes() }

    suspend fun getNotices(): Result<List<Notice>> = requestJsonArray("/api/classeviva/noticeboard") { arr ->
        val list = mutableListOf<Notice>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Notice(
                id = o.optLong("id"),
                code = o.text("evtCode").ifBlank { "CF" },
                subject = o.text("category"),
                title = o.text("title"),
                description = o.text("message"),
                date = o.text("date"),
                isRead = o.optBoolean("read", false),
                hasAttachment = o.optBoolean("has_attachment") || (o.optJSONArray("attachments")?.length() ?: 0) > 0
            ))
        }
        list
    }

    suspend fun timetable(): Result<List<Slot>> {
        val epoch = generation
        return readSlots().onSuccess { slots ->
            synchronized(this) {
                if (epoch == generation && session.value != null) LessonAlerts.update(context,slots)
            }
        }
    }

    private suspend fun readSlots(): Result<List<Slot>> = requestJson("/api/timetable") { root ->
        val week = root.optJSONObject("timetable")?.optJSONArray("giorni") ?: JSONArray()
        val slots = mutableListOf<Slot>()
        for (i in 0 until week.length()) {
            val day = week.getJSONObject(i)
            val index = days.indexOfFirst { it.take(3).equals(day.text("giorno").take(3), true) } + 1
            val lessons = day.optJSONArray("lezioni") ?: continue
            for (j in 0 until lessons.length()) {
                val row = lessons.getJSONObject(j)
                fun time(key: String) = row.text(key).replace('.', ':').let {
                    if (it.length == 4) "0$it" else it.take(5)
                }
                slots.add(Slot(index, time("inizio"), time("fine"),
                    row.text("materia").ifBlank { "Intervallo" }, row.text("aula")))
            }
        }
        slots.sortedWith(compareBy({ it.day }, { it.start }))
    }

    suspend fun confirm(notice: Notice): Result<Unit> {
        val (ok, page) = request("GET", "/bacheca")
        if (!ok) return Result.failure(Exception(page))
        val csrf = Regex("""CM_CSRF_TOKEN\s*=\s*"([a-fA-F0-9]{64})"""").find(page.orEmpty())
            ?.groupValues?.get(1) ?: return Result.failure(Exception("Conferma non disponibile. Riprova."))
        val code = URLEncoder.encode(notice.code, "UTF-8")
        val (sent, message) = request("POST", "/api/classeviva/noticeboard/read",
            "notice_id=${notice.id}&evt_code=$code&csrf=$csrf")
        return if (sent) Result.success(Unit) else Result.failure(Exception(message))
    }

    suspend fun attachment(notice: Notice, file: java.io.File) = withContext(Dispatchers.IO) {
        authorized { cookie -> fetchAttachment(notice, file, cookie) }
    }

    private fun fetchAttachment(notice: Notice, file: java.io.File, cookie: String) {
        val code = URLEncoder.encode(notice.code, "UTF-8")
        fetchDocument(URL("$BASE_URL/api/classeviva/noticeboard/${notice.id}/download?evtCode=$code"),file,cookie,false)
    }

    suspend fun openMaterial(item: Material): android.content.Intent = withContext(Dispatchers.IO) {
        fun link(url: String): android.content.Intent {
            val uri = android.net.Uri.parse(url.trim())
            check(uri.scheme in listOf("https","http") && !uri.host.isNullOrBlank()) { "Link non valido" }
            return android.content.Intent(android.content.Intent.ACTION_VIEW,uri)
        }
        if (item.downloadUrl.isNotBlank()) return@withContext link(item.downloadUrl)
        check(item.id > 0) { "Materiale non disponibile" }
        val dir = java.io.File(context.cacheDir,"materials").apply { mkdirs() }
        dir.listFiles()?.filter { it.lastModified() < System.currentTimeMillis()-86400000L }?.forEach { it.delete() }
        val file = java.io.File.createTempFile("materiale_",".tmp",dir)
        try {
            val url = URL("$BASE_URL/api/classeviva/didactics/${item.id}/download")
            val (mime,redirect) = authorized { fetchDocument(url,file,it,true) }
            if (redirect != null) return@withContext link(redirect)
            val ext = android.webkit.MimeTypeMap.getSingleton().getExtensionFromMimeType(mime) ?: "bin"
            val target = java.io.File(dir,file.nameWithoutExtension + "." + ext)
            check(file.renameTo(target))
            val uri = androidx.core.content.FileProvider.getUriForFile(context,context.packageName+".materials",target)
            android.content.Intent(android.content.Intent.ACTION_VIEW).setDataAndType(uri,mime)
                .addFlags(android.content.Intent.FLAG_GRANT_READ_URI_PERMISSION)
        } finally { file.delete() }
    }

    private fun fetchDocument(url: URL, file: java.io.File, cookie: String, material: Boolean): Pair<String,String?> {
        val conn = url.openConnection() as HttpURLConnection

        try {
            conn.instanceFollowRedirects = false
            conn.connectTimeout = 12000
            conn.readTimeout = 20000
            conn.setRequestProperty("Cookie", cookie)
            when (val status = conn.responseCode) {
                200 -> Unit
                302 -> {
                    check(material) { "Reindirizzamento non previsto" }
                    return "" to requireNotNull(conn.getHeaderField("Location"))
                }
                401 -> throw Unauthorized()
                403 -> error("Accesso all’allegato negato (403). Verifica la conferma di lettura.")
                404 -> error("Allegato non trovato (404).")
                else -> error("Impossibile aprire l’allegato (HTTP $status).")
            }
            val mime = conn.contentType.orEmpty().substringBefore(';').trim().lowercase()
            check(mime != "text/html" && mime != "application/json") {
                "Il server non ha restituito un documento. Riprova."
            }
            conn.inputStream.use { input ->
                file.outputStream().use { out ->
                    val buffer = ByteArray(16384)
                    var size = 0
                    while (true) {
                        val n = input.read(buffer)
                        if (n < 0) break
                        size += n
                        check(size <= 32 * 1024 * 1024) { "Allegato troppo grande per l’anteprima" }
                        out.write(buffer, 0, n)
                    }
                    check(size > 0) { "Il server ha restituito un allegato vuoto." }
                }
            }
            return mime to null
        } finally {
            conn.disconnect()
        }
    }

    private suspend fun <T> authorized(block: (String) -> T): T {
        val epoch = generation
        return retryExpired(session.value, { renew(it, epoch) }, block)
    }

    private suspend fun request(method: String, path: String, body: String? = null): Pair<Boolean, String?> =
        withContext(Dispatchers.IO) {
            try {
                authorized { exchange(method, path, body, it) }
            } catch (_: Unauthorized) {
                false to "Sessione scaduta. Riprova tra poco."
            }
        }

    private fun exchange(method: String, path: String, body: String?, sentCookie: String?): Pair<Boolean, String?> {
        val conn = URL(BASE_URL + path).openConnection() as HttpURLConnection
        try {
            conn.instanceFollowRedirects = false
            conn.requestMethod = method
            conn.connectTimeout = 12000
            conn.readTimeout = 20000
            val webPage = path == "/bacheca" || path.startsWith("/lezioni?")
            conn.setRequestProperty("Accept", if (webPage) "text/html" else "application/json")

            if (method != "GET") {
                conn.setRequestProperty("Origin", BASE_URL)
                conn.setRequestProperty("Referer", "$BASE_URL/login")
            }


            sentCookie?.let { conn.setRequestProperty("Cookie", it) }

            if (body != null) {
                conn.doOutput = true
                conn.setRequestProperty("Content-Type", if (path.startsWith("/api/todos")) "application/json"
                    else "application/x-www-form-urlencoded; charset=UTF-8")
                conn.outputStream.use { it.write(body.toByteArray()) }
            }

            val code = conn.responseCode
            val responseStream = if (code in 200..299) conn.inputStream else conn.errorStream
            val result = responseStream?.bufferedReader()?.use { it.readText() } ?: ""

            if (code == 401 || (webPage && code in 300..399 &&
                    conn.getHeaderField("Location")?.substringBefore('?')?.endsWith("/login") == true)) {
                throw Unauthorized()
            }
            if (path == "/api/auth/login" && code in 200..299) {
                val headers = conn.headerFields.entries
                    .filter { it.key.equals("Set-Cookie", ignoreCase = true) }
                    .flatMap { it.value }
                val cookie = sessionCookie(headers)
                if (cookie == null || !JSONObject(result).optBoolean("success")) {
                    return false to "Sessione non ricevuta. Riprova."
                }
                return true to cookie
            }

            return if (code !in 200..299) {
                val detail = try {
                    JSONObject(result).optString("detail", "Richiesta fallita")
                } catch (_: Exception) {
                    "Richiesta fallita (HTTP $code)"
                }
                Pair(false, detail)
            } else {
                Pair(true, result)
            }
        } catch (e: Unauthorized) {
            throw e
        } catch (e: Exception) {
            Log.e("ApiService", "Request failed", e)
            return Pair(false, e.message)
        } finally {
            conn.disconnect()
        }
    }

    private suspend fun <T> requestJson(path: String, parser: (JSONObject) -> T): Result<T> {
        return withContext(Dispatchers.IO) {
            try {
                val (success, error) = request("GET", path)
                if (success) {
                    val json = JSONObject(error ?: "{}")
                    Result.success(parser(json))
                } else {
                    Result.failure(Exception(error))
                }
            } catch (e: Exception) {
                Result.failure(e)
            }
        }
    }

    private suspend fun <T> requestJsonArray(path: String, parser: (JSONArray) -> T): Result<T> {
        return withContext(Dispatchers.IO) {
            try {
                val (success, result) = request("GET", path)
                if (success) {
                    val json = JSONArray(result ?: "[]")
                    Result.success(parser(json))
                } else {
                    Result.failure(Exception(result))
                }
            } catch (e: Exception) {
                Result.failure(e)
            }
        }
    }
}
