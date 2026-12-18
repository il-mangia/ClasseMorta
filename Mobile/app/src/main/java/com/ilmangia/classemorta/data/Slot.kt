package com.ilmangia.classemorta.data

import java.time.*

val days = listOf("Lunedì","Martedì","Mercoledì","Giovedì","Venerdì","Sabato","Domenica")
fun schoolTime(): LocalDateTime = LocalDateTime.now(ZoneId.of("Europe/Rome"))

data class Slot(val day: Int, val start: String, val end: String, val subject: String, val room: String) {
    val range get() = "$start – $end"
    fun active(now: LocalDateTime): Boolean {
        val time = now.toLocalTime().toString().take(5)
        return now.dayOfWeek.value == day && time >= start && time < end
    }
}
