package com.ilmangia.classemorta.ui.login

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

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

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
        binding.textStatus.text = "Accesso in corso..."

        lifecycleScope.launch {
            val result = api.login(username, password)
            if (result.isSuccess) {
                startActivity(Intent(this@LoginActivity, MainActivity::class.java))
                finish()
            } else {
                binding.textStatus.text = result.exceptionOrNull()?.message ?: "Accesso non riuscito"
                Toast.makeText(this@LoginActivity, "Accesso non riuscito", Toast.LENGTH_SHORT).show()
            }
        }
    }
}