package com.ilmangia.classemorta.ui.agenda

import android.graphics.Color
import android.view.Gravity
import android.widget.LinearLayout
import androidx.navigation.fragment.findNavController
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.time.*
import java.util.Locale

class AgendaFragment : SchoolScreen() {
    private var selected = schoolTime().toLocalDate()
    private var filter = 0
    private var job: Job? = null
    private val taskColor = Color.rgb(255,185,69)
    private val eventColor = Color.rgb(72,194,225)

    override fun load() {
        job?.cancel()
        job = scope.launch {
            val result = api.calendar(YearMonth.from(selected))
            body.removeAllViews()
            result.onSuccess { render(it) }.onFailure { body.message("Agenda non disponibile",true) }
        }
    }

    private fun render(entries: List<Plan>) {
        val today = schoolTime().toLocalDate()
        val month = YearMonth.from(selected)
        val byDate = entries.filter { filter == 0 || it.task == (filter == 1) }.groupBy { it.date }
        body.removeAllViews()
        fun select(date: LocalDate) {
            selected = date
            if (YearMonth.from(date) == month) render(entries) else {
                body.removeAllViews()
                body.label("Caricamento…",14,muted)
                load()
            }
        }
        val calendar = body.box(card=true,pad=8)
        val header = calendar.box(true)
        header.pill("‹") { select(month.minusMonths(1).atDay(1)) }.contentDescription = "Mese precedente"
        header.box(weight=true).label(month.heading(),17,WHITE,true,center=true)
        header.pill("›") { select(month.plusMonths(1).atDay(1)) }.contentDescription = "Mese successivo"
        val weekdays = calendar.box(true,gap=12)
        days.forEach { weekdays.box(weight=true).label(it.take(3).uppercase(),11,muted,true,center=true) }
        month.grid().chunked(7).forEach { week ->
            val row = calendar.box(true,gap=4)
            week.forEach { date ->
                val cell = row.box(weight=true)
                val items = byDate[date].orEmpty()
                val isCurrent = date == selected
                val ink = when {
                    isCurrent -> WHITE
                    YearMonth.from(date) != month -> Color.GRAY
                    date == today -> Color.rgb(255,130,117)
                    else -> WHITE
                }
                cell.label(date.dayOfMonth.toString(),15,ink,isCurrent,center=true).apply {
                    layoutParams = LinearLayout.LayoutParams(30.dp,30.dp).apply { gravity = Gravity.CENTER }
                    if (isCurrent) { setTextColor(WHITE); glass(0xFFAD2832.toInt(),15f,true) }
                }
                val dots = cell.box(true)
                dots.gravity = Gravity.CENTER
                dots.minimumHeight = 10.dp
                items.map { it.task }.distinct().forEach { task ->
                    val dot = android.view.View(ctx)
                    dot.background = shape(if (task) taskColor else eventColor,4)
                    dots.addView(dot, LinearLayout.LayoutParams(5.dp,5.dp).apply { setMargins(2.dp,0,2.dp,0) })
                }
                cell.contentDescription = date.toString().shortDate() + ", " + items.size + " impegni"
                cell.setOnClickListener { select(date) }
            }
        }
        val filters = android.widget.HorizontalScrollView(ctx).apply { isHorizontalScrollBarEnabled = false }
        val actions = LinearLayout(ctx)
        filters.addView(actions)
        body.addView(filters)
        filters.setPadding(0,8.dp,0,0)
        actions.pill("Oggi") { select(today) }
        listOf("Tutti","Compiti","Eventi").forEachIndexed { index, text ->
            actions.pill(text,filter == index) { filter = index; render(entries) }.apply {
                textSize = 13f
                setPadding(9.dp,9.dp,9.dp,9.dp)
            }
        }
        val dates = (byDate.keys.filter { it > selected } + selected).sorted()
        for (day in dates) {
            val name = if (day == today) "Oggi" else days[day.dayOfWeek.value-1]
            body.label("$name  ·  " + day.toString().shortDate(),14,muted,true,17,true)
            val items = byDate[day].orEmpty()
            if (items.isEmpty()) body.label("Nessun impegno",14,muted,gap=8,center=true)
            else {
                val list = body.box(card=true,gap=8,pad=10)
                items.forEach { item ->
                    val row = list.box(true,pad=5)
                    val color = if (item.task) taskColor else eventColor
                    row.label("●  ",16,color)
                    val text = row.box(weight=true)
                    text.label(if (item.task) "COMPITO" else "EVENTO",11,color,true)
                    text.label(item.title,16,WHITE,true,2)
                    if (item.details.isNotBlank()) text.label(item.details,14,muted,gap=2)
                    if (item.time.isNotBlank()) row.label(item.time,13,muted)
                }
            }
        }
    }
}
