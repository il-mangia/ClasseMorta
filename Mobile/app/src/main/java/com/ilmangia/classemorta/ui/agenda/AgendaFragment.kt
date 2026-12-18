package com.ilmangia.classemorta.ui.agenda

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentAgendaBinding

class AgendaFragment : Fragment() {

    private var _binding: FragmentAgendaBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: AgendaAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentAgendaBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadAgenda()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = AgendaAdapter()
        binding.recyclerAgenda.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerAgenda.adapter = adapter
    }

    private fun loadAgenda() {
        lifecycleScope.launchWhenStarted {
            val result = api.getAgenda()
            if (result.isSuccess) {
                val events = result.getOrNull() ?: emptyList()
                if (events.isEmpty()) {
                    binding.textNoAgenda.visibility = View.VISIBLE
                    binding.recyclerAgenda.visibility = View.GONE
                } else {
                    binding.textNoAgenda.visibility = View.GONE
                    binding.recyclerAgenda.visibility = View.VISIBLE
                    adapter.submitList(events)
                }
            } else {
                binding.textNoAgenda.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoAgenda.visibility = View.VISIBLE
                binding.recyclerAgenda.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadAgenda() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}