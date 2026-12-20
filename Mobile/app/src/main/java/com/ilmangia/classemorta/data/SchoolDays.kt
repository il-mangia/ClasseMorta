package com.ilmangia.classemorta.data

import android.content.Context
import java.time.*
import java.net.URL
import kotlinx.coroutines.*
import org.json.JSONArray

// Secondary schools, 2026/27. See docs/Mobile for sources and coverage.
data class Region(val name: String, val start: Int, val end: Int, val christmas: Int, val extra: String = "")
val regions = linkedMapOf(
    "" to Region("Solo festività nazionali",0,0,0),
    "AB" to Region("Abruzzo",16,9,23,"1207"),
    "BA" to Region("Basilicata",16,8,24),
    "CL" to Region("Calabria",15,8,23,"1102 1207"),
    "CM" to Region("Campania",15,8,23,"1102 1207 0208 0209"),
    "ER" to Region("Emilia-Romagna",15,5,24,"1102"),
    "FV" to Region("Friuli Venezia Giulia",14,9,23,"1207 0208 0209 0210"),
    "LA" to Region("Lazio",15,8,23),
    "LI" to Region("Liguria",14,8,23,"1207 0208 0209"),
    "LO" to Region("Lombardia",14,8,23,"0208 0209"),
    "MA" to Region("Marche",14,5,23),
    "MO" to Region("Molise",14,9,23,"1102 1207 0208 0209 0210 0531 0601"),
    "PI" to Region("Piemonte",14,10,23,"1207 0206 0207 0208 0209 0210"),
    "PU" to Region("Puglia",17,8,23,"1207"),
    "SA" to Region("Sardegna",16,8,23,"0209 0428"),
    "SI" to Region("Sicilia",15,10,24,"1102 1207 0107"),
    "TO" to Region("Toscana",15,10,24),
    "TR-BZ" to Region("Bolzano",7,16,24,"1102 1103 1104 1105 1106 1207 0208 0209 0210 0211 0212"),
    "TR-TN" to Region("Trento",10,8,23,"1102 1207 0208 0209 0331 0429 0430"),
    "UM" to Region("Umbria",14,8,23,"1102 1207"),
    "VA" to Region("Valle d’Aosta",10,9,24,"1102 1207 0130 0208 0209 0210"),
    "VE" to Region("Veneto",10,12,24,"1030 1031 1102 1207 0208 0209 0210 0429 0430 0531 0601")
)

val Context.schoolPrefs get() = getSharedPreferences("school",0)
val Context.regionCode get() = schoolPrefs.getString("region","").orEmpty()
fun Context.week(): List<Slot> {
    val week = JSONArray(getSharedPreferences("session",0).getString("week","[]"))
    return List(week.length()) {
        val row = week.getJSONArray(it)
        Slot(row.getInt(0),row.getString(1),row.getString(2),row.getString(3),row.getString(4))
    }
}

class SchoolDays(val region: String, private val weekdays: Set<Int>, private val holidays: Set<String>) {
    fun closed(date: LocalDate): Boolean {
        val day = date.dayOfWeek.value
        if (day == 7 || (weekdays.isNotEmpty() && day !in weekdays)) return true
        val iso = date.toString()
        val md = iso.substring(5).replace("-","")
        if (iso in holidays || md in national) return true
        val r = regions[region] ?: return false
        if (region.isEmpty()) return false
        return when (date.year) {
            2026 -> (date.monthValue == 9 && date.dayOfMonth < r.start) ||
                (date.monthValue == 12 && date.dayOfMonth >= r.christmas) ||
                (date.monthValue >= 9 && md in r.extra.split(" "))
            2027 -> md <= "0106" || md in "0325".."0330" ||
                (date.monthValue <= 6 && md in r.extra.split(" ")) ||
                (date.monthValue == 6 && date.dayOfMonth > r.end) || date.monthValue in 7..8
            else -> false
        }
    }

    fun pause(date: LocalDate): Int {
        if (!closed(date)) return 0
        val left = (1L..180).firstOrNull { !closed(date.plusDays(it)) } ?: return 0
        val prior = (1L..2).takeWhile { closed(date.minusDays(it)) }.size
        return if (left + prior >= 3) left.toInt() else 0
    }

    companion object {
        private val national = setOf("0101","0106","0425","0501","0602","0815","1004","1101","1208","1225","1226")
        fun read(c: Context): SchoolDays {
            val days = c.week().map { it.day }.filter { it in 1..6 }.toSet()
            val code = c.regionCode
            return SchoolDays(code,days,c.schoolPrefs.getStringSet("days_$code",emptySet()).orEmpty())
        }

        suspend fun refresh(c: Context) = withContext(Dispatchers.IO) {
            val code = c.regionCode
            val today = schoolTime().toLocalDate()
            val prefs = c.schoolPrefs
            if (prefs.getLong("refresh_$code",0) > today.toEpochDay()-7) return@withContext
            val dates = mutableSetOf<String>()
            val query = "?countryIsoCode=IT&languageIsoCode=IT&validFrom=${today.minusDays(60)}&validTo=${today.plusDays(365)}"
            try {
                for (kind in listOf("PublicHolidays","SchoolHolidays")) {
                    if (code.isEmpty() && kind == "SchoolHolidays") continue
                    val area = if (code.isEmpty()) "" else "&subdivisionCode=IT-$code"
                    val connection = URL("https://openholidaysapi.org/$kind$query$area").openConnection()
                    connection.connectTimeout = 5000
                    connection.readTimeout = 7000
                    val rows = JSONArray(connection.getInputStream().bufferedReader().use { it.readText() })
                    for (i in 0 until rows.length()) {
                        val row = rows.getJSONObject(i)
                        if (code.isEmpty() && !row.optBoolean("nationwide")) continue
                        val label = row.optJSONArray("name")?.toString().orEmpty()
                        if (Regex("inizio|fine delle lezioni|primo giorno|ultimo giorno",RegexOption.IGNORE_CASE).containsMatchIn(label)) continue
                        var d = LocalDate.parse(row.getString("startDate"))
                        val end = LocalDate.parse(row.getString("endDate"))
                        while (d <= end && d <= today.plusDays(365)) {
                            dates.add(d.toString())
                            d = d.plusDays(1)
                        }
                    }
                }
                prefs.edit().putStringSet("days_$code",dates).putLong("refresh_$code",today.toEpochDay()).apply()
            } catch (e: CancellationException) { throw e }
            catch (_: Exception) { /* Keep the last complete calendar offline. */ }
        }
    }
}
