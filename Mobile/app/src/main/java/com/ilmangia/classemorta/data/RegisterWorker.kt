package com.ilmangia.classemorta.data

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import androidx.work.*
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import java.security.MessageDigest
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock

internal const val REGISTER_INTERVAL = 15L
internal val intermediateChecks = (5L until REGISTER_INTERVAL step 5L).toList()

internal fun checkDue(last: Long, now: Long) =
    last <= 0 || now < last || now - last >= TimeUnit.MINUTES.toMillis(5) - 1000

internal fun unseen(previous: Set<String>?, current: List<String>): Set<String> =
    if (previous == null) emptySet() else current.toSet() - previous

class RegisterWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context,params) {
    companion object {
        private const val NAME = "register-updates"
        private const val QUICK = "grades-and-notices"
        private val checkLock = Mutex()
        private val network = Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build()
        private val channels = mapOf("grades" to "Valutazioni", "notes" to "Note", "notices" to "Circolari")

        fun schedule(context: Context) {
            val manager = context.getSystemService(NotificationManager::class.java)
            channels.forEach { (id, name) ->
                manager.createNotificationChannel(NotificationChannel(id,name,NotificationManager.IMPORTANCE_DEFAULT))
            }
            val work = PeriodicWorkRequestBuilder<RegisterWorker>(REGISTER_INTERVAL, TimeUnit.MINUTES)
                .setConstraints(network)
                .build()
            WorkManager.getInstance(context).enqueueUniquePeriodicWork(NAME,ExistingPeriodicWorkPolicy.KEEP,work)
        }

        private fun intermediate(context: Context) {
            val work = WorkManager.getInstance(context)
            for (minutes in intermediateChecks) {
                val request = OneTimeWorkRequestBuilder<RegisterWorker>()
                    .setInitialDelay(minutes, TimeUnit.MINUTES)
                    .setConstraints(network)
                    .addTag(QUICK)
                    .build()
                work.enqueueUniqueWork("$QUICK-$minutes",ExistingWorkPolicy.REPLACE,request)
            }
        }

        fun stop(context: Context) {
            LessonAlerts.clear(context)
            TodoAlerts.clear(context)
            WorkManager.getInstance(context).cancelUniqueWork(NAME)
            WorkManager.getInstance(context).cancelAllWorkByTag(QUICK)
            context.getSharedPreferences("session",0).edit().apply {
                remove("last_register_check")
                remove("timetable_day")
                channels.keys.forEach { remove("seen_$it") }
            }.apply()
            context.getSystemService(NotificationManager::class.java).cancelAll()
        }
    }

    override suspend fun doWork(): Result {
        val ctx = applicationContext
        val api = ApiService.getInstance(ctx)
        val epoch = api.accountEpoch
        if (api.currentSession.value == null) return Result.success()
        val manager = ctx.getSystemService(NotificationManager::class.java)
        if (!manager.areNotificationsEnabled()) return Result.success()
        val prefs = ctx.getSharedPreferences("session",0)
        val full = QUICK !in tags
        if (full) {
            SchoolDays.refresh(ctx)
            if (prefs.getString("timetable_day",null) != schoolTime().toLocalDate().toString()) api.timetable()
            LessonAlerts.schedule(ctx)
            if (ctx.schoolPrefs.contains("todo_time") && (prefs.getString("for_date",null) != schoolTime().toLocalDate().plusDays(1).toString() ||
                    System.currentTimeMillis()-prefs.getLong("last_study",0) >= 3600000L)) {
                val todos = api.todos().getOrNull()
                synchronized(api) {
                    if (isStopped || api.accountEpoch != epoch || api.currentSession.value == null) return Result.success()
                    if (todos != null) {
                        TodoAlerts.update(ctx,todos)
                        prefs.edit().putLong("last_study",System.currentTimeMillis()).apply()
                    }
                }
            }
        }
        if (SchoolDays.read(ctx).closed(schoolTime().toLocalDate())) return Result.success()
        val digest = MessageDigest.getInstance("SHA-256")
        fun publish(channel: String, items: List<RegisterItem>) {
            if (isStopped || api.accountEpoch != epoch || api.currentSession.value == null) return
            val key = "seen_$channel"
            val previous = prefs.getStringSet(key,null)
            val indexed = items.associateBy {
                android.util.Base64.encodeToString(digest.digest(it.key.toByteArray()),android.util.Base64.NO_WRAP)
            }
            val fresh = unseen(previous,indexed.keys.toList())
            synchronized(api) {
                if (isStopped || api.accountEpoch != epoch || api.currentSession.value == null) return
                if (Build.VERSION.SDK_INT >= 33 && ContextCompat.checkSelfPermission(ctx,
                        Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) return
                for (id in fresh) {
                    val item = indexed.getValue(id)
                    val intent = Intent(ctx, MainActivity::class.java)
                        .addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP)
                        .putExtra("section",channel)
                    val tap = PendingIntent.getActivity(ctx,channel.hashCode(),intent,
                        PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
                    val notification = NotificationCompat.Builder(ctx,channel)
                        .setSmallIcon(R.drawable.cm_book)
                        .setContentTitle(item.title)
                        .setContentText(item.message)
                        .setStyle(NotificationCompat.BigTextStyle().bigText(item.message))
                        .setVisibility(NotificationCompat.VISIBILITY_PRIVATE)
                        .setContentIntent(tap)
                        .setAutoCancel(true)
                        .build()
                    manager.notify(id,1,notification)
                }
                prefs.edit().putStringSet(key,previous.orEmpty() + indexed.keys).apply()
            }
        }

        synchronized(api) {
            if (isStopped || api.accountEpoch != epoch || api.currentSession.value == null) return Result.success()
            if (full) intermediate(ctx)
        }
        // After a network outage several delayed requests may become runnable together.
        checkLock.withLock {
            val now = System.currentTimeMillis()
            if (checkDue(prefs.getLong("last_register_check",0),now)) {
                synchronized(api) {
                    if (isStopped || api.accountEpoch != epoch || api.currentSession.value == null) return Result.success()
                    prefs.edit().putLong("last_register_check",now).apply()
                }
                api.getNotices().onSuccess { list ->
                    publish("notices",list.map {
                        RegisterItem("notice:${it.code}:${it.id}", "Nuova Circolare In Bacheca", it.title)
                    })
                }
                api.getGrades().onSuccess { list ->
                    publish("grades",list.filterNot { it.canceled }.map { it.notification() })
                }
            }
        }
        if (!full || isStopped || api.accountEpoch != epoch) return Result.success()
        api.notes().onSuccess { publish("notes",it) }
        return Result.success()
    }
}
