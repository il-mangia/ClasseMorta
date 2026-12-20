package com.ilmangia.classemorta

import androidx.core.view.descendants
import android.view.View
import android.view.MotionEvent
import android.graphics.Rect
import android.os.SystemClock
import androidx.fragment.app.Fragment
import androidx.fragment.app.FragmentFactory
import androidx.navigation.fragment.NavHostFragment
import com.google.android.material.bottomnavigation.BottomNavigationView
import org.junit.Assert.assertEquals
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.Robolectric
import org.robolectric.RobolectricTestRunner
import org.robolectric.RuntimeEnvironment
import org.robolectric.annotation.Config

@RunWith(RobolectricTestRunner::class)
@Config(sdk = [33])
class HomeNavigationTest {
    @org.junit.Before
    fun isolateApplicationSession() {
        // Robolectric recreates the Application but retains static fields between tests.
        com.ilmangia.classemorta.data.ApiService::class.java.getDeclaredField("INSTANCE").apply {
            isAccessible = true
            set(null, null)
        }
    }

    @Test fun taskEditorRequiresTextAndConfirmsDeletion() {
        val controller = Robolectric.buildActivity(com.ilmangia.classemorta.ui.login.LoginActivity::class.java)
        val activity = controller.setup().get()
        val results = mutableListOf<String?>()
        fun editor(title: String?): List<android.widget.TextView> {
            com.ilmangia.classemorta.ui.dashboard.showTaskEditor(activity,title) { results.add(it) }
            val dialog = org.robolectric.shadows.ShadowDialog.getLatestDialog()
            return (dialog.window!!.decorView as android.view.ViewGroup).descendants
                .filterIsInstance<android.widget.TextView>().toList()
        }
        val fields = editor(null)
        val save = fields.single { it.text.toString() == "Salva" }
        val input = fields.filterIsInstance<android.widget.EditText>().single()
        input.setText("   ")
        assertEquals(false, save.isEnabled)
        input.setText("  Studiare  ")
        save.performClick()
        assertEquals(listOf("Studiare"), results)
        val edit = editor("Studiare")
        edit.single { it.text.toString() == "Elimina" }.performClick()
        assertEquals(1, results.size)
        edit.single { it.visibility == View.VISIBLE && it.text.toString() == "Elimina" }.performClick()
        assertEquals(listOf("Studiare",null), results)
        controller.pause().stop().destroy()
    }

    @Test @Config(sdk = [33])
    fun testLessonUsesAnIndependentTenSecondAlarm() {
        val app = RuntimeEnvironment.getApplication()
        val alarms = app.getSystemService(android.app.AlarmManager::class.java)
        val shadow = org.robolectric.Shadows.shadowOf(alarms)
        org.robolectric.shadows.ShadowAlarmManager.setCanScheduleExactAlarms(true)
        val before = android.os.SystemClock.elapsedRealtime()
        com.ilmangia.classemorta.data.LessonAlerts.scheduleTest(app)
        val alarm = requireNotNull(shadow.nextScheduledAlarm)
        assertEquals(before + 10000L,alarm.triggerAtMs)
        assertEquals(android.app.AlarmManager.ELAPSED_REALTIME_WAKEUP,alarm.type)
        alarm.operation!!.send()
        org.robolectric.Shadows.shadowOf(android.os.Looper.getMainLooper()).idle()
        val manager = app.getSystemService(android.app.NotificationManager::class.java)
        val notification = manager.activeNotifications.single { it.id == 732 }.notification
        assertEquals("next_lesson",notification.channelId)
        assertEquals("Ora Successiva - MATEMATICA (test)",notification.extras.getString("android.title"))
    }

    @Test fun loginInflatesWithTheDarkTheme() {
        val controller = Robolectric.buildActivity(com.ilmangia.classemorta.ui.login.LoginActivity::class.java)
        val activity = controller.setup().get()
        assertEquals(View.VISIBLE,activity.findViewById<View>(R.id.btn_login).visibility)
        controller.pause().stop().destroy()
    }

