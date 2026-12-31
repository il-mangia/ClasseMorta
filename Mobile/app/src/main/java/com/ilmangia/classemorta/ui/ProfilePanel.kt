package com.ilmangia.classemorta.ui

import android.app.Dialog
import android.content.Context
import android.content.Intent
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.net.Uri
import android.provider.Settings
import android.view.Gravity
import android.view.ViewOutlineProvider
import android.widget.*
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.dashboard.DashboardFragment

private val Context.stylePrefs get() = getSharedPreferences("appearance",0)
val Context.lightMode get() = stylePrefs.getBoolean("light",false)

fun MainActivity.showProfile(dashboard: DashboardFragment?) {
    val dialog = Dialog(this,android.R.style.Theme_Material_Dialog_NoActionBar)
    val dp = resources.displayMetrics.density
    fun px(n: Int) = (n*dp).toInt()
    val panel = LinearLayout(dialog.context).apply {
        orientation = LinearLayout.VERTICAL
        setPadding(px(18),px(18),px(18),px(18))
        setBackgroundResource(R.drawable.profile_panel_background)
        elevation = 8f * dp
        outlineProvider = ViewOutlineProvider.BACKGROUND
    }
    fun row(label: String, action: (() -> Unit)? = null) {
        val text = TextView(dialog.context).apply {
            text = label
            gravity = Gravity.CENTER
            textSize = if (action == null) 20f else 16f
            setTextColor(if (label == "Esci") 0xFFFF887F.toInt() else Color.WHITE)
            minimumHeight = px(48)
            if (action != null) {
                setBackgroundResource(R.drawable.profile_panel_row_background)
                setOnClickListener { dialog.dismiss(); action() }
            }
        }
        panel.addView(text,LinearLayout.LayoutParams(-1,-2).apply { topMargin = px(7) })
    }
    fun toggle(label: String, enabled: Boolean, change: (Boolean) -> Unit) {
        panel.addView(androidx.appcompat.widget.SwitchCompat(this).apply {
            text = label
            textSize = 16f
            setTextColor(Color.WHITE)
            minimumHeight = px(52)
            isChecked = enabled
            setOnCheckedChangeListener { _,value -> change(value) }
        },LinearLayout.LayoutParams(-1,-2))
    }
    fun appearance(key: String, value: Boolean) {
        stylePrefs.edit().putBoolean(key,value).apply()
        dialog.dismiss()
        recreate()
    }
    row("Impostazioni app")
    toggle("Tema chiaro",lightMode) { appearance("light",it) }
    row("Scuola · " + regions[regionCode]?.name) {
        val codes = regions.keys.toList()
        android.app.AlertDialog.Builder(this).setTitle("Regione della scuola")
            .setSingleChoiceItems(regions.values.map { it.name }.toTypedArray(), codes.indexOf(regionCode)) { picker,index ->
                schoolPrefs.edit().putString("region",codes[index]).apply()
                picker.dismiss()
                LessonAlerts.schedule(this)
                TodoAlerts.schedule(this)
                recreate()
            }.show()
    }
    row("To-do per domani · " + schoolPrefs.getString("todo_time","Off")) {
        val time = java.time.LocalTime.parse(schoolPrefs.getString("todo_time","18:00"))
        android.app.TimePickerDialog(this,{ _,h,m ->
            schoolPrefs.edit().putString("todo_time",java.time.LocalTime.of(h,m).toString()).apply()
            TodoAlerts.schedule(this)
            recreate()
        },time.hour,time.minute,true).apply {
            setTitle("Promemoria per domani")
            setButton(Dialog.BUTTON_NEUTRAL,"Disattiva") { _,_ ->
                schoolPrefs.edit().remove("todo_time").apply()
                TodoAlerts.schedule(this@showProfile)
            }
        }.show()
    }
    toggle("Avviso 10 minuti prima",LessonAlerts.enabled(this)) {
        getSharedPreferences("alerts",0).edit().putBoolean("next_lesson",it).apply()
        LessonAlerts.schedule(this)
    }
    if (!LessonAlerts.exact(this)) row("Consenti avvisi puntuali") {
        val request = Intent(Settings.ACTION_REQUEST_SCHEDULE_EXACT_ALARM, Uri.parse("package:$packageName"))
        if (request.resolveActivity(packageManager) != null) startActivity(request)
        else startActivity(Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, request.data))
    }
    row("Test ora successiva · 10 secondi") {
        Toast.makeText(this,LessonAlerts.scheduleTest(this),Toast.LENGTH_LONG).show()
    }
    row("Notifiche Android") {
        startActivity(Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE,packageName))
    }
    if (dashboard != null) row("Personalizza dashboard") { dashboard.customize() }
    row("Esci") { ApiService.getInstance(this).logout() }
    row("Chiudi") {}
    dialog.setContentView(ScrollView(dialog.context).apply { addView(panel) })
    dialog.window?.apply {
        setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        setLayout(minOf(resources.displayMetrics.widthPixels-px(32),px(430)),-2)
    }
    dialog.show()
    panel.reveal()
}
