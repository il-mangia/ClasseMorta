package com.ilmangia.classemorta.ui.dashboard

import android.app.Activity
import android.app.Dialog
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.text.InputFilter
import android.view.Gravity
import android.view.View
import android.view.WindowManager
import android.widget.*
import androidx.core.widget.doAfterTextChanged
import com.ilmangia.classemorta.ui.glass
import com.ilmangia.classemorta.ui.reveal

// A null result is only delivered after explicit deletion confirmation.
internal fun showTaskEditor(activity: Activity, initial: String?, submit: (String?) -> Unit) {
    val dialog = Dialog(activity, android.R.style.Theme_Material_Dialog_NoActionBar)
    val dp = activity.resources.displayMetrics.density
    fun px(n: Int) = (n * dp).toInt()
    val panel = LinearLayout(dialog.context).apply {
        orientation = LinearLayout.VERTICAL
        setPadding(px(18), px(18), px(18), px(18))
        glass(0xFA0B0B0F.toInt(), 25f)
    }
    fun LinearLayout.label(value: String, size: Float) = TextView(dialog.context).also {
        it.text = value
        it.textSize = size
        it.setTextColor(Color.WHITE)
        it.typeface = android.graphics.Typeface.create("sans-serif-medium", android.graphics.Typeface.NORMAL)
        addView(it)
    }
    val heading = panel.label(if (initial == null) "Nuova attività" else "Modifica attività", 20f)
    val input = EditText(dialog.context).apply {
        hint = "Cosa devi fare?"
        setHintTextColor(0xFFA8A8B1.toInt())
        setTextColor(Color.WHITE)
        textSize = 16f
        gravity = Gravity.TOP or Gravity.START
        minLines = 2
        maxLines = 4
        filters = arrayOf(InputFilter.LengthFilter(500))
        setText(initial.orEmpty())
        setSelection(length())
        glass(0xEE020205.toInt(), 16f)
        setPadding(px(14),px(14),px(14),px(14))
        if (android.os.Build.VERSION.SDK_INT >= 29) textCursorDrawable?.setTint(0xFFFF5146.toInt())
    }
    panel.addView(input, LinearLayout.LayoutParams(-1,-2).apply { topMargin = px(16) })
    val count = panel.label("",12f).apply {
        setTextColor(0xFFBDBDC6.toInt())
        layoutParams = LinearLayout.LayoutParams(-2,-2).apply { gravity = Gravity.END }
        setPadding(0,px(6),px(4),px(10))
    }
    val actions = LinearLayout(dialog.context)
    panel.addView(actions)
    fun button(name: String) = actions.label(name,14f).apply {
        gravity = Gravity.CENTER
        isFocusable = true
        layoutParams = LinearLayout.LayoutParams(0,px(48),1f).apply {
            if (actions.childCount > 1) marginStart = px(6)
        }
        glass(0xEA19191E.toInt(),24f,true)
    }
    val cancel = button("Annulla")
    val remove = button("Elimina").apply {
        visibility = if (initial == null) View.GONE else View.VISIBLE
        setTextColor(0xFFFF827B.toInt())
    }
    val save = button("Salva").apply { glass(0xF5A61B29.toInt(),24f,true) }
    fun update() {
        count.text = "${input.length()} / 500"
        save.isEnabled = input.text.isNotBlank()
        save.alpha = if (save.isEnabled) 1f else .45f
    }
    input.doAfterTextChanged { update() }
    update()
    cancel.setOnClickListener { dialog.dismiss() }
    var deleting = false
    remove.setOnClickListener {
        deleting = true
        heading.text = "Eliminare questa attività?"
        input.setText(initial)
        input.isEnabled = false
        count.visibility = View.INVISIBLE
        remove.visibility = View.GONE
        save.text = "Elimina"
        save.isEnabled = true
        save.alpha = 1f
    }
    save.setOnClickListener {
        if (!save.isEnabled) return@setOnClickListener
        dialog.dismiss()
        submit(if (deleting) null else input.text.toString().trim())
    }
    val scroll = ScrollView(dialog.context).apply {
        setPadding(px(12),px(12),px(12),px(12))
        addView(panel)
    }
    dialog.setContentView(scroll)
    dialog.window?.apply {
        setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        setGravity(Gravity.BOTTOM)
        setDimAmount(.65f)
        setLayout(minOf(activity.resources.displayMetrics.widthPixels, px(480)), -2)
        setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE or
            WindowManager.LayoutParams.SOFT_INPUT_STATE_ALWAYS_VISIBLE)
    }
    input.requestFocus()
    dialog.show()
    panel.reveal()
}
