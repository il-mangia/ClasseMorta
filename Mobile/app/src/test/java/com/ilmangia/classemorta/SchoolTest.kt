package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import java.time.LocalDateTime
import org.junit.Assert.*
import org.junit.Test

class SchoolTest {
    @Test fun overallAveragesSubjectsEqually() {
        val votes = listOf(Grade("Arte","6"),Grade("Arte","9",weight=0.5),Grade("Inglese","10"))
        assertEquals(8.5,votes.overall()!!,0.001)
    }

    @Test fun ignoredGradesDoNotDistortAverage() {
        val votes = listOf(Grade(value="6½"),Grade(value="7,5"),Grade(value="2",excluded=true),
            Grade(value="4",weight=0.0),Grade(value="1",canceled=true),Grade(value="NC",decimal=0.0))
        assertEquals(7.0,votes.mean()!!,0.001)
        assertNull(emptyList<Grade>().overall())
        assertEquals(9.0, Grade(value="DS",excluded=true).score!!,0.001)
    }

    @Test fun lessonsIncludeStartAndExcludeEnd() {
        val lesson = Slot(1,"09:00","10:00","Storia","B1")
        val start = LocalDateTime.parse("2026-12-14T09:00")
        assertTrue(lesson.active(start))
        assertFalse(lesson.active(start.minusMinutes(1)))
        assertFalse(lesson.active(start.plusHours(1)))
        assertFalse(lesson.active(start.plusDays(1)))
    }
}
