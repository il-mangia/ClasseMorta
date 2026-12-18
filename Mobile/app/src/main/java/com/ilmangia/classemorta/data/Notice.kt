package com.ilmangia.classemorta.data

data class Notice(
    val id: Int = 0,
    val subject: String = "",
    val title: String = "",
    val description: String = "",
    val date: String = "",
    val isRead: Boolean = false,
    val hasAttachment: Boolean = false
)