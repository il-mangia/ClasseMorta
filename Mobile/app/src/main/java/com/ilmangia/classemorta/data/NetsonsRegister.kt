package com.ilmangia.classemorta.data

import org.jsoup.Jsoup
import org.jsoup.nodes.Element
import java.time.YearMonth

// The PHP site serves these three sections as paginated HTML (templates/lezioni.php).
internal class NetsonsRegister(private val get: suspend (String) -> String) {
    private suspend fun pages(section: String, month: YearMonth? = null,
                              firstOnly: Boolean = false): List<Element> {
        val pages = mutableListOf<Element>()
        val path = "/lezioni?sezione=$section" + (month?.let { "&mese=$it" } ?: "")
        do {
            val number = pages.size + 1
            check(number <= 100) { "Troppe pagine nel registro" }
            val html = get("$path&pagina=$number")
            val root = Jsoup.parse(html).selectFirst("section[aria-labelledby=record-heading]")
                ?: error("Pagina del registro non riconosciuta su Netsons")
            check(root.selectFirst("div[role=alert]") == null) { "ClasseViva non ha restituito i dati. Riprova." }
            pages.add(root)
            if (firstOnly) break
            val next = root.select("nav a[href]").any { it.text().startsWith("Successiva", true) }
        } while (next)
        return pages
    }

    private fun List<Element>.records(emptyMessage: String): List<Element> {
        val rows = flatMap { it.select("ul > li").filter { li -> li.selectFirst("h3") != null } }
        check(rows.isNotEmpty() || first().text().contains(emptyMessage, true)) {
            "Formato del registro non riconosciuto su Netsons"
        }
        return rows
    }

    private fun Element.date() = selectFirst("time[datetime]")?.attr("datetime").orEmpty().take(10)

    suspend fun lessons(month: YearMonth?): List<Lesson> {
        val pages = pages("lezioni",month,firstOnly = month == null)
        val hour = Regex("""(\d+)\s*ª\s*ora""")
        return pages.records("Nessuna lezione").flatMap { row ->
            val subject = row.selectFirst("h3")!!.text()
            val number = hour.find(row.selectFirst("p")?.text().orEmpty())?.groupValues?.get(1)?.toIntOrNull() ?: 0
            val teachers = row.select("div.grid > div")
            check(teachers.isNotEmpty()) { "Dettagli della lezione non riconosciuti" }
            teachers.map { teacher ->
                val author = teacher.selectFirst("i.fa-user")?.parent()?.text().orEmpty()
                val topic = teacher.selectFirst("p.whitespace-pre-wrap")?.wholeText()?.trim().orEmpty()
                Lesson(subject,author,row.date(),topic,number)
            }
        }
    }

    suspend fun attendance(): Attendance {
        val pages = pages("assenze")
        val first = pages.first()
        if (first.text().contains("Puoi consultare le assenze e le giustifiche nel Libretto Web",true)) {
            val reason = when {
                first.selectFirst("p[role=alert]") != null -> first.selectFirst("p[role=alert]")!!.text()
                first.selectFirst("button[value=grant]") != null ->
                    "Per vedere le assenze, verifica il consenso nella sezione Assenze di ClasseMorta."
                else -> "Netsons non mostra le assenze per questo profilo. Consulta il Libretto Web."
            }
            return Attendance(false,emptyList(),reason)
        }
        val rows = pages.records("Nessun evento da mostrare").map { row ->
            val badge = row.selectFirst("h3 span[title]")?.text()
            val type = when {
                badge == "Rb" -> "R"
                row.selectFirst("h3")!!.text().contains("parziale",true) -> "P"
                else -> badge.orEmpty()
            }
            val status = when (row.selectFirst("span.rounded-full")?.text()) {
                "Giustificata" -> "justified"
                "Da giustificare" -> "unjustified"
                "In approvazione" -> "pending"
                else -> "unknown"
            }
            Absence(type,row.date(),status)
        }
        return Attendance(true,rows)
    }

    suspend fun notes(): List<RegisterItem> = pages("note").records("Nessuna nota").map { row ->
        val title = row.selectFirst("h3")!!.text()
        val body = row.selectFirst("p.whitespace-pre-wrap")
        val text = body?.wholeText()?.trim().orEmpty().ifBlank { title }
        val author = body?.nextElementSibling()?.takeIf { it.tagName() == "p" }?.text().orEmpty()
        val heading = listOf(row.date(), title, author).filter { it.isNotBlank() }.joinToString(" • ")
        RegisterItem("note:$heading|$text", "Nuova Nota In Registro", text, heading)
    }
}
