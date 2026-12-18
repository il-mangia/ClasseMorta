package com.ilmangia.classemorta.ui.materiali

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
import com.ilmangia.classemorta.databinding.FragmentMaterialiBinding

class MaterialsFragment : Fragment() {

    private var _binding: FragmentMaterialiBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: MaterialsAdapter

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentMaterialiBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadMaterials()
        setupClickListeners()
    }

    private fun setupRecyclerView() {
        adapter = MaterialsAdapter()
        binding.recyclerMaterials.layoutManager = LinearLayoutManager(requireContext())
        binding.recyclerMaterials.adapter = adapter
    }

    private fun loadMaterials() {
        viewLifecycleOwner.lifecycleScope.launch {
            val result = api.getMaterials()
            if (result.isSuccess) {
                val materials = result.getOrNull() ?: emptyList()
                if (materials.isEmpty()) {
                    binding.textNoMaterials.text = "Nessun materiale didattico disponibile."
                    binding.textNoMaterials.visibility = View.VISIBLE
                    binding.recyclerMaterials.visibility = View.GONE
                } else {
                    binding.textNoMaterials.visibility = View.GONE
                    binding.recyclerMaterials.visibility = View.VISIBLE
                    adapter.submitList(materials)
                }
            } else {
                binding.textNoMaterials.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoMaterials.visibility = View.VISIBLE
                binding.recyclerMaterials.visibility = View.GONE
            }
        }
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadMaterials() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}