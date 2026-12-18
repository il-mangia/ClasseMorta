package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.sessionCookie
import org.junit.Assert.*
import org.junit.Test

class SessionCookieTest {
    @Test fun selectsSessionRegardlessOfOrder() {
        val headers = listOf("cv_username=deleted; Max-Age=0", "cm_session=abc; HttpOnly")
        assertEquals("cm_session=abc", sessionCookie(headers))
        assertEquals("cm_session=abc", sessionCookie(headers.reversed()))
    }

    @Test fun rejectsMissingOrEmptySession() {
        assertNull(sessionCookie(listOf("cm_session=; Path=/", "cv_username=deleted")))
        assertNull(sessionCookie(emptyList()))
    }
}
