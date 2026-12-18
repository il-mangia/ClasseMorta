package com.ilmangia.classemorta.ui.compiti

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentHomeworkBinding

class HomeworkFragment : Fragment() {

    private var _binding: FragmentHomeworkBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: HomeworkAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentHomeworkBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadHomework()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = HomeworkAdapter()
        binding.recyclerHomework.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerHomework.adapter = adapter
    }

    private fun loadHomework() {
        viewLifecycleOwner.lifecycleScope.launchWhenStarted {
            val result = api.getHomework()
            if (result.isSuccess) {
                val homework = result.getOrNull() ?: emptyList()
                if (homework.isEmpty()) {
                    binding.textNoHomework.visibility = View.VISIBLE
                    binding.recyclerHomework.visibility = View.GONE
                } else {
                    binding.textNoHomework.visibility = View.GONE
                    binding.recyclerHomework.visibility = View.VISIBLE
                    adapter.submitList(homework)
                }
            } else {
                binding.textNoHomework.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoHomework.visibility = View.VISIBLE
                binding.recyclerHomework.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadHomework() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}