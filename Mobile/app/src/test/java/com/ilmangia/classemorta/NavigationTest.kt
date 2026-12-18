package com.ilmangia.classemorta

import java.io.File
import javax.xml.parsers.DocumentBuilderFactory
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class NavigationTest {
    private fun ids(resource: String, tag: String): List<String> {
        val document = DocumentBuilderFactory.newInstance().newDocumentBuilder()
            .parse(File("src/main/res/$resource.xml"))
        val nodes = document.getElementsByTagName(tag)
        return List(nodes.length) {
            nodes.item(it).attributes.getNamedItem("android:id").nodeValue.substringAfter('/')
        }
    }

    @Test
    fun bottomBarFitsAndAllDestinationsAreReachable() {
        val bar = ids("menu/bottom_nav_menu", "item")
        assertTrue(bar.size <= 5)
        assertEquals(listOf("nav_dashboard", "nav_timetable", "nav_grades", "nav_agenda", "nav_noticeboard"), bar)
        val destinations = bar + ids("menu/more_menu", "item")
        assertEquals(ids("navigation/nav_graph", "fragment").sorted(), destinations.sorted())
    }
}
