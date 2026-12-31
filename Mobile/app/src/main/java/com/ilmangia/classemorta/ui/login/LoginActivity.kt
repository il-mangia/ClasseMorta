package com.ilmangia.classemorta.ui.login

import android.content.Intent
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.view.inputmethod.EditorInfo
import android.view.autofill.AutofillManager
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import androidx.core.content.ContextCompat
import androidx.lifecycle.lifecycleScope
import com.ilmangia.classemorta.MainActivity
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.ActivityLoginBinding
import com.ilmangia.classemorta.ui.*
import com.ilmangia.classemorta.ui.glass
import com.ilmangia.classemorta.ui.reveal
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

        // Status and navigation bar colors matching the gradient
        window.statusBarColor = 0xFF09090B.toInt()
        window.navigationBarColor = 0xFF09090B.toInt()

        binding.loginRoot.reveal()
        setupViews()
    }

    private fun setupViews() {
        binding.editPassword.setOnEditorActionListener { _, actionId, _ ->
            if (actionId == EditorInfo.IME_ACTION_DONE) {
                attemptLogin()
                true
            } else {
                false
            }
        }

        binding.btnLogin.setOnClickListener {
            attemptLogin()
        }

        binding.btnGithub.setOnClickListener {
            val intent = Intent(Intent.ACTION_VIEW, Uri.parse("https://github.com/il-mangia/ClasseMorta"))
            startActivity(intent)
        }
    }

    private fun attemptLogin() {
        val username = binding.editUsername.text.toString().trim()
        val password = binding.editPassword.text.toString()

        if (username.isEmpty() || password.isEmpty()) {
            binding.textStatus.text = "Inserisci username e password"
            return
        }

        login(username, password)
    }

    private fun login(username: String, password: String) {
        binding.textStatus.text = getString(R.string.login_progress)

        binding.btnLogin.isEnabled = false
        lifecycleScope.launch {
            val result = api.login(username, password, binding.chkRemember.isChecked)
            binding.btnLogin.isEnabled = true
            if (result.isSuccess) {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                    getSystemService(AutofillManager::class.java)?.commit()
                }
                startActivity(Intent(this@LoginActivity, MainActivity::class.java))
                finish()
            } else {
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                    getSystemService(AutofillManager::class.java)?.cancel()
                }
                binding.textStatus.text = result.exceptionOrNull()?.message ?: getString(R.string.login_failed)
                Toast.makeText(this@LoginActivity, getString(R.string.login_failed), Toast.LENGTH_SHORT).show()
            }
        }
    }
}