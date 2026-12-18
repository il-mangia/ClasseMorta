package com.ilmangia.classemorta.ui.login

import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.ActivityLoginBinding
import kotlinx.coroutines.launch

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding
    private val api: ApiService by lazy { ApiService.getInstance(this) }
    private val prefs by lazy { getSharedPreferences("session", Context.MODE_PRIVATE) }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // Check for saved credentials (auto-login)
        checkAutoLogin()

        setupViews()
    }

    private fun checkAutoLogin() {
        val savedUsername = prefs.getString("saved_username", null)
        val savedPassword = prefs.getString("saved_password", null)

        if (savedUsername != null && savedPassword != null) {
            binding.editUsername.setText(savedUsername)
            binding.editPassword.setText(savedPassword)
            binding.chkRemember.isChecked = true
            // Auto-login if checkbox is checked
            binding.btnLogin.performClick()
        }
    }

    private fun setupViews() {
        binding.btnLogin.setOnClickListener {
            val username = binding.editUsername.text.toString().trim()
            val password = binding.editPassword.text.toString()

            if (username.isEmpty() || password.isEmpty()) {
                binding.textStatus.text = "Inserisci username e password"
                return@setOnClickListener
            }

            // Save credentials if checkbox is checked
            if (binding.chkRemember.isChecked) {
                prefs.edit()
                    .putString("saved_username", username)
                    .putString("saved_password", password)
                    .apply()
            } else {
                prefs.edit()
                    .remove("saved_username")
                    .remove("saved_password")
                    .apply()
            }

            login(username, password)
        }

        binding.btnLoginSpaggiari.setOnClickListener {
            // Login via Spaggiari web
            loginViaSpaggiari()
        }
    }

    private fun loginViaSpaggiari() {
        // Opens Spaggiari web login - user enters credentials on web
        val intent = Intent(Intent.ACTION_VIEW)
        intent.data = android.net.Uri.parse("https://web.spaggiari.eu/home/app/default/login.php")
        startActivity(intent)
    }

    private fun login(username: String, password: String) {
        binding.textStatus.text = getString(R.string.login_progress)

        lifecycleScope.launch {
            val result = api.login(username, password)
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