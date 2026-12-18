package com.ilmangia.classemorta.ui.agenda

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

class AgendaFragment : SchoolScreen() {
    private var filter = 0
    override fun load() {
        scope.launch {
            val events = async { api.getAgenda() }
            val homework = async { api.getHomework() }
            val a = events.await()
            val b = homework.await()
            val tasks = b.getOrNull().orEmpty().map { Event(it.subject,"Compito",it.due_date,it.description) }
            fun show() {
                body.removeAllViews()
                tabs(listOf("In arrivo","Tutti","Compiti"),filter) { filter=it; show() }
                if (a.isFailure || b.isFailure) body.message(if (b.isFailure) "Compiti non disponibili" else "Agenda non disponibile",true)
                val items = if (filter==2) tasks else a.getOrNull().orEmpty()+tasks
                val today = schoolTime().toLocalDate()
                val groups = items.distinct().filter { filter==1 || it.date.isBlank() || it.date.take(10)>=today.toString() }
                    .sortedBy { it.date }.groupBy { it.date.take(10) }
                if (groups.isEmpty() && a.isSuccess && b.isSuccess) body.message("Nessun impegno")
                groups.forEach { (key,list) ->
                    val date = runCatching { java.time.LocalDate.parse(key) }.getOrNull()
                    val title = when (date) {
                        today -> "Oggi"
                        today.plusDays(1) -> "Domani"
                        null -> "Senza data"
                        else -> date.format(java.time.format.DateTimeFormatter.ofPattern("EEEE d MMMM",Locale.ITALY))
                    }
                    body.label(title.replaceFirstChar { it.uppercase() },19,WHITE,true,18)
                    list.forEach { item ->
                        val card = body.box(card=true,gap=8)
                        card.label(listOf(item.subject,item.title).filter { it.isNotBlank() }.distinct().joinToString(" • ").ifBlank { "Evento" },16,WHITE,true)
                        if (item.description.isNotBlank() && item.description != item.title) card.label(item.description,15,muted,gap=6)
                    }
                }
            }
            show()
        }
    }
}
