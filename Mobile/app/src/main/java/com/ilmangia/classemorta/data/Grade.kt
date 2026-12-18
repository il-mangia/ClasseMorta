package com.ilmangia.classemorta.data

data class Grade(
    val subject: String = "",
    val value: String = "",
    val date: String = "",
    val description: String = "",
    val period: String = ""
) {
    val numericValue: Float get() = value.toFloatOrNull() ?: 0F
    val gradeColor: Int get() = when {
        numericValue >= 9 -> 0xFF4CAF50.toInt() // green
        numericValue >= 8 -> 0xFF81C784.toInt() // light green
        numericValue >= 6 -> 0xFFFFC107.toInt() // amber
        else -> 0xFFF44336.toInt() // red
    }
}