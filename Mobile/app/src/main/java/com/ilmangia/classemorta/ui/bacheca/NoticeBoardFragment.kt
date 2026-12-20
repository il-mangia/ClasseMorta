package com.ilmangia.classemorta.ui.bacheca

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

class NoticeBoardFragment : SchoolScreen() {
    private var filter = 0
    private var preview: android.app.Dialog? = null
    override fun load() {
        scope.launch {
            val result = api.getNotices()
            body.removeAllViews()
            result.onSuccess { show(it.toMutableList()) }
                .onFailure { body.message("Circolari non disponibili",true) }
        }
    }

    private fun show(notices: MutableList<Notice>) {
        body.removeAllViews()
        tabs(listOf("Tutte","Da leggere","Con allegato"),filter) { filter = it; show(notices) }
        val visible = notices.filter { when(filter) {
            1 -> !it.isRead
            2 -> it.hasAttachment
            else -> true
        } }
        if (visible.isEmpty()) body.message("Nessuna circolare")
        visible.forEach { notice ->
            val card = body.box(card=true,gap=10)
            val state = card.label("",13,muted,true)
            fun status(read: Boolean) {
                state.text = (if (read) "Letta" else "●  Da leggere") + "   •   " + notice.date
                state.setTextColor(if (read) muted else Color.rgb(255,132,120))
            }
            status(notice.isRead)
            card.label(notice.title.ifBlank { "Circolare" },16,WHITE,true,6)
            val details = card.box(gap=8)
            details.visibility = View.GONE
            if (notice.description.isNotBlank()) details.label(notice.description,15,muted).setTextIsSelectable(true)
            if (notice.hasAttachment || !notice.isRead) {
                val caption = when {
                    notice.isRead -> "Visualizza allegato"
                    notice.hasAttachment -> "Conferma lettura e apri allegato"
                    else -> "Conferma lettura"
                }
                lateinit var action: TextView
                action = details.pill(caption, !notice.isRead) {
                    action.isEnabled = false
                    action.text = "Apertura…"
                    scope.launch {
                        val ready = notice.preparePreview(api::confirm)
                        action.isEnabled = true
                        action.text = caption
                        ready.onSuccess { confirmed ->
                            if (!notice.isRead) {
                                val index = notices.indexOfFirst { it.id == notice.id && it.code == notice.code }
                                if (index >= 0) notices[index] = confirmed
                                show(notices)
                                Toast.makeText(ctx,"Lettura confermata",Toast.LENGTH_SHORT).show()
                            }
                            if (confirmed.hasAttachment) open(confirmed)
                        }.onFailure {
                            Toast.makeText(ctx,it.message ?: "Conferma fallita",Toast.LENGTH_LONG).show()
                        }
                    }
                }
            }
            val arrow = card.label("Apri circolare  ›",14,muted,gap=8)
            card.setOnClickListener {
                val expand = details.visibility == View.GONE
                details.visibility = if (expand) View.VISIBLE else View.GONE
                if (expand) details.reveal()
                arrow.text = if (expand) "Chiudi  ↑" else "Apri circolare  ›"
            }
        }
    }

    private fun open(notice: Notice) {
        val dialog = android.app.Dialog(ctx,android.R.style.Theme_Material_NoActionBar)
        preview = dialog
        val root = LinearLayout(ctx).apply { orientation = LinearLayout.VERTICAL }
        root.background = Aurora()
        val controls = root.box(true,pad=8)
        controls.glass(radius=0f)
        controls.pill("Chiudi") { dialog.dismiss() }
        val image = PageView(ctx)
        val info = root.label("Apertura…",14,muted,center=true)
        root.addView(image,LinearLayout.LayoutParams(-1,0,1f))
        dialog.setContentView(root)
        dialog.show()
        var pdf: android.graphics.pdf.PdfRenderer? = null
        var page = 0
        fun render() {
            val doc = pdf ?: return
            try {
                doc.openPage(page).use { p ->
                    val scale = minOf(2000f / p.width,2800f / p.height)
                    val bitmap = Bitmap.createBitmap(maxOf(1,(p.width*scale).toInt()),maxOf(1,(p.height*scale).toInt()),Bitmap.Config.ARGB_8888)
                    bitmap.eraseColor(Color.WHITE)
                    p.render(bitmap,null,null,android.graphics.pdf.PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY)
                    image.show(bitmap)
                    info.text = if (doc.pageCount > 1) "Pagina ${page+1} di ${doc.pageCount}  •  Scorri per cambiare" else ""
                }
            } catch (_: Exception) { info.text = "Pagina non disponibile" }
        }
        image.turnPage = { direction ->
            val next = page + direction
            if (next in 0 until (pdf?.pageCount ?: 0)) {
                page = next
                render()
            }
        }
        val service = api
        val task = scope.launch {
            var received = false
            try {
                val file = java.io.File.createTempFile("preview", ".tmp", ctx.cacheDir)
                try {
                    service.attachment(notice, file)
                    received = true
                    val options = BitmapFactory.Options().apply { inJustDecodeBounds = true }
                    BitmapFactory.decodeFile(file.path,options)
                    if (options.outWidth > 0) {
                        options.inJustDecodeBounds = false
                        while (maxOf(options.outWidth,options.outHeight)/options.inSampleSize.coerceAtLeast(1)>2500)
                            options.inSampleSize = options.inSampleSize.coerceAtLeast(1)*2
                        image.show(BitmapFactory.decodeFile(file.path,options) ?: error("Immagine non valida"))
                        info.text = notice.title
                    } else {
                        val descriptor = android.os.ParcelFileDescriptor.open(file,android.os.ParcelFileDescriptor.MODE_READ_ONLY)
                        try { pdf = android.graphics.pdf.PdfRenderer(descriptor) }
                        catch (e: Exception) { descriptor.close(); throw e }
                        render()
                    }
                } finally { file.delete() }
            } catch (e: CancellationException) { throw e }
            catch (e: Exception) {
                info.text = when {
                    received -> "Documento non leggibile. L’anteprima supporta PDF non protetti e immagini."
                    e is java.net.SocketTimeoutException -> "Tempo di attesa scaduto. Riprova."
                    e is IllegalStateException -> e.message
                    else -> "Connessione interrotta. Controlla la rete e riprova."
                }
                root.pill("Riprova") { dialog.dismiss(); open(notice) }
                if (notice.description.isNotBlank()) {
                    val text = TextView(ctx).apply {
                        setTextColor(WHITE)
                        textSize = 16f
                        text = notice.description
                        setPadding(16.dp,16.dp,16.dp,16.dp)
                    }
                    root.removeView(image)
                    val scroll = ScrollView(ctx)
                    root.addView(scroll,LinearLayout.LayoutParams(-1,0,1f))
                    scroll.addView(text)
                }
            }
        }
        dialog.setOnDismissListener {
            task.cancel()
            pdf?.close()
            pdf = null
            if (preview === dialog) preview = null
        }
    }

    override fun onDestroyView() {
        preview?.dismiss()
        super.onDestroyView()
    }
}
