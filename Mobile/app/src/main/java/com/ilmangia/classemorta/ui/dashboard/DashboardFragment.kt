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
    private val sections = arrayOf("Media e orologio", "Ultimi voti", "Cosa devi fare ora")
    private var job: Job? = null

    fun customize() {
        val checked = BooleanArray(3) { prefs.getBoolean("section$it",true) }
        androidx.appcompat.app.AlertDialog.Builder(ctx).setTitle("Personalizza dashboard")
            .setMultiChoiceItems(sections, checked) { _, i, v -> checked[i] = v }
            .setNegativeButton("Annulla", null)
            .setPositiveButton("Salva") { _, _ ->
                if (checked.none { it }) checked[0] = true
                prefs.edit().apply { checked.forEachIndexed { i,v -> putBoolean("section$i",v) } }.apply()
                load()
            }.show()
    }

    override fun load() {
        job?.cancel()
        job = scope.launch {
            val grades = async { api.getGrades() }
            val timetable = async { api.timetable() }
            body.removeAllViews()
            val top = body.box(true,true,gap=6)
            val avg = top.box(weight=true)
            avg.label("Media",17,WHITE,true,center=true)
            val info = avg.label("Caricamento…",12,muted,center=true)
            val clock = top.box(weight=true)
            val time = clock.label("",17,WHITE,true,center=true)
            val day = clock.label("",13,muted,center=true)
            val face = Clock(ctx)
            clock.addView(face,LinearLayout.LayoutParams(72.dp,72.dp).apply { gravity=Gravity.CENTER; topMargin=8.dp })
            clock.label("Ora corrente",15,WHITE,true,5,true)
            clock.label("Orario",13,muted,center=true)
            clock.setOnClickListener { findNavController().navigate(R.id.nav_timetable) }
            avg.setOnClickListener { findNavController().navigate(R.id.nav_grades) }
            val latest = body.box(card=true,gap=9)
            latest.label("Ultimi voti",16,muted,true)
            val current = body.box(card=true,gap=9)
            current.setOnClickListener { findNavController().navigate(R.id.nav_timetable) }
            listOf(top,latest,current).forEachIndexed { i,v ->
                if (!prefs.getBoolean("section$i",true)) v.visibility = View.GONE
            }
            launch {
                val result = grades.await()
                val list = result.getOrNull().orEmpty().filterNot { it.canceled }
                val period = list.firstOrNull()?.period.orEmpty()
                val active = list.filter { it.period == period }
                val count = active.filter { it.score != null }.distinctBy { it.subject }.size
                info.text = listOf(period,"$count materie").filter { it.isNotBlank() }.joinToString(" • ")
                avg.ring(active.overall(),98)
                if (result.isFailure) body.message("Voti non disponibili",true)
                else if (list.isEmpty()) latest.label("Nessuna valutazione",14,muted)
                else {
                    val pages = list.take(12).chunked(4)
                    val grid = latest.box()
                    val dots = latest.label("",14,muted,gap=5,center=true)
                    var page = 0
                    fun render(index: Int) {
                        page = index
                        grid.removeAllViews()
                        for (pair in pages[page].chunked(2)) {
                            val row = grid.box(true,gap=16)
                            pair.forEach { g -> row.box(weight=true,pad=2).grade(g,true) }
                            if (pair.size == 1) row.box(weight=true)
                        }
                        dots.text = pages.indices.joinToString("  ") { if (it == page) "●" else "·" }
                    }
                    render(0)
                    dots.setOnClickListener { render((page+1)%pages.size) }
                    val gestures = GestureDetector(ctx,object : GestureDetector.SimpleOnGestureListener() {
                        override fun onDown(e: MotionEvent) = true
                        override fun onSingleTapUp(e: MotionEvent): Boolean {
                            findNavController().navigate(R.id.nav_grades)
                            return true
                        }
                        override fun onFling(a: MotionEvent?, b: MotionEvent, vx: Float, vy: Float): Boolean {
                            if (kotlin.math.abs(vx)>kotlin.math.abs(vy)) render((page + if (vx<0) 1 else -1).coerceIn(pages.indices))
                            return true
                        }
                    })
                    grid.setOnTouchListener { _, event -> gestures.onTouchEvent(event) }
                }
            }
            while (isActive) {
                val now = schoolTime()
                time.text = now.toLocalTime().toString().take(5)
                day.text = days[now.dayOfWeek.value-1]
                face.invalidate()
                current.removeAllViews()
                current.label("Cosa devi fare ora",16,muted,true)
                val result = timetable.await()
                val today = result.getOrNull().orEmpty().filter { it.day == now.dayOfWeek.value }
                val lesson = today.firstOrNull { it.active(now) } ?: today.firstOrNull { it.start > time.text.toString() }
                if (lesson != null) {
                    val detail = current.box(true,gap=10)
                    detail.addView(ImageView(ctx).apply {
                        setImageResource(R.drawable.cm_clock)
                        background = shape(Color.rgb(52,52,55),24)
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
    override fun onDraw(canvas: Canvas) {
        val r = width*.47f
        canvas.translate(width/2f,height/2f)
        paint.style = Paint.Style.STROKE
        paint.strokeWidth = r*.05f
        canvas.drawCircle(0f,0f,r,paint)
        repeat(60) {
            paint.strokeWidth = r*.02f
            canvas.drawLine(0f,-r*.91f,0f,-r*(if (it%5==0) .78f else .86f),paint)
            canvas.rotate(6f)
        }
        val now = schoolTime()
        fun hand(angle: Float, length: Float, thickness: Float) {
            canvas.save()
            canvas.rotate(angle)
            paint.strokeWidth = r*thickness
            canvas.drawLine(0f,0f,0f,-r*length,paint)
            canvas.restore()
        }
        hand(now.hour*30f+now.minute*.5f,.5f,.08f)
        hand(now.minute*6f,.76f,.05f)
    }
}
