package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import java.time.*
import org.junit.Assert.*
import org.junit.Test

class DiaryTest {
    @Test fun sixWeeksStartOnMondayAndEndOnSunday() {
        val grid = YearMonth.of(2026, 8).grid()
        assertEquals(42, grid.size)
        assertEquals(LocalDate.of(2026,7,27), grid.first())
        assertEquals(LocalDate.of(2026,9,6), grid.last())
    }

    @Test fun leapDayIsPresentExactlyOnce() {
        val month = YearMonth.of(2028,2)
        val grid = month.grid()
        assertEquals(1,grid.count { it == month.atEndOfMonth() })
        assertEquals(29,grid.count { YearMonth.from(it) == month })
        assertEquals(DayOfWeek.MONDAY,grid.first().dayOfWeek)
        assertEquals(DayOfWeek.SUNDAY,grid.last().dayOfWeek)
    }

    @Test fun lastHourRetainsAllTeachersAndTopics() {
        val a = Lesson("Storia","Docente A","2026-12-18","La Repubblica",3)
        val b = a.copy(subject="Sostegno",teacher="Docente B",description="Supporto")
        val list = listOf(a.copy(hour=1), a.copy(date="2026-12-17",hour=6), a, b).byHour()
        assertEquals(3,list.size)
        assertEquals(listOf(a,b),list.first())
        assertEquals(1,list[1].first().hour)
    }
}
