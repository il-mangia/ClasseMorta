package com.ilmangia.classemorta.ui

import kotlinx.coroutines.launch

class NotesFragment : SchoolScreen() {
    override fun load() {
        scope.launch {
            val result = api.notes()
            body.removeAllViews()
            result.onSuccess { notes ->
                fun render(index: Int) {
                    body.removeAllViews()
                    tabs(listOf("Tutte","Disciplinari","Annotazioni"),index) { render(it) }
                    val entries = notes.filter {
                        index == 0 || it.heading.contains("Annotazione",true) == (index == 2)
                    }
                    if (entries.isEmpty()) body.message("Nessuna nota in questa sezione")
                    entries.forEach { note ->
                        val card = body.box(card = true, gap = 9)
                        card.label(note.heading, 14, muted, true)
                        card.label(note.message, 16, gap = 6)
                    }
                }
                render(0)
            }.onFailure { body.message(it.message ?: "Note non disponibili", true) }
        }
    }
}
