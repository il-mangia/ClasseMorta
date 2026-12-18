package com.ilmangia.classemorta.ui.bacheca

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Notice

class NoticeBoardAdapter : ListAdapter<Notice, NoticeBoardAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_notice_subject)
        val title: TextView = itemView.findViewById(R.id.text_notice_title)
        val date: TextView = itemView.findViewById(R.id.text_notice_date)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_notice, parent, false)
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Notice>() {
        override fun areItemsTheSame(oldItem: Notice, newItem: Notice) = oldItem.id == newItem.id
        override fun areContentsTheSame(oldItem: Notice, newItem: Notice) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val notice = getItem(position)
        holder.subject.text = notice.subject.ifBlank { "Circolare" }
        holder.title.text = notice.title.ifBlank { notice.description }
        holder.date.text = notice.date.ifBlank { "—" }

        // Mark read status
        if (notice.isRead) {
            holder.subject.alpha = 0.6f
        } else {
            holder.subject.alpha = 1f
        }
    }
}