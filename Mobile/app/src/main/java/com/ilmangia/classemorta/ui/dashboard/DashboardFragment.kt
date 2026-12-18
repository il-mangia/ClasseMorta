package com.ilmangia.classemorta.ui.dashboard

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.navigation.fragment.findNavController
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.data.Grade
import com.ilmangia.classemorta.databinding.FragmentDashboardBinding

class DashboardFragment : Fragment() {

    private var _binding: FragmentDashboardBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: LastGradesAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentDashboardBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadData()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = LastGradesAdapter()
        binding.recyclerLastGrades.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerLastGrades.adapter = adapter
    }

    private fun loadData() {
        lifecycleScope.launchWhenStarted {
            // Load profile
            val profileResult = api.getProfile()
            if (profileResult.isSuccess) {
                val profile = profileResult.getOrNull()!!
                binding.textWelcome.text = if (profile.fullName.isBlank())
                    getString(R.string.welcome_back)
                else
                    "Bentornato, ${profile.fullName}!"
                binding.textUserName.text = profile.fullName
                binding.textClass.text = "${getString(R.string.class_label)}: ${profile.classe_desc}"
                binding.textSchool.text = "${getString(R.string.school_label)}: ${profile.school_name}"
            }

            // Load last 5 grades
            val gradesResult = api.getGrades()
            if (gradesResult.isSuccess) {
                val grades = gradesResult.getOrNull()?.take(5) ?: emptyList()
                adapter.submitList(grades)
            }
        }
    }

    private fun setupClickListeners() {
        binding.btnViewAllGrades.setOnClickListener {
            findNavController().navigate(R.id.nav_grades)
        }

        binding.btnViewHomework.setOnClickListener {
            findNavController().navigate(R.id.nav_homework)
        }

        binding.btnLogout.setOnClickListener {
            api.logout()
            Toast.makeText(requireContext(), "Logout effettuato", Toast.LENGTH_SHORT).show()
        }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}