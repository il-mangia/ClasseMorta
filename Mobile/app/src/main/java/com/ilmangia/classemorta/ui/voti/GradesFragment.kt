package com.ilmangia.classemorta.ui.voti

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentGradesBinding

class GradesFragment : Fragment() {

    private var _binding: FragmentGradesBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: GradesAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentGradesBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadGrades()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = GradesAdapter()
        binding.recyclerGrades.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerGrades.adapter = adapter
    }

    private fun loadGrades() {
        lifecycleScope.launchWhenStarted {
            val result = api.getGrades()
            if (result.isSuccess) {
                val grades = result.getOrNull() ?: emptyList()
                if (grades.isEmpty()) {
                    binding.textNoGrades.visibility = View.VISIBLE
                    binding.recyclerGrades.visibility = View.GONE
                } else {
                    binding.textNoGrades.visibility = View.GONE
                    binding.recyclerGrades.visibility = View.VISIBLE
                    adapter.submitList(grades)
                }
            } else {
                binding.textNoGrades.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoGrades.visibility = View.VISIBLE
                binding.recyclerGrades.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadGrades() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}