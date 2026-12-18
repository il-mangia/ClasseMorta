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
import kotlin.coroutines.resume
import kotlin.coroutines.resumeWithException
import kotlin.coroutines.suspendCoroutine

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

    fun isLoggedIn(): Boolean {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        return !prefs.getString(KEY_COOKIE, null).isNullOrBlank()
    }

    fun logout() {
        val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
        prefs.edit().remove(KEY_COOKIE).apply()
    }

    suspend fun login(username: String, password: String): Result<Unit> = withContext(Dispatchers.IO) {
        try {
            val body = "username=${URLEncoder.encode(username, "UTF-8")}&password=${URLEncoder.encode(password, "UTF-8")}&remember=true"
            val response = request("POST", "/api/auth/login", body)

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
            nome = json.optString("nome", ""),
            cognome = json.optString("cognome", ""),
            classe_desc = json.optString("classe_desc", ""),
            school_name = json.optString("school_name", ""),
            sede_desc = json.optString("sede_desc", "")
        )
    }

    suspend fun getGrades(): Result<List<Grade>> = requestJsonArray("/api/classeviva/grades") { arr ->
        val list = mutableListOf<Grade>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Grade(
                subject = o.optString("subject", ""),
                value = o.optString("value", ""),
                date = o.optString("date", ""),
                description = o.optString("description", ""),
                period = o.optString("period", "")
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
                due_date = o.optString("due_date", ""),
                description = o.optString("description", "")
            ))
        }
        list
    }

    suspend fun getAgenda(): Result<List<Event>> = requestJsonArray("/api/classeviva/agenda") { arr ->
        val list = mutableListOf<Event>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Event(
                subject = o.optString("subject", o.optString("title", "")),
                title = o.optString("title", ""),
                date = o.optString("date", ""),
                description = o.optString("description", "")
            ))
        }
        list
    }

    suspend fun getLessons(): Result<List<Lesson>> = requestJsonArray("/api/classeviva/lessons") { arr ->
        val list = mutableListOf<Lesson>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Lesson(
                subject = o.optString("subject", ""),
                teacher = o.optString("teacher", ""),
                date = o.optString("date", ""),
                description = o.optString("description", ""),
                month = o.optString("month", "")
            ))
        }
        list
    }

    suspend fun getMaterials(): Result<List<Material>> = requestJsonArray("/api/classeviva/materials") { arr ->
        val list = mutableListOf<Material>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Material(
                id = o.optInt("id", 0),
                subject = o.optString("subject", ""),
                title = o.optString("title", ""),
                description = o.optString("description", ""),
                date = o.optString("date", ""),
                downloadUrl = o.optString("download_url", "")
            ))
        }
        list
    }

    suspend fun getNotices(): Result<List<Notice>> = requestJsonArray("/api/classeviva/notices") { arr ->
        val list = mutableListOf<Notice>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(Notice(
                id = o.optInt("id", 0),
                subject = o.optString("subject", ""),
                title = o.optString("title", ""),
                description = o.optString("description", ""),
                date = o.optString("date", ""),
                isRead = o.optBoolean("is_read", false),
                hasAttachment = o.optBoolean("has_attachment", false)
            ))
        }
        list
    }

    private suspend fun request(method: String, path: String, body: String? = null): Pair<Boolean, String?> = withContext(Dispatchers.IO) {
        try {
            val url = URL(BASE_URL + path)
            val conn = url.openConnection() as HttpURLConnection
            conn.requestMethod = method
            conn.connectTimeout = 12000
            conn.readTimeout = 20000
            conn.setRequestProperty("Accept", "application/json")

            if (method != "GET") {
                conn.setRequestProperty("Origin", BASE_URL)
                conn.setRequestProperty("Referer", "$BASE_URL/login")
            }

            val prefs = context.getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE)
            prefs.getString(KEY_COOKIE, null)?.let { conn.setRequestProperty("Cookie", it) }

            if (body != null) {
                conn.doOutput = true
                conn.setRequestProperty("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8")
                conn.outputStream.use { it.write(body.toByteArray()) }
            }

            val code = conn.responseCode
            val responseStream = if (code in 200..299) conn.inputStream else conn.errorStream
            val result = responseStream?.bufferedReader()?.use { it.readText() } ?: ""

            // Save cookie if set
            conn.headerFields["Set-Cookie"]?.firstOrNull()?.substringBefore(";")?.let { cookie ->
                prefs.edit().putString(KEY_COOKIE, cookie).apply()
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