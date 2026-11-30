package id.unmul.ft.yudisium.scanner.ui

import android.graphics.Bitmap
import android.graphics.Paint
import android.util.Base64
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.gestures.detectDragGestures
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.Stable
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.snapshots.SnapshotStateList
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.StrokeJoin
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.layout.onSizeChanged
import androidx.compose.ui.unit.IntSize
import androidx.compose.ui.unit.dp
import id.unmul.ft.yudisium.scanner.ui.theme.Ink
import id.unmul.ft.yudisium.scanner.ui.theme.Label
import id.unmul.ft.yudisium.scanner.ui.theme.SurfaceContainer
import java.io.ByteArrayOutputStream
import kotlin.math.min

@Stable
class SignatureState {
    val strokes: SnapshotStateList<SnapshotStateList<Offset>> = mutableStateListOf()
    internal val size = mutableStateOf(IntSize.Zero)

    /** Cukup panjang untuk dianggap TTD, bukan sentuhan tak sengaja. */
    val isSigned: Boolean
        get() = strokes.sumOf { it.size } >= 12

    fun clear() = strokes.clear()

    /** PNG putih kecil (maks 600 px) sebagai data URL, siap disimpan offline lalu dikirim. */
    fun toDataUrl(): String? {
        val (w, h) = size.value
        if (!isSigned || w == 0 || h == 0) return null
        val scale = min(1f, 600f / w)
        val bw = (w * scale).toInt().coerceAtLeast(1)
        val bh = (h * scale).toInt().coerceAtLeast(1)
        val bitmap = Bitmap.createBitmap(bw, bh, Bitmap.Config.ARGB_8888)
        val canvas = android.graphics.Canvas(bitmap)
        canvas.drawColor(android.graphics.Color.WHITE)
        val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            color = android.graphics.Color.rgb(17, 24, 39)
            style = Paint.Style.STROKE
            strokeWidth = 4.5f
            strokeCap = Paint.Cap.ROUND
            strokeJoin = Paint.Join.ROUND
        }
        strokes.forEach { stroke ->
            val path = android.graphics.Path()
            stroke.forEachIndexed { i, p ->
                if (i == 0) path.moveTo(p.x * scale, p.y * scale) else path.lineTo(p.x * scale, p.y * scale)
            }
            if (stroke.size == 1) path.lineTo(stroke[0].x * scale + 0.1f, stroke[0].y * scale)
            canvas.drawPath(path, paint)
        }
        val out = ByteArrayOutputStream()
        bitmap.compress(Bitmap.CompressFormat.PNG, 100, out)
        bitmap.recycle()
        return "data:image/png;base64," + Base64.encodeToString(out.toByteArray(), Base64.NO_WRAP)
    }
}

@Composable
fun rememberSignatureState(): SignatureState = remember { SignatureState() }

@Composable
fun SignaturePad(state: SignatureState, modifier: Modifier = Modifier) {
    val shape = RoundedCornerShape(14.dp)
    Box(
        modifier
            .clip(shape)
            .background(Color.White)
            .border(1.5.dp, SurfaceContainer, shape)
            .onSizeChanged { state.size.value = it },
    ) {
        if (state.strokes.isEmpty()) {
            Text(
                "Tanda tangan di sini",
                style = MaterialTheme.typography.bodyMedium,
                color = Label,
                modifier = Modifier.align(Alignment.Center),
            )
        }
        Canvas(
            Modifier
                .fillMaxSize()
                .pointerInput(state) {
                    detectDragGestures(
                        onDragStart = { start -> state.strokes.add(mutableStateListOf(start)) },
                        onDrag = { change, _ ->
                            change.consume()
                            state.strokes.lastOrNull()?.add(change.position)
                        },
                    )
                },
        ) {
            val stroke = Stroke(width = 3.dp.toPx(), cap = StrokeCap.Round, join = StrokeJoin.Round)
            state.strokes.forEach { points ->
                if (points.isEmpty()) return@forEach
                val path = Path().apply {
                    moveTo(points[0].x, points[0].y)
                    for (i in 1 until points.size) lineTo(points[i].x, points[i].y)
                }
                drawPath(path, Ink, style = stroke)
            }
        }
    }
}
