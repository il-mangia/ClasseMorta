package com.ilmangia.classemorta.ui.lezioni

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Lesson

class LessonsAdapter : ListAdapter<Lesson, LessonsAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_lesson_subject)
        val teacher: TextView = itemView.findViewById(R.id.text_lesson_teacher)
        val date: TextView = itemView.findViewById(R.id.text_lesson_date)
        val description: TextView = itemView.findViewById(R.id.text_lesson_desc)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_lesson, parent, false)
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Lesson>() {
        override fun areItemsTheSame(oldItem: Lesson, newItem: Lesson) =
            oldItem.subject + oldItem.date == newItem.subject + newItem.date

        override fun areContentsTheSame(oldItem: Lesson, newItem: Lesson) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val lesson = getItem(position)
        holder.subject.text = lesson.subject.ifBlank { "Lezione" }
        holder.teacher.text = lesson.teacher.ifBlank { "—" }
        holder.date.text = lesson.date.ifBlank { "—" }
        holder.description.text = lesson.description.ifBlank { "Nessuna descrizione" }
    }
}