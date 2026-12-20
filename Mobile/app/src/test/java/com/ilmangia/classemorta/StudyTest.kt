package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import java.time.*
import org.junit.Assert.*
import org.junit.Test

class StudyTest {
    private val school = SchoolDays("LO",(1..5).toSet(),emptySet())
    private val now = LocalDateTime.parse("2026-12-22T15:00")
    private val week = listOf(Slot(4,"08:00","09:00","Inglese","101"),
        Slot(4,"09:00","10:00","Storia","102"))

    @Test fun onlyHomeworkCanBeCheckedAndSeparateAssignmentsStayIndependent() {
        val task = Plan(now.toLocalDate(),true,"Inglese","Esercizi","",homeworkId="10")
        val keys = setOf(task.homeworkKey())
        assertTrue(task.isDone(keys))
        assertTrue(task.isDone(setOf(task.legacyKey())))
        assertFalse(task.copy(homeworkId="11").isDone(keys))
        assertFalse(task.copy(task=false).isDone(keys))
        assertTrue(task.copy(completed=true).isDone(emptySet()))
        assertFalse(task.copy(completed=true).isDone(setOf("open:" + task.homeworkKey())))
        assertEquals("2027-01-07",nextClass(task.title,week,now,school)?.first.toString())
    }

    @Test fun personalTasksKeepUndatedButRemoveExpiredAndDone() {
        val item = Todo(1,"Zaino",false,"","")
        assertTrue(item.current(now.toLocalDate()))
        assertFalse(item.copy(done=true).current(now.toLocalDate()))
        assertFalse(item.copy(due="2026-12-21").current(now.toLocalDate()))
    }

    @Test fun regionalPausesAndWeekends() {
        val eve = LocalDate.parse("2026-12-23")
        assertEquals(15,school.pause(eve))
        assertEquals(1,school.pause(LocalDate.parse("2027-01-06")))
        assertFalse(SchoolDays("TO",emptySet(),emptySet()).closed(eve))
        assertEquals(0,school.pause(LocalDate.parse("2026-12-19")))
        assertEquals(22,regions.size)
        val reminder = nextReminder(week,Instant.parse("2026-12-22T12:00:00Z"),school)!!
        assertEquals(Instant.parse("2027-01-07T07:50:00Z"),Instant.ofEpochMilli(reminder.at))
    }

    @Test fun heavyWorkDeduplicatesAndExcludesPersonalCalendar() {
        val day = now.toLocalDate()
        val p = Plan(day,true,"Italiano","Verifica","",false)
        val task = Todo(1,"Relazione",false,day.toString(),"",2)
        assertEquals(mapOf(day to 2),conflicts(listOf(p,p.copy(title="Test medico",personal=true)),listOf(task)))
        assertTrue(conflicts(listOf(p,p),emptyList()).isEmpty())
    }
}
