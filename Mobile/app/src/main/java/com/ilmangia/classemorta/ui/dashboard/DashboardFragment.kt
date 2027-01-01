package com.ilmangia.classemorta.ui.dashboard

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

class DashboardFragment : SchoolScreen() {
    private val prefs get() = ctx.getSharedPreferences("dashboard", 0)
    private val sections = arrayOf("Media generale e orologio", "Ultimi voti", "Lezione attuale", "Compiti in scadenza", "To-do list")
    private var job: Job? = null

    fun customize() {
        val checked = BooleanArray(sections.size) { prefs.getBoolean("section$it",true) }
        androidx.appcompat.app.AlertDialog.Builder(ctx).setTitle("Personalizza dashboard")
            .setMultiChoiceItems(sections, checked) { _, i, v -> checked[i] = v }
            .setNegativeButton("Annulla", null)
            .setPositiveButton("Salva") { _, _ ->
                if (checked.none { it }) checked[0] = true
                prefs.edit().apply { checked.forEachIndexed { i,v -> putBoolean("section$i",v) } }.apply()
                load()
            }.show()
    }

    private var tomorrowOnly = false
    private var manual = emptyList<Todo>()
    private var events = emptyList<Plan>()
    private var homework = emptyList<Homework>()
    private var summaryCard: LinearLayout? = null

    private fun renderSummary() {
        val card = summaryCard ?: return
        card.removeAllViews()
        val tomorrow = schoolTime().toLocalDate().plusDays(1)
        conflicts(events,manual).toSortedMap().forEach { (day,n) ->
            if (day >= schoolTime().toLocalDate() && (!tomorrowOnly || day == tomorrow))
                card.label("⚠  ${day.toString().shortDate()} · $n impegni pesanti",14,accent,true,8)
        }
        if (tomorrowOnly) {
            val slots = ctx.week().filter { it.day == tomorrow.dayOfWeek.value &&
                !Regex("(?i)intervallo|pausa|ricreazione").containsMatchIn(it.subject) }
            if (SchoolDays.read(ctx).closed(tomorrow)) card.label("Domani scuola chiusa",14,muted,gap=8)
            else {
                card.label("Zaino e PC",15,WHITE,true,8)
                slots.distinctBy { it.subject }.forEach {
                    card.label(it.start + " · " + it.subject + " · " + it.room,14,muted,gap=5)
                }
                if (slots.isEmpty()) card.label("Orario non disponibile",13,muted,gap=5)
                events.filter { it.date == tomorrow && !it.task && (heavy(it.title+" "+it.details) ||
                    Regex("(?i)porta|material|zaino|pc|computer").containsMatchIn(it.title+" "+it.details)) }
                    .forEach { card.label(it.title+" "+it.details,14,WHITE,gap=6) }
            }
        }
    }

    override fun onDestroyView() {
        summaryCard = null
        super.onDestroyView()
    }

    private var todoJob: Job? = null

