package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.NetsonsRegister
import kotlinx.coroutines.runBlocking
import org.junit.Assert.*
import org.junit.Test
import java.time.YearMonth

class NetsonsRegisterTest {
    // Sections rendered by templates/lezioni.php with synthetic records.
    private fun page(name: String) = javaClass.getResource("/register/$name.html")!!.readText()

    @Test fun teachersKeepTheirOwnTopics() = runBlocking {
        val api = NetsonsRegister {
            assertEquals("/lezioni?sezione=lezioni&mese=2026-12&pagina=1",it)
            page("lezioni")
        }
        val lessons = api.lessons(YearMonth.of(2026,12))
        assertEquals(listOf("Docente A","Docente B"),lessons.map { it.teacher })
        assertEquals(listOf("Roma & Milano","Supporto"),lessons.map { it.description })
        assertTrue(lessons.all { it.date == "2026-12-18" && it.hour == 3 && it.subject == "Storia / Sostegno" })
    }

    @Test fun followsPagesAndCountsShortDelays() = runBlocking {
        val api = NetsonsRegister {
            val html = page("assenze")
            when (it) {
                "/lezioni?sezione=assenze&pagina=1" -> html.replace("</section>",
                    """<nav><a href="?pagina=2">Successiva →</a></nav></section>""")
                "/lezioni?sezione=assenze&pagina=2" -> html.replace("2026-12-18","2026-12-17")
                else -> error(it)
            }
        }
        val data = api.attendance()
        assertTrue(data.available)
        assertEquals(listOf("2026-12-18","2026-12-17"),data.items.map { it.date })
        assertTrue(data.items.all { it.type == "R" && it.status == "unjustified" })
    }

    @Test fun unavailableIsDifferentFromEmpty() = runBlocking {
        assertFalse(NetsonsRegister { page("disabled") }.attendance().available)
        val empty = NetsonsRegister { """<section aria-labelledby="record-heading">Nessun evento da mostrare</section>""" }.attendance()
        assertTrue(empty.available && empty.items.isEmpty())
        assertTrue(runCatching { NetsonsRegister { "<html>Login</html>" }.attendance() }.isFailure)
    }

    @Test fun readsNoteBodyAndAuthor() = runBlocking {
        val result = NetsonsRegister { page("note") }.notes().single()
        assertEquals("Nota di prova",result.message)
        assertEquals("2026-12-18 • Annotazione • Docente A",result.heading)
    }
}
