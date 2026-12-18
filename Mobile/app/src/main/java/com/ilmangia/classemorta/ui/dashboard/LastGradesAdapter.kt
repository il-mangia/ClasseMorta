package com.ilmangia.classemorta.ui.dashboard

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Grade

class LastGradesAdapter : ListAdapter<Grade, LastGradesAdapter.ViewHolder>(DiffCallback()) {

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
        holder.subject.text = grade.subject.ifBlank { "Voto" }
        holder.value.text = grade.value.ifBlank { "—" }
        holder.value.setTextColor(grade.gradeColor)

        // Update badge background color based on grade
        val badge = holder.value.parent as ViewGroup
        val background = badge.getResources().getDrawable(R.drawable.badge_grade_bg, null)
        background.setTint(grade.gradeColor)
    }
}