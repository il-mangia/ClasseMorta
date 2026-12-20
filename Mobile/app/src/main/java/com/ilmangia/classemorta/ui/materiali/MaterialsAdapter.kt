package com.ilmangia.classemorta.ui.materiali

import com.ilmangia.classemorta.ui.glass
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.Material

class MaterialsAdapter : ListAdapter<Material, MaterialsAdapter.ViewHolder>(DiffCallback()) {

    class ViewHolder(itemView: View) : RecyclerView.ViewHolder(itemView) {
        val subject: TextView = itemView.findViewById(R.id.text_material_subject)
        val title: TextView = itemView.findViewById(R.id.text_material_title)
        val date: TextView = itemView.findViewById(R.id.text_material_date)

        companion object {
            fun create(parent: ViewGroup): ViewHolder {
                val view = LayoutInflater.from(parent.context)
                    .inflate(R.layout.item_material, parent, false)
                view.glass()
                return ViewHolder(view)
            }
        }
    }

    class DiffCallback : DiffUtil.ItemCallback<Material>() {
        override fun areItemsTheSame(oldItem: Material, newItem: Material) = oldItem.id == newItem.id
        override fun areContentsTheSame(oldItem: Material, newItem: Material) = oldItem == newItem
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) = ViewHolder.create(parent)

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val material = getItem(position)
        holder.subject.text = material.subject.ifBlank { "Materiale" }
        holder.title.text = material.title.ifBlank { material.description }
        holder.date.text = material.date.ifBlank { "—" }
    }
}
