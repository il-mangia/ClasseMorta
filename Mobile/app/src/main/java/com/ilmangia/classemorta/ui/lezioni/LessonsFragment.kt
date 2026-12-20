package com.ilmangia.classemorta.ui.lezioni

import android.graphics.Color
import android.view.Gravity
import android.widget.LinearLayout
import androidx.navigation.fragment.findNavController
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.time.*
import java.util.Locale

class LessonsFragment : SchoolScreen() {
    private var month: YearMonth? = null
    private var job: Job? = null

    override fun load() {
        job?.cancel()
        body.removeAllViews()
        val current = YearMonth.from(schoolTime())
        val september = YearMonth.of(if (current.monthValue >= 9) current.year else current.year - 1,9)
        val choices = listOf<YearMonth?>(null) + (0L..9L).map { september.plusMonths(it) }
            .filter { it <= current }.reversed()
        tabs(choices.map { it?.heading() ?: "Recenti" },choices.indexOf(month)) {
            month = choices[it]
            load()
        }
        val loading = body.label("Caricamento…",14,muted,gap=10)
        job = scope.launch {
            val result = api.getLessons(month)
            body.removeView(loading)
            result.onSuccess { rows ->
                if (rows.isEmpty()) body.message("Nessuna lezione nel periodo")
                rows.byHour().forEach { body.box(card=true,gap=10).lessonGroup(it) }
            }.onFailure { body.message(it.message ?: "Lezioni non disponibili",true) }
        }
    }
}
