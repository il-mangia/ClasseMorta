package com.ilmangia.classemorta.ui.bacheca

import android.content.Context
import android.graphics.Bitmap
import android.graphics.Canvas
import android.graphics.Paint
import android.graphics.RectF
import android.view.MotionEvent
import android.view.ScaleGestureDetector
import android.view.View
import kotlin.math.abs

internal fun fitScale(width: Int, height: Int, pageWidth: Int, pageHeight: Int) =
    minOf(width.toFloat() / pageWidth, height.toFloat() / pageHeight)

internal class PageView(context: Context) : View(context) {
    var turnPage: (Int) -> Unit = {}
    private val paint = Paint(Paint.FILTER_BITMAP_FLAG)
    private val bounds = RectF()
    private var page: Bitmap? = null
    private var zoom = 1f
    private var offsetX = 0f
    private var offsetY = 0f
    private var lastX = 0f
    private var lastY = 0f
    private var canTurn = false

    fun show(bitmap: Bitmap) {
        page = bitmap
        bounds.set(-bitmap.width / 2f, -bitmap.height / 2f, bitmap.width / 2f, bitmap.height / 2f)
        reset()
    }

    private fun reset() {
        zoom = 1f
        offsetX = 0f
        offsetY = 0f
        invalidate()
    }

    override fun onSizeChanged(w: Int, h: Int, oldw: Int, oldh: Int) = reset()

    override fun onDraw(canvas: Canvas) {
        val bitmap = page ?: return
        val scale = fitScale(width, height, bitmap.width, bitmap.height) * zoom
        canvas.translate(width / 2f + offsetX, height / 2f + offsetY)
        canvas.scale(scale, scale)
        canvas.drawBitmap(bitmap, null, bounds, paint)
    }

    private fun move(x: Float, y: Float) {
        val bitmap = page ?: return
        val scale = fitScale(width, height, bitmap.width, bitmap.height) * zoom
        val maxX = maxOf(0f, (bitmap.width * scale - width) / 2)
        val maxY = maxOf(0f, (bitmap.height * scale - height) / 2)
        offsetX = x.coerceIn(-maxX, maxX)
        offsetY = y.coerceIn(-maxY, maxY)
        invalidate()
    }

    private val pinch = ScaleGestureDetector(context, object : ScaleGestureDetector.SimpleOnScaleGestureListener() {
        override fun onScale(detector: ScaleGestureDetector): Boolean {
            val old = zoom
            zoom = (old * detector.scaleFactor).coerceIn(1f, 6f)
            val delta = 1f - zoom / old
            move(offsetX + (detector.focusX - width / 2f - offsetX) * delta,
                offsetY + (detector.focusY - height / 2f - offsetY) * delta)
            return true
        }
    }).apply { isQuickScaleEnabled = false }

    override fun onTouchEvent(event: MotionEvent): Boolean {
        pinch.onTouchEvent(event)
        when (event.actionMasked) {
            MotionEvent.ACTION_DOWN -> {
                lastX = event.x
                lastY = event.y
                canTurn = zoom == 1f
            }
            MotionEvent.ACTION_POINTER_DOWN -> canTurn = false
            MotionEvent.ACTION_POINTER_UP -> {
                val remaining = if (event.actionIndex == 0) 1 else 0
                lastX = event.getX(remaining)
                lastY = event.getY(remaining)
                if (zoom < 1.04f) reset()
            }
            MotionEvent.ACTION_MOVE -> if (event.pointerCount == 1 && zoom > 1f) {
                move(offsetX + event.x - lastX, offsetY + event.y - lastY)
                lastX = event.x
                lastY = event.y
            }
            MotionEvent.ACTION_UP -> if (canTurn) {
                val dx = event.x - lastX
                val dy = event.y - lastY
                val swipe = if (abs(dx) > abs(dy)) dx else dy
                if (abs(swipe) > 48 * resources.displayMetrics.density) {
                    turnPage(if (swipe < 0) 1 else -1)
                } else performClick()
            }
        }
        return true
    }

    override fun performClick(): Boolean {
        super.performClick()
        return true
    }
}
