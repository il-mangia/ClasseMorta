package com.ilmangia.classemorta.data

import android.app.*
import android.content.*
import android.os.Build
import androidx.core.app.NotificationCompat
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import org.json.JSONArray
import java.time.*

internal data class Reminder(val at: Long, val next: Slot)

internal fun nextReminder(slots: List<Slot>, now: Instant, school: SchoolDays? = null): Reminder? {
    val zone = ZoneId.of("Europe/Rome")
    val today = now.atZone(zone).toLocalDate()
    val lessons = slots.filter { it.subject.isNotBlank() &&
        !Regex("(?i)^(intervallo|pausa|ricreazione)\\b").containsMatchIn(it.subject) &&
        runCatching { LocalTime.parse(it.start) < LocalTime.parse(it.end) }.getOrDefault(false)
    }.sortedBy { it.start }
    if (lessons.isEmpty()) return null
    for (offset in 0L..180L) {
        val date = today.plusDays(offset)
        if (school?.closed(date) == true) continue
        val day = lessons.filter { it.day == date.dayOfWeek.value }
        for ((current,next) in day.zipWithNext()) {
            val alert = date.atTime(LocalTime.parse(current.end)).minusMinutes(10)
            if (current.end > next.start || alert.toLocalDate() != date ||
                alert.toLocalTime() < LocalTime.parse(current.start)) continue
            val instant = alert.atZone(zone).toInstant()
            if (instant > now) return Reminder(instant.toEpochMilli(),next)
        }
    }
    return null
}

object LessonAlerts {
    private const val CHANNEL = "next_lesson"
    private const val FIRE = "com.ilmangia.classemorta.LESSON"
    private const val TEST = "com.ilmangia.classemorta.TEST_LESSON"
    private fun prefs(c: Context) = c.getSharedPreferences("session",0)
    fun enabled(c: Context) = c.getSharedPreferences("alerts",0).getBoolean(CHANNEL,true)
    fun exact(c: Context) = Build.VERSION.SDK_INT < 31 ||
        c.getSystemService(AlarmManager::class.java).canScheduleExactAlarms()

    private fun pending(c: Context, action: String = FIRE) = PendingIntent.getBroadcast(c, 0,
        Intent(c,LessonReceiver::class.java).setAction(action), PendingIntent.FLAG_IMMUTABLE)

    @Synchronized fun scheduleTest(c: Context): String {
        val manager = c.getSystemService(NotificationManager::class.java)
        if (!manager.areNotificationsEnabled() ||
            manager.getNotificationChannel(CHANNEL)?.importance == NotificationManager.IMPORTANCE_NONE)
            return "Abilita le notifiche per Ora successiva in Notifiche Android."
        val permission = "Attiva «Consenti avvisi puntuali» nel profilo e riprova."
        if (!exact(c)) return permission
        try {
            c.getSystemService(AlarmManager::class.java).setExactAndAllowWhileIdle(
                AlarmManager.ELAPSED_REALTIME_WAKEUP, android.os.SystemClock.elapsedRealtime() + 10_000,
                pending(c,TEST))
        } catch (_: SecurityException) {
            return permission
        }
        return "Test tra 10 secondi. Ora puoi chiudere l’app."
    }

    @Synchronized fun clear(c: Context) {
        prefs(c).edit().remove("week").remove("due").apply()
        c.getSystemService(AlarmManager::class.java).cancel(pending(c))
        c.getSystemService(AlarmManager::class.java).cancel(pending(c,TEST))
    }

    @Synchronized fun update(c: Context, slots: List<Slot>) {
        val week = JSONArray()
        slots.forEach { week.put(JSONArray(listOf(it.day,it.start,it.end,it.subject,it.room))) }
        prefs(c).edit().putString("week",week.toString())
            .putString("timetable_day",schoolTime().toLocalDate().toString()).apply()
        schedule(c)
    }

    @Synchronized fun schedule(c: Context, action: String? = null) {
        if (action == TEST) {
            post(c,Slot(1,"11:00","12:00","MATEMATICA (test)","Aula C050"),732)
            return
        }
        val store = prefs(c)
        val alarms = c.getSystemService(AlarmManager::class.java)
        val operation = pending(c)
        val due = store.getLong("due",0)
        val slots = c.week()
        val school = SchoolDays.read(c)
        val now = Instant.now()
        val reminder = if (enabled(c)) nextReminder(slots,now,school) else null
        if (reminder == null) {
            alarms.cancel(operation)
            store.edit().remove("due").apply()
            return
        }
        store.edit().putLong("due",reminder.at).apply()
        try {
            if (exact(c)) alarms.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP,reminder.at,operation)
            else alarms.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP,reminder.at,operation)
        } catch (_: SecurityException) {
            alarms.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP,reminder.at,operation)
        }
        if (action == FIRE && now.toEpochMilli()-due in 0L until 600000L) {
            nextReminder(slots,Instant.ofEpochMilli(due-1),school)?.takeIf { it.at == due }?.let { post(c,it.next) }
        }
    }

    private fun post(c: Context, slot: Slot, id: Int = 731) {
        val manager = c.getSystemService(NotificationManager::class.java)
        if (!manager.areNotificationsEnabled()) return
        manager.createNotificationChannel(NotificationChannel(CHANNEL,"Ora successiva",NotificationManager.IMPORTANCE_HIGH))
        val intent = Intent(c,MainActivity::class.java).putExtra("section","timetable")
            .addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP)
        val tap = PendingIntent.getActivity(c,731,intent,PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
        val text = slot.room.ifBlank { "Aula non indicata" } + ", " + slot.range
        val alert = NotificationCompat.Builder(c,CHANNEL).setSmallIcon(R.drawable.cm_tab_clock)
            .setContentTitle("Ora Successiva - " + slot.subject).setContentText(text)
            .setPriority(NotificationCompat.PRIORITY_HIGH).setCategory(NotificationCompat.CATEGORY_REMINDER)
            .setVisibility(NotificationCompat.VISIBILITY_PRIVATE).setContentIntent(tap).setAutoCancel(true).build()
        manager.notify(id,alert)
    }
}

class LessonReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action == TodoAlerts.FIRE) TodoAlerts.schedule(context,true)
        else {
            LessonAlerts.schedule(context,intent.action)
            TodoAlerts.schedule(context)
        }
    }
}
