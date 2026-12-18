package com.ilmangia.classemorta.ui.voti

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Grade

class GradesAdapter : ListAdapter<Grade, GradesAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_grade_subject)
        val value: TextView = itemView.findViewById(R.id.text_grade_value)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_grade, parent, false)
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Grade>() {
        override fun areItemsTheSame(oldItem: Grade, newItem: Grade) =
            oldItem.subject == newItem.subject && oldItem.date == newItem.date

        override fun areContentsTheSame(oldItem: Grade, newItem: Grade) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val grade = getItem(position)
        holder.subject.text = grade.subject.ifBlank { "Materia" }
        holder.value.text = grade.value.ifBlank { "—" }
        holder.value.backgroundTintList = android.content.res.ColorStateList.valueOf(grade.gradeColor)

        // Show description if available
        holder.itemView.findViewById<TextView?>(R.id.text_grade_desc)?.let { desc ->
            if (grade.description.isNotBlank()) {
                desc.text = grade.description
                desc.visibility = View.VISIBLE
            } else {
                desc.visibility = View.GONE
            }
        }
    }
}
