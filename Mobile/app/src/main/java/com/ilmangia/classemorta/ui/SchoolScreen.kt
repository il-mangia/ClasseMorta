package com.ilmangia.classemorta.ui

import android.graphics.*
import android.os.Bundle
import android.view.*
import android.view.ViewOutlineProvider
import android.widget.*
import androidx.lifecycle.lifecycleScope
import androidx.navigation.fragment.findNavController
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import androidx.core.content.ContextCompat
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.util.Locale

import androidx.fragment.app.Fragment
import android.graphics.drawable.GradientDrawable

const val WHITE = -1
val muted = Color.rgb(201,210,217)
val accent = Color.rgb(229,53,43)
fun Double?.display() = this?.let { String.format(Locale.ITALY, "%.2f", it) } ?: "—"

abstract class SchoolScreen : Fragment() {
    val api get() = ApiService.getInstance(requireContext())
    val scope get() = viewLifecycleOwner.lifecycleScope
    val ctx get() = requireContext()
    val Int.dp get() = (this * resources.displayMetrics.density).toInt()
    fun shape(color: Int, radius: Int = 13, border: Boolean = false) = GradientDrawable().apply {
        setColor(color)
        cornerRadius = radius.dp.toFloat()
        if (border) setStroke(1.dp, Color.rgb(48,48,50))
    }

    // View references to avoid fragile hierarchy traversal
    private var _refreshLayout: SwipeRefreshLayout? = null
    private var _bodyContainer: LinearLayout? = null

    val refreshLayout: SwipeRefreshLayout
        get() = _refreshLayout ?: (requireView() as SwipeRefreshLayout).also { _refreshLayout = it }

