package com.ilmangia.classemorta.data

import android.content.Context
import android.util.Log
import kotlinx.coroutines.Dispatchers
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
    private val session = MutableStateFlow(sessionCookie(listOfNotNull(prefs.getString(KEY_COOKIE, null))))
    val currentSession = session.asStateFlow()

    init {
        prefs.edit().remove("saved_username").remove("saved_password").apply()
    }

    @Synchronized
    fun logout(expected: String? = session.value) {
        if (expected != session.value) return
        prefs.edit().remove(KEY_COOKIE).apply()
        session.value = null
    }

    suspend fun login(username: String, password: String, remember: Boolean): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val body = "username=${URLEncoder.encode(username, "UTF-8")}&password=${URLEncoder.encode(password, "UTF-8")}&remember=$remember"
            val response = request("POST", "/api/auth/login", body, remember)

            if (response.first) {
                Result.success(Unit)
            } else {
                Result.failure(Exception(response.second ?: "Accesso non riuscito"))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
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
                subject = o.optString("subject", "Compito"),
                due_date = o.text("due_date"),
                description = o.text("description")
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

    suspend fun getLessons(): Result<List<Lesson>> = requestJsonArray("/api/classeviva/lessons") { arr ->
        val list = mutableListOf<Lesson>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Lesson(
                subject = o.text("subject"),
                teacher = o.text("teacher"),
                date = o.text("date"),
                description = o.text("description"),
                month = o.text("month")
            ))
        }
        list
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

    suspend fun timetable(): Result<List<Slot>> = requestJson("/api/timetable") { root ->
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
        val code = URLEncoder.encode(notice.code, "UTF-8")
        val url = URL("$BASE_URL/api/classeviva/noticeboard/${notice.id}/download?evtCode=$code")
        val conn = url.openConnection() as HttpURLConnection
        val cookie = session.value ?: error("Sessione scaduta")
        try {
            conn.instanceFollowRedirects = false
            conn.connectTimeout = 12000
            conn.readTimeout = 20000
            conn.setRequestProperty("Cookie", cookie)
            when (val status = conn.responseCode) {
                200 -> Unit
                401 -> { logout(cookie); error("Sessione scaduta") }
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
        } finally {
            conn.disconnect()
        }
    }

    private suspend fun request(method: String, path: String, body: String? = null, remember: Boolean = false): Pair<Boolean, String?> = withContext(Dispatchers.IO) {
        val conn = URL(BASE_URL + path).openConnection() as HttpURLConnection
        try {
            conn.instanceFollowRedirects = false
            conn.requestMethod = method
            conn.connectTimeout = 12000
            conn.readTimeout = 20000
            conn.setRequestProperty("Accept", if (path == "/bacheca") "text/html" else "application/json")

            if (method != "GET") {
                conn.setRequestProperty("Origin", BASE_URL)
                conn.setRequestProperty("Referer", "$BASE_URL/login")
            }

            val sentCookie = session.value
            sentCookie?.let { conn.setRequestProperty("Cookie", it) }

            if (body != null) {
                conn.doOutput = true
                conn.setRequestProperty("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8")
                conn.outputStream.use { it.write(body.toByteArray()) }
            }

            val code = conn.responseCode
            val responseStream = if (code in 200..299) conn.inputStream else conn.errorStream
            val result = responseStream?.bufferedReader()?.use { it.readText() } ?: ""

            if (path == "/api/auth/login" && code in 200..299) {
                val headers = conn.headerFields.entries
                    .filter { it.key.equals("Set-Cookie", ignoreCase = true) }
                    .flatMap { it.value }
                val cookie = sessionCookie(headers)
                if (cookie == null || !JSONObject(result).optBoolean("success")) {
                    return@withContext false to "Sessione non ricevuta. Riprova."
                }
                prefs.edit().putString(KEY_COOKIE, cookie.takeIf { remember }).apply()
                session.value = cookie
            } else if (code == 401) {
                logout(sentCookie)
            }

            if (code !in 200..299) {
                val detail = try {
                    JSONObject(result).optString("detail", "Richiesta fallita")
                } catch (_: Exception) {
                    "Richiesta fallita (HTTP $code)"
                }
                Pair(false, detail)
            } else {
                Pair(true, result)
            }
        } catch (e: Exception) {
            Log.e("ApiService", "Request failed", e)
            Pair(false, e.message)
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