    @Test fun homeReturnsFromEveryTabAndDetails() {
        val app = RuntimeEnvironment.getApplication()
        app.getSharedPreferences("alerts",0).edit().putBoolean("asked",true).commit()
        app.getSharedPreferences("session",0).edit().putString("cookie","cm_session=test").commit()
        val activity = Robolectric.buildActivity(MainActivity::class.java)
        // Exercise the real bar and NavHost, without requesting school data.
        activity.get().supportFragmentManager.fragmentFactory = object : FragmentFactory() {
            override fun instantiate(classLoader: ClassLoader, className: String): Fragment {
                if (className.startsWith("com.ilmangia.classemorta.ui.")) return Fragment()
                return super.instantiate(classLoader,className)
            }
        }
        val main = activity.setup().get()
        main.findViewById<View>(R.id.profile).performClick()
        val profile = org.robolectric.shadows.ShadowDialog.getLatestDialog()
        val switches = (profile.window!!.decorView as android.view.ViewGroup).descendants
            .filterIsInstance<androidx.appcompat.widget.SwitchCompat>().toList()
        assertEquals(3,switches.size)
        switches.last().performClick()
        assertEquals(false, com.ilmangia.classemorta.data.LessonAlerts.enabled(main))
        switches.last().performClick()
        profile.dismiss()
        val heading = main.findViewById<View>(R.id.heading)
        assertEquals(main.findViewById<View>(R.id.header).width, heading.left + heading.right)
        val host = main.supportFragmentManager.findFragmentById(R.id.nav_host_fragment) as NavHostFragment
        val nav = host.navController
        val bar = main.findViewById<BottomNavigationView>(R.id.bottom_nav)
        fun drag(from: Int, to: Int, cancel: Boolean = false) {
            org.robolectric.Shadows.shadowOf(android.os.Looper.getMainLooper())
                .idleFor(java.time.Duration.ofMillis(450))
            fun center(id: Int): Float {
                val child = bar.findViewById<View>(id)
                val area = Rect()
                child.getDrawingRect(area)
                bar.offsetDescendantRectToMyCoords(child,area)
                return area.exactCenterX()
            }
            val start = center(from)
            val end = center(to)
            val time = SystemClock.uptimeMillis()
            fun send(action: Int, x: Float, delay: Long) {
                val event = MotionEvent.obtain(time,time+delay,action,x,bar.height/2f,0)
                bar.dispatchTouchEvent(event)
                event.recycle()
            }
            send(MotionEvent.ACTION_DOWN,start,0)
            send(MotionEvent.ACTION_MOVE,(start+end)/2,80)
            send(MotionEvent.ACTION_MOVE,end,150)
            assertEquals(from,nav.currentDestination?.id)
            send(if (cancel) MotionEvent.ACTION_CANCEL else MotionEvent.ACTION_UP,end,180)
            host.childFragmentManager.executePendingTransactions()
            val expected = if (cancel) from else to
            assertEquals(expected,nav.currentDestination?.id)
            assertEquals(expected,bar.selectedItemId)
        }
        drag(R.id.nav_dashboard,R.id.nav_agenda)
        drag(R.id.nav_agenda,R.id.nav_noticeboard,cancel=true)
        drag(R.id.nav_agenda,R.id.nav_dashboard)
        fun tap(id: Int) {
            bar.findViewById<View>(id).performClick()
            host.childFragmentManager.executePendingTransactions()
            assertEquals(id,nav.currentDestination?.id)
            assertEquals(id,bar.selectedItemId)
        }
        for (tab in listOf(R.id.nav_timetable,R.id.nav_grades,R.id.nav_agenda,R.id.nav_noticeboard)) {
            tap(tab)
            tap(R.id.nav_dashboard)
        }
        tap(R.id.nav_agenda)
        tap(R.id.nav_grades)
        nav.navigate(R.id.nav_results)
        tap(R.id.nav_dashboard)
        nav.navigate(R.id.nav_notes)
        assertEquals(R.id.nav_grades,bar.selectedItemId)
        tap(R.id.nav_dashboard)
        nav.navigate(R.id.nav_materials)
        assertEquals(R.id.nav_grades,bar.selectedItemId)
        tap(R.id.nav_dashboard)
        tap(R.id.nav_dashboard)
        activity.pause().stop().destroy()
    }
}
