package com.ilmangia.classemorta.ui

import android.animation.ValueAnimator
import android.content.res.ColorStateList
import android.graphics.*
import android.graphics.drawable.Drawable
import android.graphics.drawable.RippleDrawable
import android.view.View
import android.view.animation.DecelerateInterpolator
import androidx.core.graphics.ColorUtils

// Keep the shaders tied to the view bounds. No screenshots or per-frame blur passes.
internal class Glass(
    private val dp: Float,
    private val tint: Int,
    private val radius: Float,
    private val polished: Boolean
) : Drawable() {
    private val fill = Paint(Paint.ANTI_ALIAS_FLAG)
    private val rim = Paint(Paint.ANTI_ALIAS_FLAG).apply { style = Paint.Style.STROKE }
    private val sheen = Paint(Paint.ANTI_ALIAS_FLAG)
    private val edge = Path()
    private val reflection = Path()
    private val inner = Paint(Paint.ANTI_ALIAS_FLAG).apply { style = Paint.Style.STROKE }
    private val inset = RectF()
    private var opacity = 255

    override fun onBoundsChange(bounds: Rect) {
        if (bounds.isEmpty) return
        val w = bounds.width().toFloat()
        val h = bounds.height().toFloat()
        val r = minOf(radius * dp, w / 2, h / 2)
        val rect = RectF(0f,0f,w,h)
        rim.strokeWidth = dp * if (polished) .95f else .7f
        rect.inset(rim.strokeWidth/2,rim.strokeWidth/2)
        edge.reset()
        edge.addRoundRect(rect, r, r,Path.Direction.CW)
        inset.set(rect)
        inset.inset(dp*1.65f,dp*1.65f)
        inner.strokeWidth = dp*.8f
        inner.shader = LinearGradient(0f,0f,w,h,
            intArrayOf(0x1C91909E,0x00191015,0x00000000,0x255E596C),null,Shader.TileMode.CLAMP)
        val light = ColorUtils.blendARGB(tint, 0xFF86808E.toInt(), if (polished) .19f else .095f)
        val dark = ColorUtils.blendARGB(tint, Color.BLACK, if (Color.red(tint) > 230) .04f else .42f)
        fill.shader = LinearGradient(0f,0f,0f,h,
            intArrayOf(light, tint, dark, tint, light),
            floatArrayOf(0f,.16f,.60f,.89f,1f), Shader.TileMode.CLAMP)
        rim.shader = LinearGradient(0f,0f,w,h,
            intArrayOf(0x72898492,0x272D2A36,0x3618131B,0x34393643,0x6B756877),
            null,Shader.TileMode.CLAMP)
        reflection.reset()
        reflection.moveTo(0f,0f)
        reflection.lineTo(w,0f)
        reflection.cubicTo(w*.65f,h*.52f,w*.32f,-h*.19f,0f,h*(if (polished) .58f else .32f))
        reflection.close()
        sheen.shader = LinearGradient(0f,0f,w*.65f,h*.36f,
            if (polished) 0x409895AB else 0x23837990,0x00837990,Shader.TileMode.CLAMP)
    }

    override fun draw(canvas: Canvas) {
        val checkpoint = canvas.save()
        canvas.translate(bounds.left.toFloat(),bounds.top.toFloat())
        canvas.drawPath(edge,fill)
        canvas.save()
        canvas.clipPath(edge)
        canvas.drawPath(reflection,sheen)
        canvas.restore()
        if (radius > 0) {
            val r = minOf((radius-1.65f)*dp, inset.height()/2)
            canvas.drawRoundRect(inset,r,r,inner)
            canvas.drawPath(edge,rim)
        }
        canvas.restoreToCount(checkpoint)
    }
    override fun setAlpha(alpha: Int) {
        opacity = alpha
        fill.alpha = alpha
        rim.alpha = alpha
        inner.alpha = alpha
        sheen.alpha = alpha
        invalidateSelf()
    }
    override fun getAlpha() = opacity
    override fun setColorFilter(filter: ColorFilter?) {
        fill.colorFilter = filter
        invalidateSelf()
    }
    @Deprecated("Drawable opacity")
    override fun getOpacity() = PixelFormat.TRANSLUCENT
}

fun View.glass(tint: Int = 0xBD09090C.toInt(), radius: Float = 19f,
               polished: Boolean = false) {
    val surface = context.lightMode && tint in setOf(0xBD09090C.toInt(),0xDF101014.toInt(),
        0xF017161C.toInt(),0xAD06060A.toInt(),0xE2121016.toInt())
    val color = if (surface) Color.WHITE else tint
    val lens = if (context.liquidMode) Glass(resources.displayMetrics.density,color,radius,polished)
    else android.graphics.drawable.GradientDrawable().apply {
        cornerRadius = radius * resources.displayMetrics.density
        setColor(ColorUtils.setAlphaComponent(color,255))
    }
    background = RippleDrawable(ColorStateList.valueOf(0x30888696),lens,null)
}

fun View.reveal(delayMs: Long = 0) {
    if (!ValueAnimator.areAnimatorsEnabled()) return
    animate().cancel()
    alpha = 0f
    translationY = 8f * resources.displayMetrics.density
    animate().alpha(1f).translationY(0f).setStartDelay(delayMs).setDuration(240)
        .setInterpolator(DecelerateInterpolator()).start()
}

class Aurora : Drawable() {
    private val paint = Paint()
    private var lights = emptyList<Shader>()
    override fun onBoundsChange(bounds: Rect) {
        val w = bounds.width().toFloat()
        val h = bounds.height().toFloat()
        if (w == 0f || h == 0f) return
        fun light(x: Float,y: Float,r: Float,color: Int) =
            RadialGradient(x*w,y*h,r*w,color,Color.TRANSPARENT,Shader.TileMode.CLAMP)
        lights = listOf(light(.08f,.1f,.77f,0x613B3546),
            light(-.12f,.65f,.73f,0x72960E23),light(1f,.97f,.82f,0x62293249))
    }
    override fun draw(canvas: Canvas) {
        paint.shader = null
        paint.color = 0xFF030305.toInt()
        canvas.drawRect(bounds,paint)
        for (light in lights) {
            paint.shader = light
            canvas.drawRect(bounds,paint)
        }
    }
    override fun setAlpha(alpha: Int) {}
    override fun setColorFilter(filter: ColorFilter?) {}
    @Deprecated("Drawable opacity")
    override fun getOpacity() = PixelFormat.OPAQUE
}
