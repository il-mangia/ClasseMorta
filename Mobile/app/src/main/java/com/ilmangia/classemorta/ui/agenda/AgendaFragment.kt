package com.ilmangia.classemorta.ui.agenda

import android.graphics.Color
import android.view.Gravity
import android.view.View
import android.view.ViewGroup
import android.widget.LinearLayout
import android.widget.TextView
import androidx.cardview.widget.CardView
import androidx.navigation.fragment.findNavController
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.time.*
import java.util.Locale

class AgendaFragment : SchoolScreen() {
    private val requestCalendar = registerForActivityResult(androidx.activity.result.contract.ActivityResultContracts.RequestPermission()) { allowed ->
        ctx.schoolPrefs.edit().putBoolean("personal",allowed).apply()
        if (!allowed) android.widget.Toast.makeText(ctx,"Accesso negato. Puoi abilitarlo nelle impostazioni Android.",android.widget.Toast.LENGTH_LONG).show()
        load()
    }
    private var selected = schoolTime().toLocalDate()
    private var filter = 0
    private var job: Job? = null
    private val taskColor = Color.rgb(255,185,69)
    private val eventColor = Color.rgb(72,194,225)

    private var personalError = false
    private var schoolError = false
    private var tasks = emptyList<Todo>()
    private var resumedOnce = false
    private var highlightSubject: String? = null
    private var highlightDueDate: String? = null

    override fun onResume() {
        super.onResume()
        if (resumedOnce) load()
        resumedOnce = true
    }

    override fun onViewCreated(view: android.view.View, savedInstanceState: android.os.Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        // Get highlight arguments from navigation
        arguments?.let { args ->
            highlightSubject = args.getString("highlight_subject")
            highlightDueDate = args.getString("highlight_due_date")
        }
    }

