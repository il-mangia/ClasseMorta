package com.ilmangia.classemorta.ui.compiti

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Homework

class HomeworkAdapter : ListAdapter<Homework, HomeworkAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_homework_subject)
        val description: TextView = itemView.findViewById(R.id.text_homework_desc)
        val dueDate: TextView = itemView.findViewById(R.id.text_homework_due)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_homework, parent, false)
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Homework>() {
        override fun areItemsTheSame(oldItem: Homework, newItem: Homework) =
            oldItem.subject + oldItem.due_date == newItem.subject + newItem.due_date

        override fun areContentsTheSame(oldItem: Homework, newItem: Homework) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val homework = getItem(position)
        holder.subject.text = homework.subject.ifBlank { "Compito" }
        holder.description.text = homework.description.ifBlank { "Nessuna descrizione" }
        holder.dueDate.text = "Scadenza: ${homework.due_date.ifBlank { "-" }}"
    }
}