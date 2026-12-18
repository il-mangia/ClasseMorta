package com.ilmangia.classemorta

import com.ilmangia.classemorta.data.Notice
import com.ilmangia.classemorta.data.preparePreview
import kotlinx.coroutines.runBlocking
import org.junit.Assert.*
import org.junit.Test

class NoticePreviewTest {
    private val notice = Notice(id = 123, code = "CF_1", hasAttachment = true)

    @Test fun waitsForReadConfirmation() = runBlocking {
        var calls = 0
        val ready = notice.preparePreview {
            assertEquals(notice, it)
            calls++
            Result.success(Unit)
        }.getOrThrow()
        assertEquals(1, calls)
        assertEquals(notice.copy(isRead = true), ready)
    }

    @Test fun doesNotRepeatConfirmation() = runBlocking {
        val read = notice.copy(isRead = true)
        assertEquals(read, read.preparePreview { error("Unexpected confirmation") }.getOrThrow())
    }

    @Test fun failedConfirmationBlocksPreview() = runBlocking {
        val result = notice.preparePreview { Result.failure(Exception("Errore")) }
        assertNull(result.getOrNull())
        assertFalse(notice.isRead)
    }
}