    private fun loadTodos(card: LinearLayout, mutation: (suspend () -> Result<Unit>)? = null) {
        todoJob?.cancel()
        card.removeAllViews()
        card.label("To-do list",16,muted,true)
        val tabs = card.box(true,gap=5)
        tabs.pill("Tutte",!tomorrowOnly) { tomorrowOnly = false; loadTodos(card) }
        tabs.pill("Domani pronto",tomorrowOnly) { tomorrowOnly = true; loadTodos(card) }
        summaryCard = card.box()
        renderSummary()
        val loading = card.label("Caricamento…",14,muted,gap=8)
        todoJob = scope.launch {
            mutation?.invoke()?.onFailure {
                Toast.makeText(ctx,it.message ?: "Modifica non salvata",Toast.LENGTH_LONG).show()
            }
            val result = api.todos()
            card.removeView(loading)
            result.onFailure {
                card.label("Attività non disponibili",14,muted,gap=8)
                card.pill("Riprova") { loadTodos(card) }
            }.onSuccess { all ->
                manual = all
                TodoAlerts.update(ctx,all)
                renderSummary()
                val tomorrow = schoolTime().toLocalDate().plusDays(1).toString()
                val list = all.filter { it.current(schoolTime().toLocalDate()) && (!tomorrowOnly || it.due == tomorrow) }
                fun edit(item: Todo?) {
                    var due = item?.due ?: if (tomorrowOnly) tomorrow else ""
                    var priority = item?.priority ?: 0
                    showTaskEditor(requireActivity(), item?.title,due,priority,{ d,p -> due=d; priority=p }) { title ->
                        if (title != null) loadTodos(card) { api.saveTodo(title,item,due=due,priority=priority) }
                        else if (item != null) loadTodos(card) { api.deleteTodo(item) }
                    }
                }
                if (list.isEmpty()) card.label("Nessuna attività manuale",14,muted,gap=6)
                list.forEach { item ->
                    val row = card.box(true,gap=5)
                    val check = CheckBox(ctx).apply {
                        isChecked = item.done
                        contentDescription = item.title
                        buttonTintList = android.content.res.ColorStateList.valueOf(if (item.done) accent else muted)
                        setOnClickListener { loadTodos(card) { api.saveTodo(item.title,item,!item.done) } }
                    }
                    row.addView(check)
                    val text = row.box(weight=true)
                    text.label(item.title,15,if (item.done) muted else WHITE).apply {
                        if (item.done) paintFlags = paintFlags or Paint.STRIKE_THRU_TEXT_FLAG
                    }
                    if (item.due.isNotBlank()) text.label(item.due.shortDate(),12,muted)
                    if (item.description.isNotBlank()) text.label(item.description,13,muted)
                    text.setOnClickListener { edit(item) }
                }
                card.pill("＋  Aggiungi attività") { edit(null) }
            }
        }
    }

    private fun loadHomework(card: LinearLayout) {
        card.removeAllViews()
        val header = card.box(horizontal=true,gap=8)
        header.label("Compiti in scadenza",15,muted,true)
        header.box(weight=true) // spacer
        header.pill("Visualizza tutti", false) { findNavController().navigate(R.id.nav_agenda) }.apply {
            setPadding(8.dp,6.dp,8.dp,6.dp)
        }
        val loading = card.label("Caricamento…",13,muted,gap=6)
        scope.launch {
            val result = api.getHomework()
            card.removeView(loading)
            result.onFailure {
                card.label("Compiti non disponibili",13,muted,gap=6)
                card.pill("Riprova") { loadHomework(card) }
            }.onSuccess { all ->
                homework = all
                val now = schoolTime().toLocalDate()
                val pending = all.filter { !it.completed }
                    .sortedBy { it.due_date }
                    .take(5)
                if (pending.isEmpty()) {
                    card.label("Nessun compito in scadenza",13,muted,gap=6)
                } else {
                    pending.forEach { hw ->
                        val row = card.box(horizontal=true,gap=10,pad=12)
                        row.glass(0xCC17161C.toInt(),12f)
                        val due = hw.due_date
                        val isOverdue = due.isNotBlank() && java.time.LocalDate.parse(due) < now
                        val dueColor = if (isOverdue) accent else muted
                        val text = row.box(weight=true)
                        text.label(hw.subject,14,WHITE,true)
                        if (hw.description.isNotBlank()) {
                            val desc = text.label(hw.description,12,muted)
                            desc.maxLines = 2
                            desc.ellipsize = android.text.TextUtils.TruncateAt.END
                        }
                        val dueText = row.box()
                        dueText.gravity = Gravity.CENTER_VERTICAL
                        if (due.isNotBlank()) {
                            dueText.label(due.shortDate(),12,dueColor,true).apply {
                                if (isOverdue) paintFlags = paintFlags or Paint.STRIKE_THRU_TEXT_FLAG
                            }
                            if (isOverdue) dueText.label(" · Scaduto",11,accent,true)
                        }
                        row.setOnClickListener {
                            val args = Bundle().apply {
                                putString("highlight_subject", hw.subject)
                                putString("highlight_due_date", hw.due_date)
                                putString("highlight_description", hw.description)
                            }
                            findNavController().navigate(R.id.nav_agenda, args)
                        }
                    }
                }
            }
        }
    }

