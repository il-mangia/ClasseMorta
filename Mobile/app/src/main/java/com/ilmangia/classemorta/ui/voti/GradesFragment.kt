package com.ilmangia.classemorta.ui.voti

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

class GradesFragment : SchoolScreen() {
    private var selected = ""
    override fun load() {
        scope.launch {
            val result = api.getGrades()
            body.removeAllViews()
            result.onSuccess { grades ->
                val all = grades.filterNot { it.canceled }
                val periods = all.map { it.period }.filter { it.isNotBlank() }.distinct().reversed()
                if (selected.isEmpty()) selected = arguments?.getString("filter")?.takeIf {
                    it == "Ultimi voti" || it == "Generale" || it in periods
                } ?: periods.lastOrNull() ?: "Generale"
                render(all, listOf("Ultimi voti") + periods + "Generale")
            }.onFailure { body.message("Impossibile caricare le valutazioni",true) }
        }
    }

    private fun render(all: List<Grade>, filters: List<String>) {
        body.removeAllViews()
        (requireView() as ScrollView).scrollTo(0,0)
        tabs(filters,filters.indexOf(selected)) { selected = filters[it]; render(all,filters) }
        if (all.isEmpty()) return body.message("Nessuna valutazione")
        if (selected == "Ultimi voti") {
            all.forEach { body.box(card=true,gap=8).grade(it) }
            return
        }
        val grades = all.filter { selected == "Generale" || it.period == selected }
        val summary = body.box(true,true,gap=14)
        val average = summary.box().apply { layoutParams.width = 82.dp }
        average.ring(grades.overall(),78)
        average.label("Media",14,center=true)
        val chart = summary.box(weight=true,pad=8)
        chart.label("Andamento",12,muted)
        val scores = grades.mapNotNull { it.score }.reversed()
        if (scores.isEmpty()) chart.label("Nessun voto in media",13,muted)
        else chart.addView(Trend(ctx,scores), LinearLayout.LayoutParams(-1,94.dp))
        for ((subject,items) in grades.groupBy { it.subject }.entries.sortedByDescending { it.value.mean() }) {
            val card = body.box(card=true,gap=8,pad=11)
            val row = card.box(true)
            val mean = items.mean()
            row.ring(mean,62)
            val text = row.box(weight=true,pad=10)
            text.label(subject.uppercase(Locale.ITALY),14,WHITE,true)
            val needed = 6.0 + items.sumOf { g -> g.score?.let { (6.0-it)*g.weight } ?: 0.0 }
            text.label(when {
                mean == null -> "Fuori media"
                needed <= 0 -> "Puoi stare tranquillo!"
                needed > 10 -> "Servono più voti per arrivare al 6"
                else -> "Prossimo voto a peso pieno ≥ " + (kotlin.math.ceil(needed*100-1e-8)/100).display()
            },13,muted,gap=2)
            val details = card.box()
            details.visibility = View.GONE
            card.setOnClickListener {
                if (details.childCount == 0) items.forEach { details.box(gap=10).grade(it) }
                details.visibility = if (details.visibility == View.GONE) View.VISIBLE else View.GONE
                if (details.visibility == View.VISIBLE) details.reveal()
            }
        }
    }
}

private class Trend(context: android.content.Context, val values: List<Double>) : View(context) {
    private val pen = Paint(Paint.ANTI_ALIAS_FLAG)
    override fun onDraw(canvas: Canvas) {
        val unit = resources.displayMetrics.density
        val w = width-24*unit
        val h = height-16*unit
        pen.textSize = 10*unit
        pen.color = muted
        for (i in 0..10 step 2) canvas.drawText(i.toString(),0f,11*unit+h*(10-i)/10,pen)
        val line = Path()
        val end = if (values.size == 1) 0f else w
        canvas.translate(20*unit,8*unit)
        values.forEachIndexed { i,v ->
            val x = i*w/maxOf(1,values.lastIndex)
            val y = h*(1-v.toFloat()/10)
            if (i==0) line.moveTo(x,y) else line.lineTo(x,y)
            if (values.size == 1) canvas.drawCircle(x,y,3*unit,pen)
        }
        pen.style = Paint.Style.STROKE
        pen.strokeWidth = 1.4f*unit
        pen.color = Color.rgb(255,87,72)
        canvas.drawPath(line,pen)
        line.lineTo(end,h); line.lineTo(0f,h); line.close()
        pen.style = Paint.Style.FILL
        pen.shader = LinearGradient(0f,0f,0f,h,0x88FF4433.toInt(),Color.TRANSPARENT,Shader.TileMode.CLAMP)
        canvas.drawPath(line,pen)
        pen.shader = null
    }
}
