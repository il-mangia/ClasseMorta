package com.ilmangia.classemorta

import android.content.Intent
import android.os.Bundle
import androidx.lifecycle.lifecycleScope
import kotlinx.coroutines.launch
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.widget.PopupMenu
import androidx.navigation.fragment.NavHostFragment
import androidx.navigation.ui.onNavDestinationSelected
import androidx.navigation.ui.setupWithNavController
import com.ilmangia.classemorta.databinding.ActivityMainBinding
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.ui.login.LoginActivity

class MainActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMainBinding

    override fun onCreate(savedInstanceState: Bundle?) {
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
        lifecycleScope.launch {
            api.currentSession.collect { cookie ->
                if (cookie == null && !isFinishing) {
                    startActivity(Intent(this@MainActivity, LoginActivity::class.java))
                    finish()
                }
            }
        }
    }

    private fun setupNavigation() {
        val host = supportFragmentManager.findFragmentById(R.id.nav_host_fragment) as NavHostFragment
        val navController = host.navController
        binding.bottomNav.setupWithNavController(navController)
        val more = PopupMenu(this, binding.more)
        more.inflate(R.menu.more_menu)
        more.menu.add("Esci")
        more.setOnMenuItemClickListener {
            if (it.itemId == 0) {
                ApiService.getInstance(this).logout()
                true
            } else it.onNavDestinationSelected(navController)
        }
        binding.more.setOnClickListener { more.show() }
        binding.customize.setOnClickListener {
            (host.childFragmentManager.primaryNavigationFragment as? com.ilmangia.classemorta.ui.dashboard.DashboardFragment)?.customize()
        }
        navController.addOnDestinationChangedListener { _, destination, _ ->
            val home = destination.id == R.id.nav_dashboard
            val color = if (home) 0xFF990500.toInt() else 0xFF202020.toInt()
            binding.header.setBackgroundColor(color)
            binding.root.setBackgroundColor(color)
            window.statusBarColor = color
            window.navigationBarColor = 0xFF111111.toInt()
            binding.heading.text = destination.label
            binding.customize.visibility = if (home) android.view.View.VISIBLE else android.view.View.GONE
        }
    }
}
