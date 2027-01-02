package com.ilmangia.classemorta.ui

import android.graphics.*
import android.os.Bundle
import android.view.*
import android.view.Gravity
import android.widget.*
import androidx.lifecycle.lifecycleScope
import androidx.navigation.fragment.findNavController
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.util.Locale

class TimetableFragment : SchoolScreen() {
    private var day = schoolTime().dayOfWeek.value.let { if (it == 7) 1 else it }
    private var topics = emptyMap<Slot,Pair<java.time.LocalDate,Lesson>>()

    // Test mode: force specific lessons to appear as "active" and "next" for visual verification
    // Set to true to test the borders without waiting for the actual current time
    private val TEST_MODE = true
    private val TEST_ACTIVE_INDEX = 1 // Which lesson index to mark as CURRENT (green neon glow)
    // TEST_NEXT_INDEX will be dynamically set to last lesson index to ensure visibility
    private var TEST_NEXT_INDEX = 3   // Which lesson index to mark as NEXT (amber border only)

    fun refreshTimetable() {
        body.removeAllViews()
        load()
    }

    override fun onSwipeRefresh() {
        refreshTimetable()
    }

    override fun load() {
        scope.launch {
            val recent = async { api.getLessons() }
            val result = api.timetable()
            val now = schoolTime()
            val school = SchoolDays.read(ctx)
            topics = recent.await().getOrNull().orEmpty()
                .filter { it.description.isNotBlank() && !it.description.startsWith("Nessun argomento",true) }
                .sortedWith(compareBy<Lesson> { it.date }.thenBy { it.hour })
                .mapNotNull { topic ->
                    val subject = topic.subject.substringBefore(" / ")
                    nextClass(subject,result.getOrNull().orEmpty(),now,school)?.let { (date,slot) ->
                        slot to (date to topic)
                    }
                }.toMap()
            body.removeAllViews()
            result.onSuccess { render(it); stopRefresh() }.onFailure { body.message("Orario non disponibile",true); stopRefresh() }
        }
    }

    private fun stopRefresh() {
        (requireView() as? SwipeRefreshLayout)?.isRefreshing = false
    }
    private fun render(list: List<Slot>) {
        body.removeAllViews()
        val weekDays = days.take(6) // Lunedì-Sabato, niente Domenica
        tabs(weekDays.map { it.take(3) }, day - 1) { day = it + 1; render(list) }
        body.label(weekDays[day - 1], 22, WHITE, true, 16)
        val lessons = list.filter { it.day == day }
        if (list.isEmpty()) return body.message("Nessun orario associato alla classe. Configuralo sul sito ClasseMorta.",true)
        if (lessons.isEmpty()) body.message("Nessuna lezione")
        // Ensure TEST_NEXT_INDEX is valid for current day's lessons
        if (TEST_MODE && lessons.size > 1) TEST_NEXT_INDEX = minOf(TEST_NEXT_INDEX, lessons.size - 1)
        for ((index, lesson) in lessons.withIndex()) {
            // outerBorderCard: outerPad=8dp for external borders, innerPad=14dp for content
            val card = body.outerBorderCard(gap=9, innerPad=14, outerPad=8)
            val isActive = if (TEST_MODE) index == TEST_ACTIVE_INDEX
                else lesson.active(schoolTime()) && !SchoolDays.read(ctx).closed(schoolTime().toLocalDate())
            val isNext = TEST_MODE && index == TEST_NEXT_INDEX
            when {
                isActive -> card.setBackgroundResource(R.drawable.timetable_active_card_background)
                isNext -> card.setBackgroundResource(R.drawable.timetable_card_background) // amber only
                else -> {} // default card_background from box(card=true)
            }
            val labelColor = if (isActive) Color.rgb(34,197,94) else muted
            val labelText = if (isActive) "   •   In corso" else if (isNext) "   •   Prossima" else ""
            card.label(lesson.range + labelText,14,labelColor,true)
            card.label(lesson.subject,18,WHITE,true,5)
            topics[lesson]?.let { (date,topic) ->
                card.label("Prossima lezione · " + date.toString().shortDate(),13,muted,true,8)
                card.label("Ultimo argomento · " + topic.description,14,WHITE,gap=5)
            }
            if (lesson.room.isNotBlank()) card.label("Aula " + lesson.room,14,muted,gap=3)
        }
    }
}
