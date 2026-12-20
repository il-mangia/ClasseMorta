package com.ilmangia.classemorta.data

import java.time.LocalDate
import java.time.YearMonth
import java.time.format.DateTimeFormatter
import java.util.Locale

data class Todo(val id: Long, val title: String, val done: Boolean, val due: String, val description: String, val priority: Int = 0)
data class Plan(val date: LocalDate, val task: Boolean, val title: String, val details: String, val time: String, val personal: Boolean = false,
                val homeworkId: String = "", val completed: Boolean = false)
data class Absence(val type: String, val date: String, val status: String)
data class Attendance(val available: Boolean, val items: List<Absence>, val reason: String = "")
val absenceNames = linkedMapOf("A" to "Assenze", "R" to "Ritardi", "P" to "Assenze parziali", "U" to "Uscite")
fun String.shortDate() = runCatching { LocalDate.parse(this).format(DateTimeFormatter.ofPattern("dd/MM/yyyy")) }.getOrDefault(this)
fun YearMonth.heading() = format(DateTimeFormatter.ofPattern("MMMM yyyy", Locale.ITALY)).replaceFirstChar { it.uppercase() }
fun YearMonth.grid(): List<LocalDate> {
    val offset = atDay(1).dayOfWeek.value - 1
    val start = atDay(1).minusDays(offset.toLong())
    return List((offset + lengthOfMonth() + 6) / 7 * 7) { start.plusDays(it.toLong()) }
}
fun List<Lesson>.byHour(): List<List<Lesson>> =
    sortedWith(compareByDescending<Lesson> { it.date }.thenByDescending { it.hour })
        .groupBy { it.date to it.hour }.values.toList()
