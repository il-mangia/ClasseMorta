package com.ilmangia.classemorta.data

import android.content.Context
import android.provider.CalendarContract.Instances
import java.time.*
import kotlinx.coroutines.*

suspend fun personalCalendar(c: Context, month: YearMonth): Result<List<Plan>> = withContext(Dispatchers.IO) {
    if (!c.schoolPrefs.getBoolean("personal",false)) return@withContext Result.success(emptyList())
    val rome = ZoneId.of("Europe/Rome")
    val first = month.atDay(1)
    val limit = month.plusMonths(1).atDay(1)
    runCatching {
        val fields = arrayOf(Instances.TITLE,Instances.BEGIN,Instances.END,Instances.ALL_DAY)
        val items = mutableListOf<Plan>()
        requireNotNull(Instances.query(c.contentResolver,fields,first.atStartOfDay(rome).toInstant().toEpochMilli(),
            limit.atStartOfDay(ZoneOffset.UTC).toInstant().toEpochMilli())).use { rows ->
            while (rows.moveToNext()) {
                val all = rows.getInt(3) != 0
                val zone = if (all) ZoneOffset.UTC else rome
                val start = Instant.ofEpochMilli(rows.getLong(1)).atZone(zone)
                val end = Instant.ofEpochMilli(rows.getLong(2)-1).atZone(zone)
                var day = maxOf(start.toLocalDate(),first)
                while (day < limit && day <= maxOf(start.toLocalDate(),end.toLocalDate())) {
                    val time = if (all || day != start.toLocalDate()) "" else start.toLocalTime().toString().take(5)
                    items.add(Plan(day,false,rows.getString(0) ?: "Evento personale","",time,true))
                    day = day.plusDays(1)
                }
            }
        }
        items
    }
}
