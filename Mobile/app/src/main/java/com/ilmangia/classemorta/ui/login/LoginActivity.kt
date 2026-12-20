package com.ilmangia.classemorta.ui.login

import android.content.Intent
import androidx.appcompat.app.AppCompatDelegate
import com.ilmangia.classemorta.ui.*
import com.ilmangia.classemorta.ui.glass
import com.ilmangia.classemorta.ui.reveal
import android.os.Bundle
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.ActivityLoginBinding
import kotlinx.coroutines.launch

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding
    private val api: ApiService by lazy { ApiService.getInstance(this) }

    override fun onCreate(savedInstanceState: Bundle?) {
        delegate.localNightMode = if (lightMode) AppCompatDelegate.MODE_NIGHT_NO else AppCompatDelegate.MODE_NIGHT_YES
        super.onCreate(savedInstanceState)

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        if (api.currentSession.value != null) {
            startActivity(Intent(this, MainActivity::class.java))
            finish()
            return
        }
        window.statusBarColor = 0xFF10181D.toInt()
        window.navigationBarColor = 0xFF090D12.toInt()
        if (lightMode) binding.root.setBackgroundColor(0xFFF0F1F6.toInt())
        else if (liquidMode) binding.root.background = Aurora()
        binding.loginRoot.reveal()
        binding.layoutUsername.glass()
        binding.layoutPassword.glass()
        binding.btnLogin.backgroundTintList = null
        binding.btnLogin.glass(0xE69F2026.toInt(),26f,true)
        binding.btnLogin.setTextColor(android.graphics.Color.WHITE)
        setupViews()
    }

    private fun setupViews() {
        binding.btnLogin.setOnClickListener {
            val username = binding.editUsername.text.toString().trim()
            val password = binding.editPassword.text.toString()

            if (username.isEmpty() || password.isEmpty()) {
                binding.textStatus.text = "Inserisci username e password"
                return@setOnClickListener
            }

            login(username, password)
        }
    }

    private fun login(username: String, password: String) {
        binding.textStatus.text = getString(R.string.login_progress)

        binding.btnLogin.isEnabled = false
        lifecycleScope.launch {
            val result = api.login(username, password, binding.chkRemember.isChecked)
            binding.btnLogin.isEnabled = true
            if (result.isSuccess) {
                startActivity(Intent(this@LoginActivity, MainActivity::class.java))
                finish()
            } else {
                binding.textStatus.text = result.exceptionOrNull()?.message ?: getString(R.string.login_failed)
                Toast.makeText(this@LoginActivity, getString(R.string.login_failed), Toast.LENGTH_SHORT).show()
            }
        }
    }
}
