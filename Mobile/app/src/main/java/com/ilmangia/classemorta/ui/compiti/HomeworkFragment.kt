package com.ilmangia.classemorta.ui.compiti

import android.graphics.Color
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.core.view.isVisible
import androidx.fragment.app.Fragment
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.ApiService
import com.ilmangia.classemorta.databinding.FragmentHomeworkBinding
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

class HomeworkFragment : Fragment() {

    private var _binding: FragmentHomeworkBinding? = null
    private val binding get() = _binding!!

    private lateinit var api: ApiService
    private lateinit var adapter: HomeworkAdapter
    private var highlightSubject: String? = null
    private var highlightDueDate: String? = null

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, savedInstanceState: Bundle?): View {
        _binding = FragmentHomeworkBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        api = ApiService.getInstance(requireContext())
        setupRecyclerView()
        loadHomework()
        setupClickListeners()

        // Get highlight arguments
        arguments?.let { args ->
            highlightSubject = args.getString("subject")
            highlightDueDate = args.getString("due_date")
        }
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

                    // Highlight the selected item if arguments provided
                    if (highlightSubject != null && highlightDueDate != null) {
                        highlightMatchingItem(homework)
                    }
                }
            } else {
                binding.textNoHomework.text = result.exceptionOrNull()?.message ?: "Errore di rete"
                binding.textNoHomework.visibility = View.VISIBLE
                binding.recyclerHomework.visibility = View.GONE
            }
        }
    }

    private fun highlightMatchingItem(homework: List<com.ilmangia.classemorta.data.Homework>) {
        val index = homework.indexOfFirst { it.subject == highlightSubject && it.due_date == highlightDueDate }
        if (index >= 0) {
            // Scroll to the item
            binding.recyclerHomework.scrollToPosition(index)

            // Highlight after a brief delay to ensure layout is done
            viewLifecycleOwner.lifecycleScope.launch {
                delay(100)
                val viewHolder = binding.recyclerHomework.findViewHolderForAdapterPosition(index)
                viewHolder?.itemView?.let { itemView ->
                    // Apply highlight border animation
                    itemView.animate()
                        .setDuration(300)
                        .alpha(0.5f)
                        .withEndAction {
                            itemView.animate().setDuration(300).alpha(1f).start()
                        }
                        .start()

                    // Set a highlight background
                    val cardView = itemView.findViewById<androidx.cardview.widget.CardView>(R.id.card_homework)
                        ?: itemView as? androidx.cardview.widget.CardView
                    cardView?.let { card ->
                        val originalColor = card.cardBackgroundColor
                        val highlightColor = Color.rgb(229, 53, 43) // accent red
                        card.setCardBackgroundColor(highlightColor)
                        // Reset after 2 seconds
                        itemView.postDelayed({
                            card.setCardBackgroundColor(originalColor)
                        }, 2000)
                    }
                }
            }
        }
        // Clear highlight args so it doesn't re-highlight on refresh
        highlightSubject = null
        highlightDueDate = null
    }

    private fun setupClickListeners() {
        binding.fabRefresh.setOnClickListener { loadHomework() }
    }

    override fun onDestroyView() {
        super.onDestroyView()
        _binding = null
    }
}