    override fun load() {
        job?.cancel()
        job = scope.launch {
            val month = YearMonth.from(selected)
            val personal = async { personalCalendar(requireContext(),month) }
            val todos = async { api.todos() }
            val result = api.calendar(month)
            tasks = todos.await().getOrNull().orEmpty()
            schoolError = result.isFailure
            personalError = personal.await().isFailure
            render(result.getOrNull().orEmpty()+personal.await().getOrNull().orEmpty())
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
        val enabled = ctx.schoolPrefs.getBoolean("personal",false)
        val personal = body.box(true,gap=6)
        personal.pill(if (enabled && !personalError) "Nascondi personali" else "Collega calendario") {
            if (enabled && !personalError) {
                ctx.schoolPrefs.edit().putBoolean("personal",false).apply()
                load()
            } else requestCalendar.launch(android.Manifest.permission.READ_CALENDAR)
        }
        personal.pill("＋ Evento") {
            val start = selected.atTime(15,0).atZone(ZoneId.of("Europe/Rome")).toInstant().toEpochMilli()
            val intent = android.content.Intent(android.content.Intent.ACTION_INSERT,android.provider.CalendarContract.Events.CONTENT_URI)
                .putExtra(android.provider.CalendarContract.EXTRA_EVENT_BEGIN_TIME,start)
                .putExtra(android.provider.CalendarContract.EXTRA_EVENT_END_TIME,start+3600000)
            try { startActivity(intent) } catch (_: android.content.ActivityNotFoundException) {
                android.widget.Toast.makeText(ctx,"Nessun calendario installato",android.widget.Toast.LENGTH_LONG).show()
            }
        }
        if (schoolError) body.message("Agenda scolastica non disponibile",true)
        if (personalError) body.label("Calendario personale non accessibile",14,muted,gap=6)
        val completed = ctx.completedStudy()
        val week = ctx.week()
        val school = SchoolDays.read(ctx)
        val now = schoolTime()
        val busy = conflicts(entries.filterNot { it.isDone(completed) },tasks)
        val dates = ((byDate.keys + busy.keys.filter { YearMonth.from(it) == month }).filter { it > selected } + selected).distinct().sorted()

        // Highlight logic - find and highlight the matching item
        if (highlightSubject != null && highlightDueDate != null) {
            highlightMatchingItem(dates, byDate)
        }

        for (day in dates) {
            val name = if (day == today) "Oggi" else days[day.dayOfWeek.value-1]
            body.label("$name  ·  " + day.toString().shortDate(),14,muted,true,17,true)
            busy[day]?.let { body.label("⚠  $it impegni pesanti",14,accent,true,6,true) }
            val items = byDate[day].orEmpty()
            if (items.isEmpty()) body.label("Nessun impegno",14,muted,gap=8,center=true)
            else {
                val list = body.box(card=true,gap=8,pad=10)
                items.forEach { item ->
                    val row = list.box(true,pad=5)
                    val color = if (item.task) taskColor else eventColor
                    val done = item.isDone(completed)
                    if (item.task) {
                        val check = android.widget.CheckBox(ctx).apply {
                            isChecked = done
                            contentDescription = listOf(item.title,item.details).joinToString(" ")
                            buttonTintList = android.content.res.ColorStateList.valueOf(if (done) accent else taskColor)
                            setOnClickListener {
                                ctx.markHomework(item,isChecked)
                                render(entries)
                            }
                        }
                        row.addView(check)
                        row.setOnClickListener { check.performClick() }
                    } else row.label("●  ",16,color)
                    val text = row.box(weight=true)
                    text.label(if (item.personal) "PERSONALE" else if (done) "COMPITO FATTO" else if (item.task) "COMPITO" else "EVENTO",11,color,true)
                    val title = text.label(item.title,16,if (done) muted else WHITE,true,2)
                    if (done) title.paintFlags = title.paintFlags or android.graphics.Paint.STRIKE_THRU_TEXT_FLAG
                    if (item.details.isNotBlank()) text.label(item.details,14,muted,gap=2)
                    if (item.task && !done) {
                        nextClass(item.title,week,now,school)?.let { (date,slot) ->
                            text.label("Prossima ora · " + date.toString().shortDate() + " · " + slot.start +
                                if (slot.room.isBlank()) "" else " · " + slot.room,12,muted,gap=4)
                        }
                    }
                    if (item.time.isNotBlank()) row.label(item.time,13,muted)
                }
            }
        }
    }

    private fun highlightMatchingItem(dates: List<LocalDate>, byDate: Map<LocalDate, List<Plan>>) {
        val subject = highlightSubject ?: return
        val dueDate = highlightDueDate ?: return
        for ((day, items) in byDate) {
            val index = items.indexOfFirst { it.title == subject && (it.time == dueDate || it.details.contains(dueDate)) }
            if (index >= 0) {
                // We found the matching item - scroll to this day
                selected = day
                // Re-render with the highlight
                val targetSubject = subject
                val targetDueDate = dueDate
                highlightSubject = null
                highlightDueDate = null

                // Post a runnable to highlight after render
                body.post {
                    // Find the card for this day and highlight the specific item
                    findAndHighlightItem(body, targetSubject, targetDueDate)
                }
                return
            }
        }
        // Clear highlight args if not found
        highlightSubject = null
        highlightDueDate = null
    }

    private fun findAndHighlightItem(root: View, subject: String, dueDate: String) {
        if (root is ViewGroup) {
            for (i in 0 until root.childCount) {
                val child = root.getChildAt(i)
                if (child is TextView && child.text.toString().contains(subject)) {
                    // Found a potential match - check if it's in a card and highlight the card
                    var parent: View? = child.parent as View?
                    while (parent != null && parent !is androidx.cardview.widget.CardView) {
                        parent = parent.parent as View?
                    }
                    parent?.let { card ->
                        val originalColor = card.cardBackgroundColor
                        val highlightColor = Color.rgb(229, 53, 43) // accent red
                        card.setCardBackgroundColor(highlightColor)
                        card.animate().setDuration(300).alpha(0.7f).withEndAction {
                            card.animate().setDuration(300).alpha(1f).start()
                            card.postDelayed({ card.setCardBackgroundColor(originalColor) }, 2000)
                        }.start()
                    }
                    return
                }
                findAndHighlightItem(child, subject, dueDate)
            }
        }
    }
}
