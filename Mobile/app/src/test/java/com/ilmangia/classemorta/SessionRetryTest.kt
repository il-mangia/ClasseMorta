package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.*
import kotlinx.coroutines.runBlocking
import org.junit.Assert.*
import org.junit.Test
import java.io.IOException

class SessionRetryTest {
    @Test fun expiredCookieIsReplacedBeforeRetry() = runBlocking {
        val attempts = mutableListOf<String>()
        val result = retryExpired("old", { "new" }) {
            attempts.add(it)
            if (it == "old") throw Unauthorized()
            "ok"
        }
        assertEquals("ok",result)
        assertEquals(listOf("old","new"),attempts)
    }

    @Test fun failedRetryDoesNotLoop() = runBlocking {
        var count = 0
        val error = runCatching {
            retryExpired<Unit>("old", { "new" }) {
                count++
                throw Unauthorized()
            }
        }.exceptionOrNull()
        assertTrue(error is Unauthorized)
        assertEquals(2,count)
    }

    @Test fun logoutAndConnectionErrorsDoNotTriggerLogin() = runBlocking {
        var count = 0
        for (cookie in listOf(null,"current")) {
            runCatching {
                retryExpired<Unit>(cookie,{ count++; "new" }) { throw IOException() }
            }
        }
        assertEquals(0,count)
    }
}
