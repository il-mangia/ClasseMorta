package com.ilmangia.classemorta

import android.content.Context
import android.graphics.Color
import android.os.Bundle
import android.view.Gravity
import android.view.View
import android.widget.*
import androidx.appcompat.app.AppCompatActivity
import org.json.JSONArray
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL
import java.net.URLEncoder
import java.util.concurrent.Executors

class MainActivity : AppCompatActivity() {
    // L'Activity non è ancora attached durante l'inizializzazione delle proprietà.
    // Creare il client qui causava il crash immediato all'avvio su alcuni device.
    private val api by lazy { ApiClient(applicationContext) }
    private val executor = Executors.newSingleThreadExecutor()
    private lateinit var content: LinearLayout
    private lateinit var status: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if (api.loggedIn()) showHome() else showLogin()
    }

    private fun base(): LinearLayout = LinearLayout(this).apply {
        orientation = LinearLayout.VERTICAL
        setPadding(24, 20, 24, 20)
        setBackgroundColor(Color.rgb(250, 247, 247))
    }

    private fun text(value: String, size: Float = 16f): TextView = TextView(this).apply {
        text = value; textSize = size; setTextColor(Color.rgb(35, 30, 30)); setPadding(0, 8, 0, 8)
    }

    private fun button(label: String, action: () -> Unit) = Button(this).apply {
        text = label; setOnClickListener { action() }
    }

    private fun showLogin() {
        val root = base(); root.gravity = Gravity.CENTER_HORIZONTAL
        root.addView(text("ClasseMorta", 30f)); root.addView(text("Il tuo registro, semplice.", 16f))
        val user = EditText(this).apply { hint = "Username ClasseViva"; inputType = 1 }
        val pass = EditText(this).apply { hint = "Password"; inputType = 0x81 }
        root.addView(user, LinearLayout.LayoutParams(-1, -2)); root.addView(pass, LinearLayout.LayoutParams(-1, -2))
        status = text(""); root.addView(status)
        root.addView(button("Accedi") {
            status.text = "Accesso in corso…"
            executor.execute { try { api.login(user.text.toString(), pass.text.toString()); runOnUiThread { showHome() } }
            catch (e: Exception) { runOnUiThread { status.text = e.message ?: "Accesso non riuscito" } } }
        })
        setContentView(root)
    }

    private fun showHome() {
        val root = base(); root.addView(text("ClasseMorta", 28f)); root.addView(text("Registro elettronico", 14f))
        val nav = LinearLayout(this).apply { orientation = LinearLayout.HORIZONTAL }
        listOf("Dashboard", "Voti", "Compiti", "Agenda").forEach { label -> nav.addView(button(label) { load(label) }, LinearLayout.LayoutParams(0, -2, 1f)) }
        root.addView(nav); status = text("Caricamento…"); root.addView(status)
        content = LinearLayout(this).apply { orientation = LinearLayout.VERTICAL }
        root.addView(content, LinearLayout.LayoutParams(-1, 0, 1f))
        root.addView(button("Esci") { api.logout(); showLogin() }); setContentView(root); load("Dashboard")
    }

    private fun load(section: String) {
        status.text = "Caricamento…"; content.removeAllViews()
        executor.execute {
            try {
                val endpoint = when (section) { "Voti" -> "/api/classeviva/grades"; "Compiti" -> "/api/classeviva/homework"; "Agenda" -> "/api/classeviva/agenda"; else -> "/api/classeviva/profile" }
                val json = api.get(endpoint)
                runOnUiThread { render(section, json) }
            } catch (e: Exception) {
                if (e.message?.contains("HTTP 401") == true) api.logout()
                runOnUiThread { status.text = e.message ?: "Errore di rete" }
            }
        }
    }

    private fun render(section: String, json: String) {
        status.text = ""
        if (section == "Dashboard") {
            val o = JSONObject(json); val name = listOf(o.optString("nome"), o.optString("cognome")).filter { it.isNotBlank() }.joinToString(" ")
            content.addView(text(if (name.isBlank()) "Bentornato!" else "Bentornato, $name", 24f))
            content.addView(text("Classe: ${o.optString("classe_desc", "—")}\nScuola: ${o.optString("school_name", o.optString("sede_desc", "—"))}"))
            content.addView(text("Scegli una sezione qui sopra per consultare i tuoi dati."))
        } else {
            val a = JSONArray(json); if (a.length() == 0) content.addView(text("Nessun dato disponibile."))
            for (i in 0 until a.length()) { val o = a.optJSONObject(i) ?: continue; content.addView(card(section, o)) }
        }
    }

    private fun card(section: String, o: JSONObject): View {
        val title = when (section) { "Voti" -> "${o.optString("subject", "Materia")}  ·  ${o.optString("value", "—")}"; "Compiti" -> o.optString("subject", "Compito"); else -> o.optString("subject", o.optString("title", "Evento")) }
        val detail = when (section) { "Voti" -> "${o.optString("date", "")}\n${o.optString("description", "")}"; "Compiti" -> "Scadenza: ${o.optString("due_date", "—")}\n${o.optString("description", "")}"; else -> "${o.optString("date", "")}\n${o.optString("description", o.optString("title", ""))}" }
        return TextView(this).apply { text = "$title\n$detail"; textSize = 16f; setTextColor(Color.DKGRAY); setPadding(18, 18, 18, 18); setBackgroundColor(Color.WHITE); val p = LinearLayout.LayoutParams(-1, -2); p.setMargins(0, 0, 0, 12); layoutParams = p }
    }
}

private class ApiClient(context: Context) {
    // Cambiare solo questa costante se il dominio di produzione varia.
    private val base = "https://classemorta.netsons.org"
    private val prefs = context.getSharedPreferences("session", Context.MODE_PRIVATE)
    fun loggedIn() = !prefs.getString("cookie", null).isNullOrBlank()
    fun logout() { prefs.edit().remove("cookie").apply() }
    fun login(user: String, password: String) { request("POST", "/api/auth/login", "username=${URLEncoder.encode(user, "UTF-8")}&password=${URLEncoder.encode(password, "UTF-8")}&remember=true"); if (!loggedIn()) throw Exception("Sessione non ricevuta") }
    fun get(path: String): String = request("GET", path, null)
    private fun request(method: String, path: String, body: String?): String {
        val c = URL(base + path).openConnection() as HttpURLConnection; c.requestMethod = method; c.connectTimeout = 12000; c.readTimeout = 20000; c.setRequestProperty("Accept", "application/json")
        if (method != "GET") {
            // ClasseMorta protegge le scritture verificando l'origine della richiesta.
            c.setRequestProperty("Origin", base)
            c.setRequestProperty("Referer", "$base/login")
        }
        prefs.getString("cookie", null)?.let { c.setRequestProperty("Cookie", it) }
        if (body != null) { c.doOutput = true; c.setRequestProperty("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8"); c.outputStream.use { it.write(body.toByteArray()) } }
        val code = c.responseCode; c.headerFields["Set-Cookie"]?.firstOrNull()?.substringBefore(";")?.let { prefs.edit().putString("cookie", it).apply() }
        val stream = if (code in 200..299) c.inputStream else c.errorStream
        val result = stream?.bufferedReader()?.use { it.readText() } ?: ""
        if (code !in 200..299) {
            val detail = try { JSONObject(result).optString("detail", "richiesta fallita") }
            catch (_: Exception) { "richiesta fallita" }
            throw Exception("HTTP $code: $detail")
        }
        return result
    }
}
