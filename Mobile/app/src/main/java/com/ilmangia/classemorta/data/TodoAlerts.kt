package com.ilmangia.classemorta.data

import android.app.*
import android.content.*
import androidx.core.app.NotificationCompat
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import java.time.*

val Context.sessionData get() = getSharedPreferences("session",0)

object TodoAlerts {
    const val FIRE = "com.ilmangia.classemorta.TODO"
    private const val CHANNEL = "tomorrow"
    private fun pending(c: Context) = PendingIntent.getBroadcast(c,42,
        Intent(c,LessonReceiver::class.java).setAction(FIRE),PendingIntent.FLAG_IMMUTABLE)

    fun update(c: Context, todos: List<Todo>) {
        val tomorrow = schoolTime().toLocalDate().plusDays(1)
        val prefs = c.sessionData
        val editor = prefs.edit()
        editor.putString("for_date",tomorrow.toString())
            .putInt("manual",todos.count { !it.done && it.due == tomorrow.toString() })
            .remove("imported").apply()
        schedule(c)
    }

    fun clear(c: Context) {
        c.getSystemService(AlarmManager::class.java).cancel(pending(c))
        c.sessionData.edit().remove("studied").remove("for_date").remove("manual")
            .remove("imported").remove("last_study").remove("todo_sent").apply()
    }

    fun schedule(c: Context, fire: Boolean = false) {
        val alarms = c.getSystemService(AlarmManager::class.java)
        val op = pending(c)
        val prefs = c.sessionData
        val at = c.schoolPrefs.getString("todo_time",null)
        val now = schoolTime()
        val tomorrow = now.toLocalDate().plusDays(1)
        val count = prefs.getInt("manual",0)
        if (at == null || prefs.getString("for_date",null) != tomorrow.toString() || count == 0 ||
            prefs.getString("todo_sent",null) == tomorrow.toString() || SchoolDays.read(c).closed(now.toLocalDate())) {
            alarms.cancel(op)
            return
        }
        val target = now.toLocalDate().atTime(LocalTime.parse(at))
        if (target > now) {
            val millis = target.atZone(ZoneId.of("Europe/Rome")).toInstant().toEpochMilli()
            try {
                if (LessonAlerts.exact(c)) {
                    alarms.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP,millis,op)
                    return
                }
            } catch (_: SecurityException) { /* Exact alarms revoked. */ }
            alarms.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP,millis,op)
        } else if (fire && now < target.plusHours(2)) {
            val manager = c.getSystemService(NotificationManager::class.java)
            if (!manager.areNotificationsEnabled()) return
            manager.createNotificationChannel(NotificationChannel(CHANNEL,"To-do per domani",NotificationManager.IMPORTANCE_DEFAULT))
            val tap = PendingIntent.getActivity(c,42,Intent(c,MainActivity::class.java).putExtra("section","todo")
                .addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP),
                PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
            manager.notify(742,NotificationCompat.Builder(c,CHANNEL).setSmallIcon(R.drawable.cm_book)
                .setContentTitle("Per domani · $count attività da finire")
                .setContentText("Apri la To-do list per prepararti.").setContentIntent(tap)
                .setAutoCancel(true).build())
            prefs.edit().putString("todo_sent",tomorrow.toString()).apply()
        }
    }
}
