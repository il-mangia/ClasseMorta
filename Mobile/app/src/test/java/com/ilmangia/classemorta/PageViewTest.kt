package com.ilmangia.classemorta

import com.ilmangia.classemorta.ui.bacheca.fitScale
import org.junit.Assert.assertEquals
import org.junit.Test

class PageViewTest {
    @Test fun portraitPageFitsShortScreen() {
        assertEquals(0.25f, fitScale(1280, 700, 2000, 2800), 0.0001f)
    }

    @Test fun landscapePageFitsNarrowScreen() {
        assertEquals(0.36f, fitScale(720, 1400, 2000, 1000), 0.0001f)
    }
}
