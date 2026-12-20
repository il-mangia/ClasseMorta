package com.ilmangia.classemorta.data

import java.time.*
import java.security.MessageDigest
import android.content.Context

private val assessment = Regex("""(?i)\b(verific\w*|interrogazion\w*|compito in classe|test|prova scritta|esame|progetto|consegna finale)\b""")
fun heavy(text: String) = assessment.containsMatchIn(text)
private fun String.normal() = uppercase().replace(Regex("[^A-Z0-9À-Ù]+")," ").trim()
private fun String.day() = runCatching { LocalDate.parse(take(10)) }.getOrNull()

fun nextClass(subject: String, week: List<Slot>, from: LocalDateTime, school: SchoolDays): Pair<LocalDate,Slot>? {
    val name = subject.normal()
    val candidates = week.filter {
        val other = it.subject.normal()
        name.isNotEmpty() && other.isNotEmpty() && (name == other ||
            (minOf(name.length,other.length) >= 5 && (name.startsWith("$other ") || other.startsWith("$name "))))
    }.sortedBy { it.start }
    if (candidates.isEmpty()) return null
    for (offset in 0L..180) {
        val d = from.toLocalDate().plusDays(offset)
        if (school.closed(d)) continue
        val slot = candidates.firstOrNull { it.day == d.dayOfWeek.value &&
            (offset > 0 || it.start > from.toLocalTime().toString().take(5)) }
        if (slot != null) return d to slot
    }
    return null
}

private fun String.digest() = MessageDigest.getInstance("SHA-256").digest(toByteArray())
    .joinToString("") { "%02x".format(it) }

fun Plan.homeworkKey() = if (homeworkId.isNotBlank()) "id:$homeworkId" else legacyKey()

// Retain checkmarks set before homework moved from Dashboard to Agenda.
fun Plan.legacyKey() = "$date|${listOf(title,details).filter { it.isNotBlank() }.distinct().joinToString(" — ")}".digest()

fun Plan.isDone(keys: Set<String>) = task && (homeworkKey() in keys || legacyKey() in keys ||
    (completed && "open:" + homeworkKey() !in keys))

fun Context.completedStudy() = sessionData.getStringSet("studied",emptySet()).orEmpty()

fun Context.markHomework(item: Plan, done: Boolean) {
    require(item.task)
    val keys = completedStudy().toMutableSet()
    val key = item.homeworkKey()
    keys.remove(item.legacyKey())
    keys.remove(key)
    keys.remove("open:$key")
    if (done) keys.add(key) else if (item.completed) keys.add("open:$key")
    sessionData.edit().putStringSet("studied",keys).apply()
}

fun Todo.current(today: LocalDate) = !done && (due.isBlank() || due.day()?.let { it >= today } == true)

fun conflicts(entries: List<Plan>, todos: List<Todo>): Map<LocalDate,Int> {
    val work = mutableSetOf<Pair<LocalDate,String>>()
    entries.filter { !it.personal && heavy(it.title+" "+it.details) }.forEach {
        work.add(it.date to (it.title+" "+it.details).normal())
    }
    todos.filter { !it.done && (it.priority == 2 || heavy(it.title)) }.forEach { t ->
        t.due.day()?.let { work.add(it to t.title.normal()) }
    }
    return work.groupingBy { it.first }.eachCount().filterValues { it >= 2 }
}
