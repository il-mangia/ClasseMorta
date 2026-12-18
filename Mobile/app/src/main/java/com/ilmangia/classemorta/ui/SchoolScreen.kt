package com.ilmangia.classemorta.ui

import android.graphics.*
import android.os.Bundle
import android.view.*
import android.widget.*
import androidx.lifecycle.lifecycleScope
import androidx.navigation.fragment.findNavController
import com.ilmangia.classemorta.R
import com.ilmangia.classemorta.data.*
import com.ilmangia.classemorta.ui.*
import kotlinx.coroutines.*
import java.util.Locale

import androidx.fragment.app.Fragment
import android.graphics.drawable.GradientDrawable

const val WHITE = -1
val muted = Color.rgb(193,193,196)
val accent = Color.rgb(229,53,43)
val panel = Color.rgb(31,31,32)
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

    override fun onCreateView(inflater: LayoutInflater, container: ViewGroup?, state: Bundle?): View {
        val surface = ScrollView(ctx)
        surface.background = shape(Color.rgb(16,16,17), 25).apply {
            cornerRadii = FloatArray(8) { if (it < 4) 25.dp.toFloat() else 0f }
        }
        surface.clipToOutline = true
        surface.addView(LinearLayout(ctx).apply {
            orientation = LinearLayout.VERTICAL
            setPadding(14.dp,12.dp,14.dp,24.dp)
        })
        return surface
    }

    val body get() = (requireView() as ScrollView).getChildAt(0) as LinearLayout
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
        child.setPadding(pad.dp,pad.dp,pad.dp,pad.dp)
        if (card) child.background = shape(panel, 13, true)
        addView(child, LinearLayout.LayoutParams(if (weight) 0 else -1, -2, if (weight) 1f else 0f).apply {
            topMargin = gap.dp
        })
        return child
    }

    fun LinearLayout.label(value: String, size: Int = 15, ink: Int = WHITE, bold: Boolean = false,
                           gap: Int = 0, center: Boolean = false): TextView {
        val t = TextView(ctx)
        t.text = value
        t.textSize = size.toFloat()
        t.setTextColor(ink)
        if (bold) t.typeface = Typeface.create("sans-serif-medium", Typeface.NORMAL)
        if (center) t.gravity = Gravity.CENTER
        addView(t, LinearLayout.LayoutParams(if (orientation == LinearLayout.VERTICAL) -1 else -2,-2).apply {
            topMargin = gap.dp
        })
        return t
    }

    fun LinearLayout.pill(value: String, selected: Boolean = false, action: () -> Unit): TextView {
        return label(value,14,WHITE,true,4,true).apply {
            background = shape(if (selected) accent else Color.rgb(62,62,65),24)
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
            override fun onDraw(canvas: Canvas) {
                val d = minOf(width,height).toFloat()
                val r = d * .43f
                val x = width/2f
                val y = height/2f
                p.style = Paint.Style.STROKE
                p.strokeWidth = d * .105f
                p.color = Color.DKGRAY
                canvas.drawCircle(x,y,r,p)
                p.color = if ((value ?: 0.0) >= 6) Color.rgb(82,186,74) else accent
                canvas.drawArc(x-r,y-r,x+r,y+r,-90f,36f*(value?.toFloat() ?: 0f),false,p)
                p.style = Paint.Style.FILL
                p.color = WHITE
                p.textAlign = Paint.Align.CENTER
                p.textSize = d * .205f
                canvas.drawText(value.display(),x,y-(p.descent()+p.ascent())/2,p)
            }
        }
        ring.contentDescription = "Media " + value.display()
        addView(ring, LinearLayout.LayoutParams(size.dp,size.dp).apply { gravity = Gravity.CENTER; topMargin = 5.dp })
    }

    fun LinearLayout.grade(grade: Grade, compact: Boolean = false) {
        val score = grade.score
        val color = when {
            score == null -> 0xFF415B80
            score >= 8 -> 0xFF247009
            score >= 6 -> 0xFF507910
            score >= 5 -> 0xFFA14D00
            else -> 0xFFB22422
        }
        val badge = box(true).label(grade.value.ifBlank { "—" },16,WHITE,true)
        badge.background = shape(color.toInt(),22)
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
        if (!compact && grade.description.isNotBlank() && grade.description != grade.type) label(grade.description,14,muted, gap=4)
    }
}
