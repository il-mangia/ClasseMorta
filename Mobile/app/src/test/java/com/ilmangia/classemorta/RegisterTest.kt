package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import org.junit.Assert.*
import org.junit.Test

class RegisterTest {
    @Test fun registerChecksEveryFiveMinutesWithoutOfflineBursts() {
        assertEquals(listOf(5L,10L,15L),intermediateChecks + REGISTER_INTERVAL)
        val last = 1_000_000L
        assertTrue(checkDue(0,last))
        assertFalse(checkDue(last,last + 30_000))
        assertTrue(checkDue(last,last + 300_000))
        assertTrue(checkDue(last,last - 1))
    }

    @Test fun allHalfGradesHaveThreeDistinctJokes() {
        assertEquals((2..20).toSet(), jokes.keys)
        assertEquals(57, jokes.values.flatten().distinct().size)
        for ((key, lines) in jokes) {
            assertEquals(3,lines.size)
            val item = Grade(subject = "STORIA", decimal = key / 2.0).notification()
            assertEquals("Nuovo Voto In STORIA",item.title)
            assertTrue(item.message in lines)
        }
    }

    @Test fun recognizesItalianGradesAndLetters() {
        for (value in listOf("9,5","9½","9.5")) {
            assertTrue(Grade(value=value).notification().message in jokes.getValue(19))
        }
        assertTrue(Grade(value="DS").notification().message in jokes.getValue(18))
        assertEquals("NC",Grade(value="NC").notification().message)
    }

    @Test fun baselineIsSilentAndDuplicatesAreIgnored() {
        assertTrue(unseen(null,listOf("a","b")).isEmpty())
        assertEquals(setOf("c"), unseen(setOf("a","b"), listOf("a","c","c")))
        assertEquals(setOf("a"), unseen(emptySet(),listOf("a")))
        assertTrue(unseen(setOf("a","b"),listOf("b","a")).isEmpty())
    }

    @Test fun randomMessageDoesNotChangeIdentity() {
        val vote = Grade(id="42",subject="Italiano",value="9")
        assertEquals(vote.notification().key,vote.copy(value="10").notification().key)
    }
}
