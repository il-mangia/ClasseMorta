package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import org.junit.Assert.*
import org.junit.Test
import java.time.Instant

class LessonAlertsTest {
    private val first = Slot(1,"08:00","09:00","Italiano","A1")
    private val second = Slot(1,"09:10","10:10","Matematica","A2")
    private val week = listOf(second,Slot(1,"09:00","09:10","Intervallo",""),first)

    @Test fun alertIsTenMinutesBeforeEndEvenWithBreak() {
        val result = nextReminder(week,Instant.parse("2026-03-23T07:00:00Z"))!!
        assertEquals(Instant.parse("2026-03-23T07:50:00Z"),Instant.ofEpochMilli(result.at))
        assertEquals(second,result.next)
    }

    @Test fun noDuplicateAndRomeSummerTimeAfterWeekend() {
        val result = nextReminder(week,Instant.parse("2026-03-23T07:50:00Z"))!!
        assertEquals(Instant.parse("2026-03-30T06:50:00Z"),Instant.ofEpochMilli(result.at))
    }

    @Test fun noAlertForLastLessonOrInvalidSlot() {
        assertNull(nextReminder(listOf(first,second.copy(day=2),first.copy(end="")),Instant.EPOCH))
    }
}