    override fun load() {
        job?.cancel()
        todoJob?.cancel()
        job = scope.launch {
            val grades = async { api.getGrades() }
            val timetable = async { api.timetable() }
            body.removeAllViews()
            val top = body.box(true,true,gap=6)
            val avg = top.box(weight=true)
            avg.label("Media generale",17,WHITE,true,center=true)
            val info = avg.label("Caricamento…",12,muted,center=true)
            val clock = top.box(weight=true)
            clock.gravity = Gravity.CENTER_HORIZONTAL
            clock.label("Orario",12,muted,center=true)
            val face = Clock(ctx)
            clock.addView(face,LinearLayout.LayoutParams(120.dp,120.dp).apply {
                gravity=Gravity.CENTER
                topMargin=8.dp
            })
            clock.setOnClickListener { findNavController().navigate(R.id.nav_timetable) }
            avg.setOnClickListener { findNavController().navigate(R.id.nav_results) }
            val latest = body.box(card=true,gap=9)
            latest.label("Ultimi voti",16,muted,true)
            latest.setOnClickListener { openGrades("Ultimi voti") }
            val current = body.box(card=true,gap=9)
            current.setOnClickListener { findNavController().navigate(R.id.nav_timetable) }
            val homework = body.box(card=true,gap=9)
            val tasks = body.box(card=true,gap=9)
            listOf(top,latest,current,homework,tasks).forEachIndexed { i,v ->
                if (!prefs.getBoolean("section$i",true)) v.visibility = View.GONE
            }
            val pause = body.box(card=true,gap=9)
            pause.visibility = View.GONE
            launch {
                SchoolDays.refresh(ctx)
                LessonAlerts.schedule(ctx)
            }
            if (homework.visibility == View.VISIBLE) {
                loadHomework(homework)
            }
            if (tasks.visibility == View.VISIBLE || ctx.schoolPrefs.contains("todo_time")) {
                loadTodos(tasks)
                launch {
                    val month = java.time.YearMonth.from(schoolTime())
                    val agenda = async {
                        val entries = api.calendar(month).getOrNull().orEmpty()
                        if (schoolTime().toLocalDate() == month.atEndOfMonth())
                            entries + api.calendar(month.plusMonths(1)).getOrNull().orEmpty()
                        else entries
                    }
                    events = agenda.await().filterNot { it.task }
                    renderSummary()
                }
            }
            launch {
                val result = grades.await()
                val list = result.getOrNull().orEmpty().filterNot { it.canceled }
                val period = list.firstOrNull()?.period.orEmpty()
                val active = list.filter { it.period == period }
                val count = active.filter { it.score != null }.distinctBy { it.subject }.size
                info.text = listOf(period,"$count materie").filter { it.isNotBlank() }.joinToString(" • ")
                avg.ring(active.overall(),88)
                if (result.isFailure) body.message("Voti non disponibili",true)
                else if (list.isEmpty()) latest.label("Nessuna valutazione",14,muted)
                else {
                    latest.recent(list)
                }
            }
            val loadedOn = schoolTime().toLocalDate()
            while (isActive) {
                val now = schoolTime()
                if (now.toLocalDate() != loadedOn) {
                    load()
                    return@launch
                }
                val currentTime = now.toLocalTime().toString().take(5)
                current.removeAllViews()
                current.label("Lezione attuale",16,muted,true)
                val result = timetable.await()
                val school = SchoolDays.read(ctx)
                val remaining = school.pause(now.toLocalDate())
                pause.removeAllViews()
                pause.visibility = if (remaining > 0) View.VISIBLE else View.GONE
                if (remaining > 0) {
                    pause.label("Pausa scolastica",16,muted,true)
                    pause.label(if (remaining == 1) "Si torna domani" else "−$remaining giorni al rientro",22,WHITE,true,6)
                    pause.label(now.toLocalDate().plusDays(remaining.toLong()).toString().shortDate(),14,muted,gap=4)
                }
                val today = result.getOrNull().orEmpty().filter { it.day == now.dayOfWeek.value }
                val lesson = today.firstOrNull { it.active(now) } ?: today.firstOrNull { it.start > currentTime }
                if (school.closed(now.toLocalDate())) current.label("Scuola chiusa",16,WHITE,true,8)
                else if (lesson != null) {
                    val detail = current.box(true,gap=10)
                    detail.addView(ImageView(ctx).apply {
                        setImageResource(R.drawable.cm_clock)
                        glass(0xE2121016.toInt(),24f,true)
                        setPadding(9.dp,9.dp,9.dp,9.dp)
                    },LinearLayout.LayoutParams(42.dp,42.dp))
                    val text = detail.box(weight=true,pad=8)
                    text.label(lesson.subject,17,WHITE,true)
                    text.label((if (lesson.active(now)) "In corso" else "Prossima lezione") + " • " + lesson.range,14,muted)
                    if (lesson.room.isNotBlank()) text.box(true).pill("Aula " + lesson.room) { current.performClick() }
                } else current.label(if (result.isFailure || result.getOrNull().isNullOrEmpty()) "Orario non disponibile" else "Nessun’altra lezione oggi",15,WHITE,gap=8)
                current.label("Apri orario  ›",14,muted,gap=10)
                delay((60L-now.second)*1000)
            }
        }
    }
}

