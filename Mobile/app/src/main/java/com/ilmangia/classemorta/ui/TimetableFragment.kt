package com.ilmangia.classemorta.ui

import android.graphics.*
import android.os.Bundle
import android.view.*
import android.widget.*
import androidx.lifecycle.lifecycleScope
import androidx.navigation.fragment.findNavController
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.util.Locale

class TimetableFragment : SchoolScreen() {
    private var day = schoolTime().dayOfWeek.value
    override fun load() {
        scope.launch {
            val result = api.timetable()
            body.removeAllViews()
            result.onSuccess { render(it) }.onFailure { body.message("Orario non disponibile",true) }
        }
    }
    private fun render(list: List<Slot>) {
        body.removeAllViews()
        tabs(days.map { it.take(3) },day-1) { day = it+1; render(list) }
        body.label(days[day-1],22,WHITE,true,16)
        val lessons = list.filter { it.day == day }
        if (list.isEmpty()) return body.message("Nessun orario associato alla classe. Configuralo sul sito ClasseMorta.",true)
        if (lessons.isEmpty()) body.message("Nessuna lezione")
        for (lesson in lessons) {
            val card = body.box(card=true,gap=9)
            val active = lesson.active(schoolTime())
            card.label(lesson.range + if (active) "   •   In corso" else "",14,if (active) 0xFFFF8076.toInt() else muted,true)
            card.label(lesson.subject,18,WHITE,true,5)
            if (lesson.room.isNotBlank()) card.label("Aula " + lesson.room,14,muted,gap=3)
        }
        body.pill("Aggiorna") { body.removeAllViews(); load() }
    }
}
