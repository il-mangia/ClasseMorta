package com.ilmangia.classemorta.ui

import android.animation.ValueAnimator
import android.content.Context
import android.graphics.*
import android.util.AttributeSet
import android.view.MotionEvent
import android.view.View
import android.view.ViewConfiguration
import android.view.animation.AccelerateDecelerateInterpolator
import android.view.animation.DecelerateInterpolator
import com.google.android.material.bottomnavigation.BottomNavigationView
import com.ilmangia.classemorta.R
import kotlin.math.abs
import kotlin.math.sin

class LiquidNav(context: Context, attrs: AttributeSet) : BottomNavigationView(context, attrs) {
    private val dp = resources.displayMetrics.density
    private val area = Rect()
    private val paint = Paint(Paint.ANTI_ALIAS_FLAG)
    private var center = 0f
    private var stretch = 0f
    private var target = 0
    private var animation: ValueAnimator? = null
    private var halfWidth = 0f
    private var halfHeight = 0f
    private var color: Shader? = null
    private val slop = ViewConfiguration.get(context).scaledTouchSlop
    private val stops = mutableMapOf<Int, Float>()
    private var downX = 0f
    private var downY = 0f
    private var canDrag = false
    private var dragging = false
    private var settling = false
    private var leftStop = 0f
    private var rightStop = 0f

    init {
        // Rimosso effetto glass, usa drawable con angoli arrotondati
        setBackgroundResource(R.drawable.navbar_background)
        elevation = 9f * dp
        outlineProvider = object : android.view.ViewOutlineProvider() {
            override fun getOutline(view: View, outline: Outline) {
                outline.setRoundRect(0,0,width,height,16f * dp)
            }
        }
    }

    override fun onLayout(changed: Boolean, left: Int, top: Int, right: Int, bottom: Int) {
        super.onLayout(changed,left,top,right,bottom)
        if (changed || center == 0f) {
            color = LinearGradient(0f,-height*.4f,0f,height*.4f,
                intArrayOf(0xFFEB5045.toInt(),0xFFD52B30.toInt(),0xFF971024.toInt(),0xFFC42832.toInt()),
                null,Shader.TileMode.CLAMP)
            highlight(if (target == 0) selectedItemId else target, false)
        }
    }

    // Let the menu handle taps and accessibility clicks. Only take over a
    // horizontal gesture that started on the moving lens.
    override fun onInterceptTouchEvent(event: MotionEvent): Boolean {
        when (event.actionMasked) {
            MotionEvent.ACTION_DOWN -> {
                downX = event.x
                downY = event.y
                canDrag = abs(downX-center) <= halfWidth + stretch + slop
            }
            MotionEvent.ACTION_MOVE -> if (canDrag) {
                val dx = abs(event.x-downX)
                val dy = abs(event.y-downY)
                if (dy > slop && dy > dx) canDrag = false
                else if (dx > slop) {
                    stops.clear()
                    for (i in 0 until menu.size()) {
                        val item = menu.getItem(i)
                        if (!item.isVisible || !item.isEnabled) continue
                        val child = findViewById<View>(item.itemId) ?: continue
                        child.getDrawingRect(area)
                        offsetDescendantRectToMyCoords(child,area)
                        stops[item.itemId] = area.exactCenterX()
                    }
                    if (stops.size < 2) return false
                    leftStop = stops.values.min()
                    rightStop = stops.values.max()
                    dragging = true
                    animation?.cancel()
                    parent?.requestDisallowInterceptTouchEvent(true)
                    follow(event.x)
                    return true
                }
            }
            MotionEvent.ACTION_POINTER_DOWN, MotionEvent.ACTION_UP, MotionEvent.ACTION_CANCEL -> canDrag = false
        }
        return super.onInterceptTouchEvent(event)
    }

    private fun follow(x: Float) {
        center = x.coerceIn(leftStop,rightStop)
        val distance = stops.values.minOf { abs(it-center) }
        stretch = minOf(distance*.42f,12f*dp)
        invalidate()
    }

    override fun onTouchEvent(event: MotionEvent): Boolean {
        if (!dragging) return super.onTouchEvent(event)
        when (event.actionMasked) {
            MotionEvent.ACTION_MOVE -> follow(event.x)
            MotionEvent.ACTION_UP, MotionEvent.ACTION_CANCEL, MotionEvent.ACTION_POINTER_DOWN -> {
                dragging = false
                canDrag = false
                parent?.requestDisallowInterceptTouchEvent(false)
                val next = if (event.actionMasked == MotionEvent.ACTION_UP)
                    stops.minBy { abs(it.value-event.x) }.key else selectedItemId
                settling = true
                if (next != selectedItemId) selectedItemId = next
                if (animation?.isRunning != true) highlight(selectedItemId)
                settling = false
            }
        }
        return true
    }

    fun highlight(id: Int, animate: Boolean = true) {
        val item = findViewById<View>(id) ?: return
        target = id
        if (item.width == 0) return
        item.getDrawingRect(area)
        offsetDescendantRectToMyCoords(item,area)
        val end = area.exactCenterX()
        halfWidth = minOf(32f*dp, area.width()*.46f)
        halfHeight = minOf(height*.39f,halfWidth)
        animation?.cancel()
        if (!animate || center == 0f || (center == end && stretch == 0f) || !ValueAnimator.areAnimatorsEnabled()) {
            center = end
            stretch = 0f
            invalidate()
            return
        }
        val start = center
        val initialStretch = stretch
        val fromDrag = settling
        animation = ValueAnimator.ofFloat(0f,1f).apply {
            duration = if (fromDrag) 195 else 325
            interpolator = if (fromDrag) DecelerateInterpolator() else AccelerateDecelerateInterpolator()
            addUpdateListener {
                val t = it.animatedFraction
                center = start + (end-start)*t
                stretch = initialStretch*(1f-t) + sin(Math.PI*t).toFloat() * minOf(abs(end-start)*.17f,15f*dp)
                invalidate()
            }
            start()
        }
    }

    override fun dispatchDraw(canvas: Canvas) {
        if (center > 0f) {
            val save = canvas.save()
            canvas.translate(center,height*.5f)
            val x = halfWidth + stretch
            val y = halfHeight - stretch*.15f
            paint.style = Paint.Style.FILL
            paint.shader = color
            canvas.drawRoundRect(-x,-y,x,y,y,y,paint)
            paint.shader = null
            paint.style = Paint.Style.STROKE
            paint.strokeWidth = .85f*dp
            paint.color = 0x7FFF8077
            canvas.drawRoundRect(-x,-y,x,y,y,y,paint)
            canvas.restoreToCount(save)
        }
        super.dispatchDraw(canvas)
    }

    override fun onDetachedFromWindow() {
        dragging = false
        canDrag = false
        animation?.cancel()
        super.onDetachedFromWindow()
    }
}
