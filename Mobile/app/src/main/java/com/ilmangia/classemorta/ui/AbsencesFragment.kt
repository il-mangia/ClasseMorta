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

class AbsencesFragment : SchoolScreen() {
    override fun load() {
        scope.launch {
            val result = api.attendance()
            body.removeAllViews()
            result.onSuccess { data ->
                if (!data.available) {
                    body.message(data.reason,true)
                    body.pill("Apri Assenze su Netsons") {
                        val uri = android.net.Uri.parse("https://classemorta.netsons.org/lezioni?sezione=assenze")
                        try {
                            startActivity(android.content.Intent(android.content.Intent.ACTION_VIEW,uri))
                        } catch (_: android.content.ActivityNotFoundException) {
                            body.message("Nessun browser disponibile")
                        }
                    }
                }
                else if (data.items.isEmpty()) body.message("Nessuna assenza registrata")
                else data.items.sortedByDescending { it.date }.forEach { record ->
                    val card = body.box(card=true,gap=8)
                    card.label(record.date.shortDate(),13,muted)
                    card.label(when (record.type) {
                        "R" -> "Ritardo"
                        "P" -> "Assenza parziale"
                        "U" -> "Uscita anticipata"
                        "A" -> "Assenza"
                        else -> "Altro evento"
                    },17,WHITE,true,5)
                    card.label(when (record.status) {
                        "justified" -> "Giustificata"
                        "unjustified" -> "Da giustificare"
                        "pending" -> "In attesa"
                        else -> "Stato non disponibile"
                    },14,muted,gap=4)
                }
            }.onFailure { body.message(it.message ?: "Assenze non disponibili",true) }
        }
    }
}
