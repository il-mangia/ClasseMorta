package com.ilmangia.classemorta.data

data class Profile(
    val nome: String = "",
    val cognome: String = "",
    val classe_desc: String = "",
    val school_name: String = "",
    val sede_desc: String = ""
) {
    val fullName: String get() = listOf(nome, cognome).filter { it.isNotBlank() }.joinToString(" ")
    val school: String get() = school_name.ifBlank { sede_desc }
}