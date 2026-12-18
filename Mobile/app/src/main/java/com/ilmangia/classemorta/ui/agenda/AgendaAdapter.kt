package com.ilmangia.classemorta.ui.agenda

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Event

class AgendaAdapter : ListAdapter<Event, AgendaAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_event_subject)
        val date: TextView = itemView.findViewById(R.id.text_event_date)
        val description: TextView = itemView.findViewById(R.id.text_event_desc)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_event, parent, false)
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Event>() {
        override fun areItemsTheSame(oldItem: Event, newItem: Event) =
            oldItem.subject + oldItem.date == newItem.subject + newItem.date

        override fun areContentsTheSame(oldItem: Event, newItem: Event) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val event = getItem(position)
        holder.subject.text = (event.subject.ifBlank { event.title }).ifBlank { "Evento" }
        holder.date.text = event.date.ifBlank { "—" }
        holder.description.text = event.description.ifBlank { "Nessuna descrizione" }
    }
}