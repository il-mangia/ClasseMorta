package com.ilmangia.classemorta.data

data class Grade(
    val subject: String = "",
    val value: String = "",
    val date: String = "",
    val description: String = "",
    val period: String = "",
    val type: String = "",
    val decimal: Double? = null,
    val weight: Double = 1.0,
    val excluded: Boolean = false,
    val canceled: Boolean = false,
    val id: String = "",
    val teacher: String = ""
) {
    val notificationValue: Double? get() = letters[value.trim().lowercase()] ?: decimal
        ?: value.trim().replace(",", ".").replace(" ", "").replace("½", ".5").toDoubleOrNull()

    val score: Double? get() {
        val code = value.trim().lowercase()
        if (canceled || weight <= 0 || code in setOf("-", "+", "g", "nc", "es", "cp")) return null
        letters[code]?.let { return it }
        if (excluded) return null
        return (decimal ?: code.replace(",", ".").replace(" ", "").replace("½", ".5").toDoubleOrNull())
            ?.takeIf { it in 0.0..10.0 }
    }

    val numericValue: Float get() = value.trim().replace(',', '.').replace("½", ".5").toFloatOrNull() ?: 0F
    val gradeColor: Int get() = when {
        numericValue >= 9 -> 0xFF4CAF50.toInt() // green
        numericValue >= 8 -> 0xFF81C784.toInt() // light green
        numericValue >= 6 -> 0xFFFFC107.toInt() // amber
        else -> 0xFFF44336.toInt() // red
    }
}

private val letters = mapOf("o" to 10.0, "ds" to 9.0, "b" to 8.0, "dc" to 7.0,
    "s" to 6.0, "i" to 5.5, "np" to 4.0)

fun List<Grade>.mean(): Double? {
    val valid = filter { it.score != null }
    return if (valid.isEmpty()) null else valid.sumOf { it.score!! * it.weight } / valid.sumOf { it.weight }
}

fun List<Grade>.overall() = groupBy { it.subject }.values.mapNotNull { it.mean() }
    .takeIf { it.isNotEmpty() }?.average()
