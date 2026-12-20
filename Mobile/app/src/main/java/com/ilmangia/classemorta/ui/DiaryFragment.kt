package com.ilmangia.classemorta.ui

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

class DiaryFragment : SchoolScreen() {
    override fun load() {
        body.removeAllViews()
        val grades = body.box(card=true,gap=6)
        val attendance = body.box(card=true,gap=9)
        val lessons = body.box(card=true,gap=9)
        val links = body.box(horizontal=true,gap=12)
        val menu = android.widget.PopupMenu(ctx,links).apply { inflate(R.menu.more_menu) }.menu
        for (i in 0 until menu.size()) {
            val item = menu.getItem(i)
            val tile = links.box(card=true,weight=true,pad=10)
            if (i > 0) (tile.layoutParams as LinearLayout.LayoutParams).marginStart = 9.dp
            tile.label(item.title.toString() + "   ›",16,WHITE,true,center=true).apply {
                setCompoundDrawablesWithIntrinsicBounds(item.icon?.mutate()?.apply { setTint(accent) },null,null,null)
                minimumHeight = 38.dp
            }
            tile.setOnClickListener { findNavController().navigate(item.itemId) }
        }
        grades.label("Valutazioni   ›",17,WHITE,true)
        grades.setOnClickListener { openGrades("Ultimi voti") }
        attendance.label("Assenze   ›",17,WHITE,true)
        attendance.setOnClickListener { findNavController().navigate(R.id.nav_absences) }
        lessons.label("Lezioni   ›",17,WHITE,true)
        lessons.setOnClickListener { findNavController().navigate(R.id.nav_lessons) }
        scope.launch {
            val loading = grades.label("Caricamento…",14,muted,gap=8)
            val result = api.getGrades()
            grades.removeView(loading)
            result.onSuccess { rows ->
                val valid = rows.filterNot { it.canceled }
                if (valid.isNotEmpty()) grades.recent(valid)
                else grades.label("Nessuna valutazione",14,muted,gap=6)
                val periods = valid.map { it.period }.filter { it.isNotBlank() }.distinct()
                val shortcuts = grades.box(true,gap=6)
                for (period in listOf("Ultimi voti") + periods + "Generale") {
                    val tile = shortcuts.box(weight=true,pad=3)
                    tile.glass(0xDF101014.toInt(),12f,true)
                    (tile.layoutParams as LinearLayout.LayoutParams).marginEnd = 4.dp
                    tile.label(period,13,WHITE,true,center=true).minimumHeight = 42.dp
                    tile.setOnClickListener { openGrades(period) }
                }
            }.onFailure { grades.label("Voti non disponibili",14,muted,gap=8) }
        }
        scope.launch {
            val loading = attendance.label("Caricamento…",14,muted,gap=8)
            val result = api.attendance()
            attendance.removeView(loading)
            result.onSuccess { summary ->
                if (!summary.available) {
                    attendance.label(summary.reason,14,muted,gap=8)
                    return@onSuccess
                }
                val colors = listOf(0xFFA90D12,0xFFAF4B00,0xFF066EA8,0xFFDAC422)
                absenceNames.entries.chunked(2).forEachIndexed { i, pair ->
                    val row = attendance.box(true,gap=14)
                    pair.forEachIndexed { j, (type,name) ->
                        val entries = summary.items.filter { it.type == type }
                        val cell = row.box(true,weight=true)
                        val count = cell.label(entries.size.toString(),15,if (type=="U") Color.BLACK else WHITE,true,center=true)
                        count.setTextColor(if (type=="U") Color.BLACK else WHITE)
                        count.glass(colors[i*2+j].toInt(),24f,true)
                        count.layoutParams = LinearLayout.LayoutParams(40.dp,40.dp)
                        val caption = cell.box(weight=true,pad=5)
                        caption.label(name,13,WHITE,true)
                        caption.label(entries.count { it.status=="unjustified" }.toString()+" da giustificare",11,muted)
                    }
                }
            }.onFailure { attendance.label(it.message ?: "Assenze non disponibili",14,muted,gap=8) }
        }
        scope.launch {
            val loading = lessons.label("Caricamento…",14,muted,gap=8)
            val result = api.getLessons()
            lessons.removeView(loading)
            result.onSuccess { list ->
                val last = list.byHour().firstOrNull()
                if (last == null) lessons.label("Nessuna lezione registrata",14,muted,gap=8)
                else lessons.lessonGroup(last)
            }.onFailure { lessons.label(it.message ?: "Lezioni non disponibili",14,muted,gap=8) }
        }
    }
}
