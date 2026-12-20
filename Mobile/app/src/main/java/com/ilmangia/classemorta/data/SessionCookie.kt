package com.ilmangia.classemorta.data

internal fun sessionCookie(headers: List<String>): String? =
    headers.map { it.substringBefore(';').trim() }
        .firstOrNull { it.startsWith("cm_session=") && it.substringAfter('=').isNotBlank() }

internal class Unauthorized : Exception("Sessione scaduta")

// Retry only a rejected session, never an ambiguous network failure.
internal suspend fun <T> retryExpired(
    session: String?,
    renew: suspend (String) -> String?,
    request: (String) -> T
): T {
    val cookie = session ?: throw Unauthorized()
    return try {
        request(cookie)
    } catch (_: Unauthorized) {
        request(renew(cookie) ?: throw Unauthorized())
    }
}
