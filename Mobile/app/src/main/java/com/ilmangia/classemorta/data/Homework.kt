package com.ilmangia.classemorta.data

data class Homework(
    val subject: String = "",
    val due_date: String = "",
    val description: String = "",
    val completed: Boolean = false,
    val assigned: String = ""
)
