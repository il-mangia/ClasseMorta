package com.ilmangia.classemorta.ui.lezioni

import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentLessonsBinding

class LessonsFragment : Fragment() {

    private var _binding: FragmentLessonsBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: LessonsAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentLessonsBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadLessons()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = LessonsAdapter()
        binding.recyclerLessons.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerLessons.adapter = adapter
    }

    private fun loadLessons() {
        viewLifecycleOwner.lifecycleScope.launchWhenStarted {
            val result = api.getLessons()
            if (result.isSuccess) {
                val lessons = result.getOrNull() ?: emptyList()
                if (lessons.isEmpty()) {
                    binding.textNoLessons.visibility = View.VISIBLE
                    binding.recyclerLessons.visibility = View.GONE
                } else {
                    binding.textNoLessons.visibility = View.GONE
                    binding.recyclerLessons.visibility = View.VISIBLE
                    adapter.submitList(lessons)
                }
            } else {
                binding.textNoLessons.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoLessons.visibility = View.VISIBLE
                binding.recyclerLessons.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadLessons() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}