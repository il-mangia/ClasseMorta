package com.ilmangia.classemorta.ui.bacheca

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import kotlinx.coroutines.launch
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentBachecaBinding

class NoticeBoardFragment : Fragment() {

    private var _binding: FragmentBachecaBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: NoticeBoardAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentBachecaBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadNotices()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = NoticeBoardAdapter()
        binding.recyclerNoticeboard.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerNoticeboard.adapter = adapter
    }

    private fun loadNotices() {
        lifecycleScope.launch {
            val result = api.getNotices()
            if (result.isSuccess) {
                val notices = result.getOrNull() ?: emptyList()
                if (notices.isEmpty()) {
                    binding.textNoNotice.text = "Nessuna circolare disponibile."
                    binding.textNoNotice.visibility = View.VISIBLE
                    binding.recyclerNoticeboard.visibility = View.GONE
                } else {
                    binding.textNoNotice.visibility = View.GONE
                    binding.recyclerNoticeboard.visibility = View.VISIBLE
                    adapter.submitList(notices)
                }
            } else {
                binding.textNoNotice.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoNotice.visibility = View.VISIBLE
                binding.recyclerNoticeboard.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadNotices() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}