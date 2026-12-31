package com.ilmangia.classemorta

import android.content.Intent
import android.os.Build
import android.Manifest
import android.content.pm.PackageManager
import android.content.res.Configuration
import android.view.ViewOutlineProvider
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import com.ilmangia.classemorta.data.RegisterWorker
import android.os.Bundle
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.launch
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import com.ilmangia.classemorta.ui.*
import com.ilmangia.classemorta.data.LessonAlerts
import androidx.navigation.fragment.NavHostFragment
import androidx.navigation.NavOptions
import com.ilmangia.classemorta.ui.reveal
import com.ilmangia.classemorta.databinding.ActivityMainBinding
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.ui.login.LoginActivity

class MainActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMainBinding

    private val notifications = registerForActivityResult(ActivityResultContracts.RequestPermission()) { allowed ->
        if (allowed) RegisterWorker.schedule(this)
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        openSection(intent)
    }

    private fun openSection(intent: Intent) {
        val id = when (intent.getStringExtra("section")) {
            "todo" -> R.id.nav_dashboard
            "timetable" -> R.id.nav_timetable
            "notes" -> R.id.nav_notes
            "grades" -> R.id.nav_results
            "notices" -> R.id.nav_noticeboard
            else -> return
        }
        intent.removeExtra("section")
        val host = supportFragmentManager.findFragmentById(R.id.nav_host_fragment) as NavHostFragment
        host.navController.popBackStack(R.id.nav_dashboard, false)
        if (id != R.id.nav_dashboard) host.navController.navigate(id)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        delegate.localNightMode = if (lightMode) AppCompatDelegate.MODE_NIGHT_NO else AppCompatDelegate.MODE_NIGHT_YES
        super.onCreate(savedInstanceState)

        supportActionBar?.hide()
        val api = ApiService.getInstance(this)
        if (api.currentSession.value == null) {
            startActivity(Intent(this, LoginActivity::class.java))
            finish()
            return
        }

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupNavigation()
        if (savedInstanceState == null) openSection(intent)
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS)
            != PackageManager.PERMISSION_GRANTED) {
            val settings = getSharedPreferences("alerts",0)
            if (!settings.getBoolean("asked",false)) {
                settings.edit().putBoolean("asked",true).apply()
                notifications.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
        } else RegisterWorker.schedule(this)
        lifecycleScope.launch {
            api.currentSession.collect { cookie ->
                if (cookie == null && !isFinishing) {
                    startActivity(Intent(this@MainActivity, LoginActivity::class.java))
                    finish()
                }
            }
        }
    }

    override fun onResume() {
        super.onResume()
        if (!isFinishing) LessonAlerts.schedule(this)
    }

    private fun setupNavigation() {
        val host = supportFragmentManager.findFragmentById(R.id.nav_host_fragment) as NavHostFragment
        val navController = host.navController

        // Header card background (matches web: white/dark surface with border + shadow, rounded)
        val isNight = (resources.configuration.uiMode and Configuration.UI_MODE_NIGHT_MASK) == Configuration.UI_MODE_NIGHT_YES
        val cardBg = ContextCompat.getColor(this, if (isNight) R.color.md_theme_surface else R.color.md_theme_surface)
        val cardBorder = ContextCompat.getColor(this, if (isNight) R.color.md_theme_surfaceVariant else R.color.md_theme_surfaceVariant)
        binding.header.setBackgroundResource(R.drawable.header_card_background)
        binding.header.elevation = 8f
        binding.header.outlineProvider = ViewOutlineProvider.BACKGROUND

        window.navigationBarColor = 0xFF030305.toInt()
        window.decorView.systemUiVisibility = window.decorView.systemUiVisibility and
            (android.view.View.SYSTEM_UI_FLAG_LIGHT_STATUS_BAR or android.view.View.SYSTEM_UI_FLAG_LIGHT_NAVIGATION_BAR).inv()

        fun switchTab(target: Int) {
            if (host.childFragmentManager.isStateSaved || navController.currentDestination?.id == target) return
            if (target == R.id.nav_dashboard && navController.popBackStack(R.id.nav_dashboard, false)) return
            val options = NavOptions.Builder()
                .setPopUpTo(R.id.nav_dashboard, false)
                .setLaunchSingleTop(true)
                .build()
            navController.navigate(target, null, options)
        }
        binding.bottomNav.setOnItemSelectedListener { item ->
            switchTab(item.itemId)
            navController.currentDestination?.id == item.itemId
        }
        binding.bottomNav.setOnItemReselectedListener { item -> switchTab(item.itemId) }
        window.statusBarColor = 0xFF070709.toInt()
        val api = ApiService.getInstance(this)
        lifecycleScope.launch {
            api.getProfile().onSuccess { profile ->
                binding.profile.text = listOf(profile.nome,profile.cognome)
                    .joinToString("") { it.trim().take(1) }.uppercase().ifBlank { "CM" }
                binding.profile.contentDescription = "Profilo e impostazioni " + profile.fullName
            }
        }
        binding.profile.setOnClickListener {
            showProfile(host.childFragmentManager.primaryNavigationFragment as? com.ilmangia.classemorta.ui.dashboard.DashboardFragment)
        }
        navController.addOnDestinationChangedListener { _, destination, _ ->
            binding.heading.reveal()
            val detail = destination.id in setOf(R.id.nav_results, R.id.nav_absences, R.id.nav_lessons, R.id.nav_notes, R.id.nav_materials)
            binding.heading.text = destination.label
            binding.backArrow.visibility = if (detail) android.view.View.VISIBLE else android.view.View.GONE
            binding.brand.contentDescription = if (detail) "Indietro" else "ClasseMorta"
            val back = if (detail) android.view.View.OnClickListener { navController.navigateUp() } else null
            binding.brand.setOnClickListener(back)
            binding.brand.isClickable = detail
            binding.heading.setOnClickListener(back)
            binding.heading.isClickable = detail
            val active = if (detail) R.id.nav_grades else destination.id
            binding.bottomNav.menu.findItem(active)?.isChecked = true
            binding.bottomNav.highlight(active)
        }
    }
}
