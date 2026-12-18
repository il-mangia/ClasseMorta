package com.ilmangia.classemorta.data

internal fun sessionCookie(headers: List<String>): String? =
    headers.map { it.substringBefore(';').trim() }
        .firstOrNull { it.startsWith("cm_session=") && it.substringAfter('=').isNotBlank() }