private class Clock(context: android.content.Context) : View(context) {
    private val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = muted; strokeCap = Paint.Cap.ROUND }
    private val bezel = SweepGradient(0f,0f,intArrayOf(Color.DKGRAY, muted,Color.BLACK,muted,Color.DKGRAY),null)
    override fun onDraw(canvas: Canvas) {
        val r = width*.47f
        canvas.translate(width/2f,height/2f)
        paint.style = Paint.Style.FILL
        paint.color = Color.rgb(8,8,11)
        canvas.drawCircle(0f,0f,r,paint)
        paint.style = Paint.Style.STROKE
        paint.shader = bezel
        paint.strokeWidth = r*.04f
        canvas.drawCircle(0f,0f,r,paint)
        paint.shader = null
        paint.color = muted
        repeat(60) {
            paint.strokeWidth = r*.02f
            canvas.drawLine(0f,-r*.91f,0f,-r*(if (it%5==0) .78f else .86f),paint)
            canvas.rotate(6f)
        }
        paint.style = Paint.Style.FILL
        paint.textAlign = Paint.Align.CENTER
        paint.textSize = r * .195f
        for (index in 1..12) {
            val angle = index * Math.PI / 6
            canvas.drawText(index.toString(), (r*.68*kotlin.math.sin(angle)).toFloat(),
                (-r*.68*kotlin.math.cos(angle)).toFloat() + r*.07f,paint)
        }
        paint.color = WHITE
        val now = schoolTime()
        fun hand(angle: Float, length: Float, thickness: Float) {
            canvas.save()
            canvas.rotate(angle)
            paint.strokeWidth = r*thickness
            canvas.drawLine(0f,0f,0f,-r*length,paint)
            canvas.restore()
        }
        hand(now.hour*30f+now.minute*.5f,.5f,.08f)
        hand(now.minute*6f + now.second*.1f,.76f,.045f)
        val smooth = android.animation.ValueAnimator.areAnimatorsEnabled()
        val second = now.second + if (smooth) now.nano / 1_000_000_000f else 0f
        paint.color = Color.rgb(255,65,57)
        canvas.rotate(second*6f)
        paint.strokeWidth = maxOf(2f,r*.026f)
        canvas.drawLine(0f,r*.21f,0f,-r*.91f,paint)
        canvas.drawCircle(0f,0f,r*.065f,paint)
        if (isShown && windowVisibility == VISIBLE) {
            postInvalidateDelayed(if (smooth) 32L else 1000L - now.nano/1_000_000L)
        }
    }
}