    val body: LinearLayout
        get() = _bodyContainer ?: refreshLayout.findViewById<LinearLayout>(android.R.id.content)
            .also { _bodyContainer = it } ?: run {
                // Fallback: traverse hierarchy safely
                val scroll = refreshLayout.getChildAt(0) as? ScrollView
                    ?: throw IllegalStateException("Expected ScrollView as SwipeRefreshLayout child")
                val linear = scroll.getChildAt(0) as? LinearLayout
                    ?: throw IllegalStateException("Expected LinearLayout as ScrollView child")
                _bodyContainer = linear
                linear
            }

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, state: Bundle?): View {
        val refresh = SwipeRefreshLayout(ctx).apply {
            id = android.R.id.content // Use a known ID for reliable findViewById
            setColorSchemeColors(Color.rgb(229,53,43), Color.rgb(34,197,94))
            setProgressViewOffset(false, 0, (48 * resources.displayMetrics.density).toInt())
            setOnRefreshListener { onSwipeRefresh() }
        }
        val surface = ScrollView(ctx)
        surface.setBackgroundColor(Color.TRANSPARENT)
        surface.isVerticalScrollBarEnabled = false
        val bodyContainer = LinearLayout(ctx).apply {
            id = android.R.id.list // Known ID for the LinearLayout
            orientation = LinearLayout.VERTICAL
            setPadding(10.dp,7.dp,10.dp,18.dp)
        }
        surface.addView(bodyContainer)
        refresh.addView(surface)
        _refreshLayout = refresh
        _bodyContainer = bodyContainer
        return refresh
    }

    /** Called when user pulls down to refresh. Override in subclasses. */
    open fun onSwipeRefresh() {
        // Default: just stop the spinner
        refreshLayout.isRefreshing = false
    }
    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        body.label("Caricamento…", 15, muted)
        load()
    }
    abstract fun load()
    fun LinearLayout.box(horizontal: Boolean = false, card: Boolean = false, weight: Boolean = false,
                         gap: Int = 0, pad: Int = if (card) 14 else 0): LinearLayout {
        val child = LinearLayout(ctx)
        child.orientation = if (horizontal) LinearLayout.HORIZONTAL else LinearLayout.VERTICAL
        child.gravity = Gravity.CENTER_VERTICAL
        val vertical = if (card) minOf(11,pad) else pad
        child.setPadding(pad.dp,vertical.dp,pad.dp,vertical.dp)
        if (card) {
            child.setBackgroundResource(R.drawable.card_background)
            child.elevation = 4f * resources.displayMetrics.density
            child.outlineProvider = ViewOutlineProvider.BACKGROUND
            if (childCount < 6) child.reveal(childCount * 32L)
        }
        addView(child, LinearLayout.LayoutParams(if (weight) 0 else -1, -2, if (weight) 1f else 0f).apply {
            topMargin = gap.dp
        })
        return child
    }

    /** Card with extra outer padding so drawable borders can render OUTSIDE the card content */
    fun LinearLayout.outerBorderCard(horizontal: Boolean = false, weight: Boolean = false,
                                     gap: Int = 0, innerPad: Int = 14, outerPad: Int = 8): LinearLayout {
        val container = LinearLayout(ctx)
        container.orientation = LinearLayout.VERTICAL
        container.setPadding(outerPad.dp, outerPad.dp, outerPad.dp, outerPad.dp)
        val card = LinearLayout(ctx)
        card.orientation = if (horizontal) LinearLayout.HORIZONTAL else LinearLayout.VERTICAL
        card.gravity = Gravity.CENTER_VERTICAL
        val vertical = minOf(11, innerPad)
        card.setPadding(innerPad.dp, vertical.dp, innerPad.dp, vertical.dp)
        container.addView(card, LinearLayout.LayoutParams(-1, -2))
        addView(container, LinearLayout.LayoutParams(if (weight) 0 else -1, -2, if (weight) 1f else 0f).apply {
            topMargin = gap.dp
        })
        return card
    }

    fun LinearLayout.label(value: String, size: Int = 15, ink: Int = WHITE, bold: Boolean = false,
                           gap: Int = 0, center: Boolean = false): TextView {
        val t = TextView(ctx)
        t.includeFontPadding = false
        t.text = value
        t.textSize = size.toFloat()
        t.setTextColor(if (!ctx.lightMode) ink else when (ink) {
            WHITE -> 0xFF16161C.toInt()
            muted -> 0xFF50535F.toInt()
            0xFFFF8076.toInt(), Color.rgb(255,130,117) -> 0xFFAB1925.toInt()
            else -> ink
        })
        if (bold) t.typeface = Typeface.create("sans-serif-medium", Typeface.NORMAL)
        if (center) t.gravity = Gravity.CENTER
        addView(t, LinearLayout.LayoutParams(if (orientation == LinearLayout.VERTICAL) -1 else -2,-2).apply {
            topMargin = gap.dp
        })
        return t
    }

    fun LinearLayout.pill(value: String, selected: Boolean = false, action: () -> Unit): TextView {
        return label(value,14,WHITE,true,4,true).apply {
            glass(if (selected) 0xEB981F26.toInt() else 0xF017161C.toInt(),24f,true)
            if (selected) { setTextColor(WHITE); reveal() }
            setPadding(14.dp,9.dp,14.dp,9.dp)
            setOnClickListener { action() }
            (layoutParams as LinearLayout.LayoutParams).marginEnd = 5.dp
        }
    }

    fun tabs(names: List<String>, index: Int, select: (Int) -> Unit) {
        val scroll = HorizontalScrollView(ctx)
        scroll.isHorizontalScrollBarEnabled = false
        val row = LinearLayout(ctx)
        scroll.addView(row)
        body.addView(scroll)
        names.forEachIndexed { i, name ->
            val t = row.pill(name, index == i) { select(i) }
            if (i == index) scroll.post { scroll.scrollTo(t.left - 32.dp,0) }
        }
    }

    fun LinearLayout.message(text: String, retry: Boolean = false) {
        val card = box(card = true, gap = 10)
        card.label(text, 15, muted)
        if (retry) card.pill("Riprova") { body.removeAllViews(); load() }
    }

    fun LinearLayout.ring(value: Double?, size: Int) {
        val ring = object : View(ctx) {
            val p = Paint(Paint.ANTI_ALIAS_FLAG)
            val ink = when {
                value == null -> muted
                ctx.lightMode -> if (value >= 6) Color.rgb(13,116,59) else Color.rgb(170,24,40)
                value >= 6 -> Color.rgb(91,232,147)
                else -> Color.rgb(255,111,108)
            }
            val caption = value.display()
            var progress = 1f
            private val animation = android.animation.ValueAnimator.ofFloat(0f,1f).apply {
                duration = 690
                interpolator = android.view.animation.DecelerateInterpolator()
                addUpdateListener { progress = it.animatedValue as Float; invalidate() }
            }
            override fun onAttachedToWindow() {
                super.onAttachedToWindow()
                if (android.animation.ValueAnimator.areAnimatorsEnabled() && value != null) animation.start()
            }
            override fun onDetachedFromWindow() {
                animation.cancel()
                super.onDetachedFromWindow()
            }
            override fun onDraw(canvas: Canvas) {
                val d = minOf(width,height).toFloat()
                val r = d * .414f
                val x = width/2f
                val y = height/2f
                val angle = 36f * (value?.toFloat() ?: 0f) * progress
                p.style = Paint.Style.STROKE
                p.strokeCap = Paint.Cap.ROUND
                p.strokeWidth = d * .092f
                p.color = 0x59433F4B
                canvas.drawCircle(x,y,r,p)
                p.color = 0x3DAEA6BB
                p.strokeWidth = d * .012f
                canvas.drawCircle(x,y,r+d*.04f,p)
                if (angle > 0) {
                    for (layer in 0..3) {
                        p.color = ink
                        p.alpha = when(layer) { 0 -> 22; 1 -> 46; 2 -> 185; else -> 255 }
                        p.strokeWidth = d * (.16f - layer*.033f)
                        canvas.drawArc(x-r,y-r,x+r,y+r,-90f,angle,false,p)
                    }
                    p.color = 0xA8FFFFFF.toInt()
                    p.strokeWidth = d*.011f
                    val outer = r+d*.024f
                    canvas.drawArc(x-outer,y-outer,x+outer,y+outer,-90f,angle,false,p)
                }
                p.style = Paint.Style.FILL
                p.color = ink
                p.typeface = Typeface.DEFAULT_BOLD
                p.textAlign = Paint.Align.CENTER
                p.textSize = d * .205f
                canvas.drawText(caption,x,y-(p.descent()+p.ascent())/2,p)
            }
        }
        ring.contentDescription = "Media " + value.display()
        addView(ring, LinearLayout.LayoutParams(size.dp,size.dp).apply { gravity = Gravity.CENTER; topMargin = 5.dp })
    }

    fun LinearLayout.grade(grade: Grade, compact: Boolean = false) {
        val score = grade.score
        val color = when {
            score == null -> 0xFF415B80
            score >= 8 -> 0xFF12693E
            score >= 6 -> 0xFF206F49
            score >= 5 -> 0xFFA14D00
            else -> 0xFFB22422
        }
        val badge = box(true).label(grade.value.ifBlank { "—" },16,WHITE,true)
        badge.setTextColor(WHITE)
        badge.glass(color.toInt(),22f,true)
        badge.setPadding(13.dp,4.dp,13.dp,4.dp)
        val icon = when {
            grade.type.contains("oral",true) -> R.drawable.cm_voice
            grade.type.contains("pratic",true) -> R.drawable.cm_hand
            grade.type.contains("scritt",true) -> R.drawable.cm_edit
            else -> null
        }
        icon?.let {
            val drawable = ctx.getDrawable(it)?.apply { setBounds(0,0,15.dp,15.dp) }
            badge.compoundDrawablePadding = 6.dp
            badge.setCompoundDrawables(null,null,drawable,null)
        }
        label(grade.subject.uppercase(Locale.ITALY),14,WHITE,true,5).apply {
            maxLines = if (compact) 1 else 3
            ellipsize = android.text.TextUtils.TruncateAt.END
        }
        label(if (compact) grade.type else listOf(grade.type,grade.date).filter { it.isNotBlank() }.joinToString(" • "),13,muted)
        if (grade.teacher.isNotBlank()) {
            label(grade.teacher,13,muted,gap=2).apply {
                if (compact) {
                    maxLines = 1
                    ellipsize = android.text.TextUtils.TruncateAt.END
                }
            }
        } else if (!compact) label("Docente non indicato",13,muted,gap=2)
        if (!compact && grade.description.isNotBlank() && grade.description != grade.type) label(grade.description,14,muted, gap=4)
    }

    fun openGrades(filter: String) {
        findNavController().navigate(R.id.nav_results, Bundle().apply { putString("filter",filter) })
    }

    fun LinearLayout.recent(list: List<Grade>) {
        val pages = list.take(12).chunked(4)
        val grid = box()
        val dots = label("",14,muted,gap=5,center=true)
        if (pages.size == 1) dots.visibility = View.GONE
        var page = 0
        fun render(index: Int) {
            page = index
            grid.removeAllViews()
            grid.reveal()
            for (pair in pages[page].chunked(2)) {
                val row = grid.box(true,gap=10)
                pair.forEach { g -> row.box(weight=true,pad=2).grade(g,true) }
                if (pair.size == 1) row.box(weight=true)
            }
            dots.text = pages.indices.joinToString("  ") { if (it == page) "●" else "·" }
        }
        render(0)
        dots.setOnClickListener { render((page+1)%pages.size) }
        grid.setOnClickListener { openGrades("Ultimi voti") }
        val gestures = GestureDetector(ctx,object : GestureDetector.SimpleOnGestureListener() {
            override fun onDown(e: MotionEvent) = true
            override fun onSingleTapUp(e: MotionEvent): Boolean {
                return grid.performClick()
            }
            override fun onFling(a: MotionEvent?, b: MotionEvent, vx: Float, vy: Float): Boolean {
                if (kotlin.math.abs(vx)>kotlin.math.abs(vy)) render((page + if (vx<0) 1 else -1).coerceIn(pages.indices))
                return true
            }
        })
        grid.setOnTouchListener { _, event -> gestures.onTouchEvent(event) }
    }

    fun LinearLayout.lessonGroup(rows: List<Lesson>) {
        val first = rows.first()
        val hour = if (first.hour > 0) "  ·  ${first.hour}ª ora" else ""
        label(first.date.shortDate() + hour,13,muted,true,10)
        label(rows.map { it.subject }.distinct().joinToString(" / ").uppercase(Locale.ITALY),16,WHITE,true,4)
        val count = rows.map { it.teacher }.filter(String::isNotBlank).distinct().size
        if (count > 1) box(true).label("Compresenza · $count docenti",12,WHITE,true,7).apply {
            setTextColor(WHITE)
            glass(0xBC7B2028.toInt(),12f,true)
            setPadding(9.dp,4.dp,9.dp,4.dp)
        }
        val columns = if (resources.configuration.screenWidthDp >= 540) 2 else 1
        rows.chunked(columns).forEach { pair ->
            val row = box(true,gap=7)
            pair.forEach { lesson ->
                val teacher = row.box(weight=true,pad=10)
                teacher.glass(0xAD06060A.toInt(),10f)
                (teacher.layoutParams as LinearLayout.LayoutParams).marginEnd = 3.dp
                teacher.label(lesson.teacher.ifBlank { "Docente non indicato" },14,WHITE,true)
                teacher.label(lesson.description.ifBlank { "Argomento non indicato" },14,muted,gap=4)
            }
        }
    }
}
