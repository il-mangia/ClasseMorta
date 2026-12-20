package com.ilmangia.classemorta.ui.materiali

import android.content.ActivityNotFoundException
import android.widget.Toast
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.launch

class MaterialsFragment : SchoolScreen() {
    override fun load() {
        scope.launch {
            val result = api.getMaterials()
            body.removeAllViews()
            result.onSuccess { items ->
                if (items.isEmpty()) body.message("Nessun materiale disponibile")
                items.sortedByDescending { it.date }.forEach { item ->
                    val card = body.box(card=true,gap=9)
                    card.label(listOf(item.subject,item.description,item.date)
                        .filter { it.isNotBlank() }.joinToString(" • "),13,muted)
                    card.label(item.title.ifBlank { "Materiale didattico" },17,WHITE,true,6)
                    val label = if (item.downloadUrl.isBlank()) "Apri materiale  ›" else "Apri link  ›"
                    val status = card.label(label,14,muted,true,10)
                    card.setOnClickListener {
                        card.isEnabled = false
                        status.text = "Apertura…"
                        scope.launch {
                            try {
                                startActivity(api.openMaterial(item))
                            } catch (e: CancellationException) {
                                throw e
                            } catch (e: Exception) {
                                val reason = if (e is ActivityNotFoundException) "Nessuna app per questo formato"
                                    else e.message ?: "Materiale non disponibile"
                                Toast.makeText(ctx,reason,Toast.LENGTH_LONG).show()
                            } finally {
                                card.isEnabled = true
                                status.text = label
                            }
                        }
                    }
                }
            }.onFailure { body.message(it.message ?: "Materiali non disponibili",true) }
        }
    }
}
