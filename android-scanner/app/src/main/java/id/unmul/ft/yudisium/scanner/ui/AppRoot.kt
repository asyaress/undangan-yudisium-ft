package id.unmul.ft.yudisium.scanner.ui

import android.Manifest
import android.media.AudioManager
import android.media.ToneGenerator
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Draw
import androidx.compose.material.icons.filled.Info
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.TextButton
import androidx.compose.runtime.DisposableEffect
import id.unmul.ft.yudisium.scanner.data.local.ParticipantEntity
import id.unmul.ft.yudisium.scanner.data.local.PendingScanEntity
import id.unmul.ft.yudisium.scanner.ui.theme.LabelVariant
import android.content.pm.PackageManager
import android.os.Build
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.spring
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.defaultMinSize
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.filled.Badge
import androidx.compose.material.icons.filled.CalendarToday
import androidx.compose.material.icons.filled.CloudDone
import androidx.compose.material.icons.filled.Groups
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.OfflineBolt
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Sync
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.core.content.ContextCompat
import id.unmul.ft.yudisium.scanner.R
import id.unmul.ft.yudisium.scanner.data.EventCacheStats
import id.unmul.ft.yudisium.scanner.data.LocalScanResult
import id.unmul.ft.yudisium.scanner.data.local.EventEntity
import id.unmul.ft.yudisium.scanner.scan.CameraPreview
import id.unmul.ft.yudisium.scanner.ui.theme.Accent
import id.unmul.ft.yudisium.scanner.ui.theme.Bad
import id.unmul.ft.yudisium.scanner.ui.theme.Canvas
import id.unmul.ft.yudisium.scanner.ui.theme.EventOrange
import id.unmul.ft.yudisium.scanner.ui.theme.Glass
import id.unmul.ft.yudisium.scanner.ui.theme.Good
import id.unmul.ft.yudisium.scanner.ui.theme.Ink
import id.unmul.ft.yudisium.scanner.ui.theme.InverseOnSurface
import id.unmul.ft.yudisium.scanner.ui.theme.InverseSurface
import id.unmul.ft.yudisium.scanner.ui.theme.Label
import id.unmul.ft.yudisium.scanner.ui.theme.OnPrimary
import id.unmul.ft.yudisium.scanner.ui.theme.Panel
import id.unmul.ft.yudisium.scanner.ui.theme.PrimaryButton
import id.unmul.ft.yudisium.scanner.ui.theme.PrimaryContainer
import id.unmul.ft.yudisium.scanner.ui.theme.Pressable
import id.unmul.ft.yudisium.scanner.ui.theme.SurfaceContainer
import id.unmul.ft.yudisium.scanner.ui.theme.SurfaceContainerLow
import id.unmul.ft.yudisium.scanner.ui.theme.TextAction
import id.unmul.ft.yudisium.scanner.ui.theme.Warn
import id.unmul.ft.yudisium.scanner.ui.theme.rememberAppLayout
import id.unmul.ft.yudisium.scanner.ui.theme.rememberReduceMotion
import androidx.compose.foundation.Image

@Composable
fun AppRoot(
    state: ScanUiState,
    onRefreshEvents: () -> Unit,
    onOpenEvent: (Int) -> Unit,
    onScan: (String) -> Unit,
    onSync: () -> Unit,
    onLeaveEvent: () -> Unit,
    onClearLocalData: () -> Unit,
    onDismissResult: () -> Unit,
    onDismissNotice: () -> Unit,
    onSearch: (String) -> Unit,
    onConfirmGate: (String) -> Unit,
    onCancelGate: () -> Unit,
) {
    var askLeave by remember { mutableStateOf(false) }
    var askClear by remember { mutableStateOf(false) }
    // Keluar event dengan antrian aman (tersimpan), tapi ingatkan panitia untuk kirim dulu.
    val requestLeave = { if (state.pendingCount > 0) askLeave = true else onLeaveEvent() }

    BackHandler(enabled = state.gate != null) { onCancelGate() }
    BackHandler(enabled = state.gate == null && state.result != null) { onDismissResult() }
    BackHandler(enabled = state.gate == null && state.result == null && state.session.periodId != 0) { requestLeave() }

    when (state.session.periodId) {
        0 -> EventsScreen(state, onRefreshEvents, onOpenEvent, { askClear = true }, onDismissNotice)
        else -> ScanScreen(state, onScan, onSync, requestLeave, onDismissResult, onSearch, onConfirmGate, onCancelGate)
    }

    if (askLeave) {
        AlertDialog(
            onDismissRequest = { askLeave = false },
            title = { Text("${state.pendingCount} scan belum terkirim") },
            text = { Text("Data tetap tersimpan di HP dan akan terkirim saat event dibuka lagi. Sebaiknya kirim dulu selagi ada sinyal.") },
            confirmButton = {
                TextButton(onClick = { askLeave = false; onSync() }) { Text("Kirim dulu") }
            },
            dismissButton = {
                TextButton(onClick = { askLeave = false; onLeaveEvent() }) { Text("Tetap keluar", color = Label) }
            },
        )
    }
    if (askClear) {
        val pending = state.pendingAll
        AlertDialog(
            onDismissRequest = { askClear = false },
            title = { Text("Hapus data lokal?") },
            text = {
                Text(
                    if (pending > 0) {
                        "PERHATIAN: $pending scan BELUM terkirim ke server dan akan hilang permanen. Buka event dan kirim dulu."
                    } else {
                        "Data mahasiswa di HP dihapus. Perlu internet untuk unduh ulang sebelum scan."
                    },
                )
            },
            confirmButton = {
                TextButton(onClick = { askClear = false; onClearLocalData() }) {
                    Text(if (pending > 0) "Hapus tetap" else "Hapus", color = Bad)
                }
            },
            dismissButton = {
                TextButton(onClick = { askClear = false }) { Text("Batal") }
            },
        )
    }
}

@Composable
private fun EventsScreen(
    state: ScanUiState,
    onRefreshEvents: () -> Unit,
    onOpenEvent: (Int) -> Unit,
    onClearLocalData: () -> Unit,
    onDismissNotice: () -> Unit,
) {
    val layout = rememberAppLayout()
    val active = state.events.filter { it.isActive }
    val archives = state.events.filterNot { it.isActive }
    val operator = state.session.name.ifBlank { "Panitia registrasi" }
    val anyOffline = state.eventStats.values.any { it.rosterDownloaded }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(Canvas)
            .statusBarsPadding()
            .navigationBarsPadding(),
    ) {
        LazyColumn(
            modifier = Modifier
                .weight(1f)
                .widthIn(max = layout.contentMax)
                .align(Alignment.CenterHorizontally)
                .padding(horizontal = layout.pagePad),
            verticalArrangement = Arrangement.spacedBy(14.dp),
        ) {
            item {
                Spacer(Modifier.height(8.dp))
                OperatorPanel(operator, onRefreshEvents, onClearLocalData, state.loading)
            }
            item {
                EventsHeroBanner()
            }
            if (state.notice != null) {
                item {
                    ErrorBanner(state.notice, onDismiss = onDismissNotice)
                }
            }
            items(active, key = { it.id }) { event ->
                ActiveEventCard(
                    event = event,
                    stats = state.eventStats[event.id],
                    loading = state.loading,
                    onOpen = { onOpenEvent(event.id) },
                )
            }
            if (anyOffline) {
                item { OfflineRosterBanner(state.eventStats, state.events) }
            }
            if (archives.isNotEmpty()) {
                item {
                    Row(
                        Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text("Arsip acara", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                        Text("Hanya baca", style = MaterialTheme.typography.labelSmall, color = Label)
                    }
                }
                items(archives, key = { it.id }) { event ->
                    ArchiveEventCard(
                        event = event,
                        stats = state.eventStats[event.id],
                        enabled = !state.loading,
                        onOpen = { onOpenEvent(event.id) },
                    )
                }
            }
            item {
                Pressable(onClick = onRefreshEvents, enabled = !state.loading, modifier = Modifier.fillMaxWidth()) { mod ->
                    Row(
                        mod
                            .fillMaxWidth()
                            .height(48.dp)
                            .clip(RoundedCornerShape(12.dp))
                            .background(Panel),
                        horizontalArrangement = Arrangement.Center,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Icon(Icons.Default.Sync, contentDescription = null, tint = Ink, modifier = Modifier.size(20.dp))
                        Spacer(Modifier.size(8.dp))
                        Text("Perbarui daftar event", style = MaterialTheme.typography.titleMedium)
                    }
                }
                Spacer(Modifier.height(24.dp))
            }
        }
    }
}

@Composable
private fun OperatorPanel(operator: String, onRefresh: () -> Unit, onClearLocalData: () -> Unit, loading: Boolean) {
    Column(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(14.dp))
            .background(Panel)
            .padding(14.dp),
    ) {
        Text(
            "Universitas Mulawarman · Fakultas Teknik",
            style = MaterialTheme.typography.labelSmall,
            color = Label,
        )
        Text(
            operator,
            style = MaterialTheme.typography.titleMedium,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
            modifier = Modifier.padding(top = 4.dp),
        )
        Row(Modifier.padding(top = 10.dp), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Pressable(onClick = onRefresh, enabled = !loading) { mod ->
                Row(
                    mod
                        .clip(RoundedCornerShape(8.dp))
                        .background(SurfaceContainerLow)
                        .padding(horizontal = 10.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(Icons.Default.Sync, contentDescription = null, tint = Ink, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.size(4.dp))
                    Text("Perbarui", style = MaterialTheme.typography.labelLarge, color = Ink)
                }
            }
            Pressable(onClick = onClearLocalData, enabled = !loading) { mod ->
                Row(
                    mod
                        .clip(RoundedCornerShape(8.dp))
                        .background(id.unmul.ft.yudisium.scanner.ui.theme.ErrorContainer)
                        .padding(horizontal = 10.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(Icons.Default.OfflineBolt, contentDescription = null, tint = Bad, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.size(4.dp))
                    Text("Hapus data lokal", style = MaterialTheme.typography.labelLarge, color = Bad)
                }
            }
        }
    }
}

@Composable
private fun EventsHeroBanner() {
    Box(
        Modifier
            .fillMaxWidth()
            .height(112.dp)
            .clip(RoundedCornerShape(14.dp)),
    ) {
        Image(
            painter = painterResource(R.drawable.backdrop_yudisium),
            contentDescription = null,
            modifier = Modifier.fillMaxSize(),
            contentScale = ContentScale.Crop,
        )
        Box(
            Modifier
                .fillMaxSize()
                .background(InverseSurface.copy(alpha = 0.45f))
                .padding(14.dp),
            contentAlignment = Alignment.BottomStart,
        ) {
            Column {
                Text("Pilih acara", style = MaterialTheme.typography.labelSmall, color = EventOrange)
                Text("Yudisium", style = MaterialTheme.typography.headlineSmall, color = Panel)
            }
        }
    }
}

@Composable
private fun ActiveEventCard(
    event: EventEntity,
    stats: EventCacheStats?,
    loading: Boolean,
    onOpen: () -> Unit,
) {
    val total = stats?.localTotal?.takeIf { it > 0 } ?: event.participantCount
    val checked = stats?.checkedIn ?: 0
    val progress = if (total > 0) checked.toFloat() / total else 0f

    Column(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(14.dp))
            .background(Panel),
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(horizontalArrangement = Arrangement.SpaceBetween, modifier = Modifier.fillMaxWidth()) {
                Text(
                    "Aktif",
                    Modifier
                        .clip(RoundedCornerShape(999.dp))
                        .background(EventOrange.copy(alpha = 0.12f))
                        .padding(horizontal = 10.dp, vertical = 4.dp),
                    style = MaterialTheme.typography.labelLarge,
                    color = EventOrange,
                    fontWeight = FontWeight.SemiBold,
                )
                if (stats?.rosterDownloaded == true) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.CloudDone, contentDescription = null, tint = Label, modifier = Modifier.size(14.dp))
                        Spacer(Modifier.size(4.dp))
                        Text("Roster siap", style = MaterialTheme.typography.labelSmall, color = Label)
                    }
                }
            }
            Text(
                event.name,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                modifier = Modifier.padding(top = 10.dp),
            )
            EventMetaBlock(event)
            if (total > 0) {
                Row(
                    Modifier
                        .fillMaxWidth()
                        .padding(top = 10.dp)
                        .clip(RoundedCornerShape(10.dp))
                        .background(SurfaceContainerLow)
                        .padding(10.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("Check-in terverifikasi", style = MaterialTheme.typography.labelSmall, color = Label)
                    Text(
                        "$checked/$total",
                        style = MaterialTheme.typography.titleMedium,
                        color = Ink,
                        fontWeight = FontWeight.Bold,
                    )
                }
                LinearProgressIndicator(
                    progress = { progress },
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 8.dp)
                        .height(3.dp)
                        .clip(RoundedCornerShape(999.dp)),
                    color = EventOrange,
                    trackColor = SurfaceContainer,
                )
            }
            Pressable(onClick = onOpen, enabled = !loading, modifier = Modifier.fillMaxWidth().padding(top = 14.dp)) { mod ->
                Row(
                    mod
                        .fillMaxWidth()
                        .height(48.dp)
                        .clip(RoundedCornerShape(12.dp))
                        .background(PrimaryContainer),
                    horizontalArrangement = Arrangement.Center,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("Unduh data & mulai scan", color = OnPrimary, style = MaterialTheme.typography.titleMedium)
                    Spacer(Modifier.size(6.dp))
                    Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = null, tint = OnPrimary, modifier = Modifier.size(20.dp))
                }
            }
        }
    }
}

@Composable
private fun ArchiveEventCard(
    event: EventEntity,
    stats: EventCacheStats?,
    enabled: Boolean,
    onOpen: () -> Unit,
) {
    val total = stats?.localTotal?.takeIf { it > 0 } ?: event.participantCount
    val checked = stats?.checkedIn ?: 0
    Pressable(onClick = onOpen, enabled = enabled, modifier = Modifier.fillMaxWidth()) { mod ->
        Column(
            mod
                .fillMaxWidth()
                .clip(RoundedCornerShape(14.dp))
                .background(Panel)
                .padding(14.dp),
        ) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    "Arsip",
                    Modifier
                        .clip(RoundedCornerShape(999.dp))
                        .background(SurfaceContainer)
                        .padding(horizontal = 10.dp, vertical = 4.dp),
                    style = MaterialTheme.typography.labelLarge,
                    color = Label,
                )
                if (total > 0) {
                    Text("$checked/$total hadir", style = MaterialTheme.typography.labelSmall, color = Label)
                }
            }
            Text(event.name, style = MaterialTheme.typography.titleMedium, modifier = Modifier.padding(top = 8.dp), maxLines = 2, overflow = TextOverflow.Ellipsis)
            EventMetaBlock(event, compact = true)
        }
    }
}

@Composable
private fun EventMetaBlock(event: EventEntity, compact: Boolean = false) {
    Column(Modifier.padding(top = if (compact) 6.dp else 10.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
        event.eventDate?.let { MetaLine(Icons.Default.CalendarToday, it) }
        event.location?.let { MetaLine(Icons.Default.LocationOn, it) }
        MetaLine(Icons.Default.Groups, "${event.participantCount} mahasiswa")
    }
}

@Composable
private fun MetaLine(icon: androidx.compose.ui.graphics.vector.ImageVector, text: String) {
    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Icon(icon, contentDescription = null, tint = Label, modifier = Modifier.size(17.dp))
        Text(text, style = MaterialTheme.typography.bodyMedium, maxLines = 2, overflow = TextOverflow.Ellipsis)
    }
}

@Composable
private fun OfflineRosterBanner(stats: Map<Int, EventCacheStats>, events: List<EventEntity>) {
    val downloaded = events.filter { stats[it.id]?.rosterDownloaded == true }
    val totalStudents = downloaded.sumOf { stats[it.id]?.localTotal ?: 0 }
    Row(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(14.dp))
            .background(SurfaceContainerLow)
            .padding(12.dp),
        horizontalArrangement = Arrangement.spacedBy(10.dp),
    ) {
        Icon(Icons.Default.OfflineBolt, contentDescription = null, tint = EventOrange, modifier = Modifier.size(22.dp))
        Column {
            Text("Mode offline", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold, color = Ink)
            Text(
                "Data $totalStudents mahasiswa tersimpan di HP. Scan tetap jalan saat sinyal terputus.",
                style = MaterialTheme.typography.bodyMedium,
                color = Label,
                modifier = Modifier.padding(top = 4.dp),
            )
        }
    }
}

@Composable
private fun ScanScreen(
    state: ScanUiState,
    onScan: (String) -> Unit,
    onSync: () -> Unit,
    onLeaveEvent: () -> Unit,
    onDismissResult: () -> Unit,
    onSearch: (String) -> Unit,
    onConfirmGate: (String) -> Unit,
    onCancelGate: () -> Unit,
) {
    val context = LocalContext.current
    var hasCamera by remember {
        mutableStateOf(ContextCompat.checkSelfPermission(context, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED)
    }
    val permission = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { hasCamera = it }
    LaunchedEffect(Unit) {
        if (!hasCamera) permission.launch(Manifest.permission.CAMERA)
    }
    var query by remember { mutableStateOf("") }
    val setQuery: (String) -> Unit = { query = it; onSearch(it) }
    val submit: (String) -> Unit = { code ->
        onScan(code)
        query = ""
        onSearch("")
    }
    val reduceMotion = rememberReduceMotion()
    val layout = rememberAppLayout()
    val feedback = rememberScanFeedback()
    LaunchedEffect(state.result?.clientScanId) {
        state.result?.let { feedback.play(it.status) }
    }
    val keyboard = LocalSoftwareKeyboardController.current
    LaunchedEffect(state.gate?.participant?.id) {
        if (state.gate != null) {
            // Butuh ruang untuk TTD: tutup keyboard.
            keyboard?.hide()
            feedback.play("needs_sign")
        }
    }

    Box(Modifier.fillMaxSize().background(Color.Black)) {
        if (hasCamera) {
            // Kamera tetap hidup saat TTD (scan diabaikan di ViewModel) supaya lanjut scan tanpa jeda bind ulang.
            CameraPreview(enabled = true, modifier = Modifier.fillMaxSize(), onBarcode = onScan)
        } else {
            CameraDenied(onRequest = { permission.launch(Manifest.permission.CAMERA) })
        }
        if (layout.landscape) {
            Row(Modifier.fillMaxSize().statusBarsPadding().navigationBarsPadding().imePadding()) {
                Box(Modifier.weight(1f).fillMaxHeight()) {
                    ScanFocusRegion(Modifier.fillMaxSize()) { side -> ScanViewfinder(side) }
                    Column(Modifier.padding(10.dp)) {
                        ScanCameraChrome(state, layout, onSync)
                    }
                }
                ScanSidePanel(state, query, setQuery, submit, onLeaveEvent, onSync)
            }
        } else {
            Column(
                Modifier
                    .fillMaxSize()
                    .statusBarsPadding()
                    .navigationBarsPadding()
                    .imePadding(),
            ) {
                Box(Modifier.padding(horizontal = 10.dp, vertical = 8.dp)) {
                    ScanCameraChrome(state, layout, onSync)
                }
                Box(Modifier.weight(1f).fillMaxWidth()) {
                    ScanFocusRegion(Modifier.fillMaxSize()) { side -> ScanViewfinder(side) }
                }
                ScanBottomDock(state, query, setQuery, submit, onLeaveEvent, onSync)
            }
        }

        AnimatedVisibility(
            visible = state.result != null && state.gate == null,
            enter = if (reduceMotion) fadeIn() else fadeIn(spring(dampingRatio = 1f)) + slideInVertically(spring(stiffness = 600f)) { it / 3 },
            exit = fadeOut(spring(dampingRatio = 1f, stiffness = 900f)),
            modifier = Modifier.fillMaxSize(),
        ) {
            state.result?.let { result ->
                // imePadding: hasil tetap terlihat di atas keyboard saat panitia mengetik NIM.
                Box(Modifier.fillMaxSize().imePadding()) {
                    Box(
                        Modifier
                            .fillMaxSize()
                            .background(Color.Black.copy(alpha = 0.22f))
                            .clickable(indication = null, interactionSource = remember { MutableInteractionSource() }) { onDismissResult() },
                    )
                    ResultSheet(
                        result = result,
                        onDismiss = onDismissResult,
                        modifier = Modifier
                            .align(Alignment.BottomCenter)
                            .fillMaxWidth()
                            .widthIn(max = 460.dp),
                    )
                }
            }
        }

        state.gate?.let { gate ->
            Box(
                Modifier
                    .fillMaxSize()
                    .background(Color.Black.copy(alpha = 0.45f))
                    .clickable(indication = null, interactionSource = remember { MutableInteractionSource() }) {},
            ) {
                OnsiteConfirmSheet(
                    gate = gate,
                    onConfirm = onConfirmGate,
                    onCancel = onCancelGate,
                    modifier = Modifier
                        .align(Alignment.BottomCenter)
                        .fillMaxWidth()
                        .widthIn(max = 520.dp),
                )
            }
        }

        if (state.loading) {
            LinearProgressIndicator(
                modifier = Modifier.align(Alignment.TopCenter).fillMaxWidth().statusBarsPadding().height(2.dp),
                color = EventOrange,
                trackColor = Color.Transparent,
            )
        }
    }
}

@Composable
private fun CameraDenied(onRequest: () -> Unit) {
    Box(Modifier.fillMaxSize().padding(32.dp), contentAlignment = Alignment.Center) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text("Izin kamera belum diberikan", color = InverseOnSurface, style = MaterialTheme.typography.titleMedium)
            Text("Cari pakai NIM / nama tetap bisa.", color = Label, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.padding(top = 4.dp))
            TextAction("Izinkan kamera", onRequest, color = EventOrange, modifier = Modifier.padding(top = 8.dp))
        }
    }
}

@Composable
private fun ScanCameraChrome(
    state: ScanUiState,
    layout: id.unmul.ft.yudisium.scanner.ui.theme.AppLayout,
    onSync: () -> Unit,
) {
    val progress = if (state.total > 0) state.checkedIn.toFloat() / state.total else 0f
    Column {
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(
                Modifier
                    .weight(1f)
                    .clip(RoundedCornerShape(14.dp))
                    .background(Glass)
                    .padding(horizontal = 12.dp, vertical = 8.dp),
            ) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Image(
                        painter = painterResource(R.drawable.logo_unmul),
                        contentDescription = null,
                        modifier = Modifier.size(if (layout.landscape) 22.dp else 26.dp),
                        contentScale = ContentScale.Fit,
                    )
                    Spacer(Modifier.size(10.dp))
                    Column(Modifier.weight(1f)) {
                        Text(
                            state.eventName.ifBlank { "Scan" },
                            color = Ink,
                            style = MaterialTheme.typography.titleMedium,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text("${state.checkedIn}", color = Ink, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.Bold)
                            Text("/${state.total} hadir", color = Label, style = MaterialTheme.typography.bodyMedium)
                        }
                    }
                }
                if (state.total > 0) {
                    LinearProgressIndicator(
                        progress = { progress },
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(top = 6.dp)
                            .height(3.dp)
                            .clip(RoundedCornerShape(999.dp)),
                        color = Good,
                        trackColor = SurfaceContainer,
                    )
                }
            }
            ConnectionChip(state, onSync)
        }
        state.notice?.let {
            Text(
                it,
                color = InverseOnSurface,
                style = MaterialTheme.typography.labelLarge,
                modifier = Modifier
                    .padding(top = 6.dp)
                    .clip(RoundedCornerShape(10.dp))
                    .background(Color.Black.copy(alpha = 0.5f))
                    .padding(horizontal = 10.dp, vertical = 6.dp),
            )
        }
    }
}

/** Satu chip yang menjawab "sinyal ada? data sudah terkirim?". Tap = kirim sekarang. */
@Composable
private fun ConnectionChip(state: ScanUiState, onSync: () -> Unit) {
    val (dot, title, sub) = when {
        state.pendingCount > 0 && !state.online -> Triple(Warn, "Offline", "${state.pendingCount} antre")
        state.pendingCount > 0 -> Triple(Warn, "Mengirim", "${state.pendingCount} antre")
        !state.online -> Triple(Label, "Offline", "scan OK")
        else -> Triple(Good, "Online", if (state.lastSyncAt > 0) "terkirim" else "siap")
    }
    Pressable(onClick = onSync) { mod ->
        Column(
            mod
                .clip(RoundedCornerShape(14.dp))
                .background(Glass)
                .padding(horizontal = 12.dp, vertical = 8.dp),
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(Modifier.size(8.dp).clip(RoundedCornerShape(99.dp)).background(dot))
                Spacer(Modifier.size(6.dp))
                Text(title, style = MaterialTheme.typography.labelLarge, color = Ink, fontWeight = FontWeight.SemiBold)
            }
            Text(sub, style = MaterialTheme.typography.labelSmall, color = if (state.pendingCount > 0) Warn else Label)
        }
    }
}

@Composable
private fun ScanBottomDock(
    state: ScanUiState,
    query: String,
    onQueryChange: (String) -> Unit,
    onSubmit: (String) -> Unit,
    onLeaveEvent: () -> Unit,
    onSync: () -> Unit,
) {
    var showHistory by remember { mutableStateOf(false) }
    Column(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(topStart = 22.dp, topEnd = 22.dp))
            .background(Glass.copy(alpha = 0.97f))
            .navigationBarsPadding()
            .padding(horizontal = 14.dp, vertical = 12.dp),
    ) {
        SuggestionList(state.suggestions, onSubmit)
        if (showHistory && query.isBlank()) {
            RecentList(state.recent.take(6))
        }
        SearchRow(query, onQueryChange, onSubmit)
        Row(
            Modifier
                .fillMaxWidth()
                .padding(top = 4.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            TextAction("‹ Ganti event", onLeaveEvent, color = Accent)
            Row(verticalAlignment = Alignment.CenterVertically) {
                if (state.pendingCount > 0) {
                    TextAction("Kirim ${state.pendingCount}", onSync, color = EventOrange)
                }
                TextAction(if (showHistory) "Tutup riwayat" else "Riwayat", { showHistory = !showHistory }, color = LabelVariant)
            }
        }
    }
}

@Composable
private fun ScanSidePanel(
    state: ScanUiState,
    query: String,
    onQueryChange: (String) -> Unit,
    onSubmit: (String) -> Unit,
    onLeaveEvent: () -> Unit,
    onSync: () -> Unit,
) {
    Column(
        Modifier
            .widthIn(min = 280.dp, max = 340.dp)
            .fillMaxHeight()
            .background(Glass)
            .padding(14.dp),
        verticalArrangement = Arrangement.SpaceBetween,
    ) {
        Column(Modifier.weight(1f, fill = false)) {
            Text(state.eventName, style = MaterialTheme.typography.titleMedium, maxLines = 2, overflow = TextOverflow.Ellipsis)
            Text(
                "${state.checkedIn} / ${state.total} hadir",
                style = MaterialTheme.typography.headlineSmall,
                color = Ink,
                fontWeight = FontWeight.Bold,
                modifier = Modifier.padding(top = 4.dp),
            )
            HorizontalDivider(Modifier.padding(vertical = 10.dp), color = SurfaceContainer)
            SearchRow(query, onQueryChange, onSubmit)
            SuggestionList(state.suggestions, onSubmit, Modifier.padding(top = 8.dp))
            if (query.isBlank()) RecentList(state.recent.take(5), Modifier.padding(top = 8.dp))
        }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
            TextAction("‹ Event", onLeaveEvent, color = Accent)
            if (state.pendingCount > 0) TextAction("Kirim ${state.pendingCount}", onSync, color = EventOrange)
        }
    }
}

@Composable
private fun SearchRow(query: String, onQueryChange: (String) -> Unit, onSubmit: (String) -> Unit) {
    val send = {
        if (query.isNotBlank()) onSubmit(query.trim())
    }
    Row(
        Modifier
            .fillMaxWidth()
            .defaultMinSize(minHeight = 52.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        OutlinedTextField(
            value = query,
            onValueChange = onQueryChange,
            placeholder = { Text("Ketik NIM atau nama") },
            leadingIcon = { Icon(Icons.Default.Search, contentDescription = null, tint = Label) },
            singleLine = true,
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Text, imeAction = ImeAction.Go),
            keyboardActions = KeyboardActions(onGo = { send() }),
            modifier = Modifier.weight(1f),
            shape = RoundedCornerShape(12.dp),
            colors = scanFieldColors(),
        )
        if (query.isNotBlank()) {
            Pressable(onClick = send) { mod ->
                Box(
                    mod
                        .size(52.dp)
                        .clip(RoundedCornerShape(12.dp))
                        .background(EventOrange),
                    contentAlignment = Alignment.Center,
                ) {
                    Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = "Cari", tint = OnPrimary)
                }
            }
        }
    }
}

/** Hasil cari lokal (offline) — tap nama = sama seperti scan QR-nya. */
@Composable
private fun SuggestionList(rows: List<ParticipantEntity>, onPick: (String) -> Unit, modifier: Modifier = Modifier) {
    if (rows.isEmpty()) return
    Column(modifier.fillMaxWidth().padding(bottom = 8.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
        rows.forEach { p ->
            Pressable(onClick = { onPick(p.nim) }, modifier = Modifier.fillMaxWidth()) { mod ->
                Row(
                    mod
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(10.dp))
                        .background(Panel)
                        .padding(horizontal = 12.dp, vertical = 9.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Column(Modifier.weight(1f)) {
                        Text(p.name, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        Text("${p.nim} · ${p.program}", style = MaterialTheme.typography.labelSmall, color = Label, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    }
                    if (p.checkedIn) {
                        Tag("Hadir", Good)
                    } else {
                        RsvpTag(p.rsvpStatus)
                    }
                }
            }
        }
    }
}

@Composable
private fun RecentList(rows: List<PendingScanEntity>, modifier: Modifier = Modifier) {
    Column(modifier.fillMaxWidth().padding(bottom = 8.dp), verticalArrangement = Arrangement.spacedBy(2.dp)) {
        if (rows.isEmpty()) {
            Text("Belum ada scan.", style = MaterialTheme.typography.labelSmall, color = Label)
        }
        rows.forEach { row ->
            val tone = when (row.localStatus) {
                "accepted" -> Good
                "duplicate" -> Warn
                else -> Bad
            }
            Row(Modifier.fillMaxWidth().padding(vertical = 3.dp), verticalAlignment = Alignment.CenterVertically) {
                Box(Modifier.size(7.dp).clip(RoundedCornerShape(99.dp)).background(tone))
                Spacer(Modifier.size(8.dp))
                Text(
                    row.participantName ?: row.scanCode.take(24),
                    style = MaterialTheme.typography.bodyMedium,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                    modifier = Modifier.weight(1f),
                )
                if (row.signature != null) Text("TTD ", style = MaterialTheme.typography.labelSmall, color = Accent)
                Text(
                    if (row.synced) row.scannedAt.timeLabel() else "antre",
                    style = MaterialTheme.typography.labelSmall,
                    color = if (row.synced) Label else Warn,
                )
            }
        }
    }
}

private fun String.timeLabel(): String = runCatching {
    java.time.Instant.parse(this).atZone(java.time.ZoneId.systemDefault()).toLocalTime().toString().take(5)
}.getOrDefault("")

@Composable
private fun Tag(text: String, tone: Color) {
    Text(
        text,
        Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(tone.copy(alpha = 0.12f))
            .padding(horizontal = 8.dp, vertical = 3.dp),
        style = MaterialTheme.typography.labelSmall,
        color = tone,
        fontWeight = FontWeight.SemiBold,
    )
}

@Composable
private fun RsvpTag(status: String?) {
    when (status) {
        "attending" -> Tag("Konfirmasi", Good)
        "declined" -> Tag("Berhalangan", Bad)
        "represented" -> Tag("Diwakilkan", LabelVariant)
        null -> Unit
        else -> Tag("Belum konfirmasi", Warn)
    }
}

@Composable
private fun ResultSheet(result: LocalScanResult, onDismiss: () -> Unit, modifier: Modifier = Modifier) {
    val (tone, title, icon) = when (result.status) {
        "accepted" -> Triple(Good, "HADIR", Icons.Default.CheckCircle)
        "duplicate" -> Triple(Warn, "SUDAH CHECK-IN", Icons.Default.Info)
        else -> Triple(Bad, "TIDAK DITEMUKAN", Icons.Default.Close)
    }
    Column(
        modifier
            .navigationBarsPadding()
            .padding(horizontal = 12.dp, vertical = 12.dp)
            .clip(RoundedCornerShape(22.dp))
            .background(Panel)
            .clickable(indication = null, interactionSource = remember { MutableInteractionSource() }) { onDismiss() },
    ) {
        // Pita warna besar: status terbaca dari jauh tanpa membaca teks.
        Row(
            Modifier
                .fillMaxWidth()
                .background(tone)
                .padding(horizontal = 18.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Icon(icon, contentDescription = null, tint = OnPrimary, modifier = Modifier.size(26.dp))
            Spacer(Modifier.size(10.dp))
            Text(title, style = MaterialTheme.typography.titleMedium, color = OnPrimary, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
            if (result.pending && result.status != "not_found") {
                Text("antre kirim", style = MaterialTheme.typography.labelSmall, color = OnPrimary.copy(alpha = 0.85f))
            }
        }
        Column(Modifier.padding(horizontal = 18.dp, vertical = 14.dp)) {
            Text(
                result.name ?: "QR / NIM tidak dikenali",
                style = MaterialTheme.typography.headlineSmall,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis,
            )
            Text(
                listOfNotNull(result.nim, result.program).joinToString(" · ").ifBlank { result.message },
                color = Label,
                style = MaterialTheme.typography.bodyMedium,
                modifier = Modifier.padding(top = 2.dp),
            )
            if (result.nim != null) {
                Row(Modifier.padding(top = 10.dp), horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    if (result.onsiteSigned) Tag("Konfirmasi + TTD di lokasi", Accent) else RsvpTag(result.rsvpStatus)
                }
            }
            Text(
                if (result.status == "accepted") "Tap atau scan berikutnya untuk lanjut" else "Tap untuk lanjut scan",
                color = Label,
                style = MaterialTheme.typography.labelSmall,
                modifier = Modifier.padding(top = 12.dp),
            )
        }
    }
}

/**
 * Mahasiswa belum konfirmasi kehadiran (atau tercatat berhalangan) datang di hari H:
 * minta TTD langsung di HP panitia. Tersimpan offline, dikirim saat online.
 */
@Composable
private fun OnsiteConfirmSheet(
    gate: RsvpGate,
    onConfirm: (String) -> Unit,
    onCancel: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val signature = rememberSignatureState()
    val declined = gate.participant.rsvpStatus == "declined"
    val tone = if (declined) Bad else Warn
    Column(
        modifier
            .navigationBarsPadding()
            .padding(10.dp)
            .clip(RoundedCornerShape(22.dp))
            .background(Panel),
    ) {
        Row(
            Modifier
                .fillMaxWidth()
                .background(tone)
                .padding(horizontal = 18.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Icon(Icons.Default.Draw, contentDescription = null, tint = OnPrimary, modifier = Modifier.size(24.dp))
            Spacer(Modifier.size(10.dp))
            Column {
                Text(
                    if (declined) "TERCATAT BERHALANGAN" else "BELUM KONFIRMASI KEHADIRAN",
                    style = MaterialTheme.typography.titleMedium,
                    color = OnPrimary,
                    fontWeight = FontWeight.Bold,
                )
                Text("Minta TTD sebagai konfirmasi hadir", style = MaterialTheme.typography.labelSmall, color = OnPrimary.copy(alpha = 0.9f))
            }
        }
        Column(Modifier.padding(horizontal = 18.dp, vertical = 14.dp)) {
            Text(gate.participant.name, style = MaterialTheme.typography.headlineSmall, maxLines = 2, overflow = TextOverflow.Ellipsis)
            Text("${gate.participant.nim} · ${gate.participant.program}", style = MaterialTheme.typography.bodyMedium, color = Label)
            Text(
                "Saya menyatakan hadir pada acara ini.",
                style = MaterialTheme.typography.labelLarge,
                color = LabelVariant,
                modifier = Modifier.padding(top = 12.dp, bottom = 6.dp),
            )
            SignaturePad(
                state = signature,
                modifier = Modifier
                    .fillMaxWidth()
                    .height(190.dp),
            )
            Row(
                Modifier.fillMaxWidth().padding(top = 4.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
            ) {
                TextAction("Batal", onCancel, color = Label)
                TextAction("Ulangi", { signature.clear() }, color = Accent, enabled = signature.strokes.isNotEmpty())
            }
            PrimaryButton(
                text = "Simpan & hadir",
                onClick = { signature.toDataUrl()?.let(onConfirm) },
                enabled = signature.isSigned,
                modifier = Modifier.fillMaxWidth().padding(top = 4.dp),
            )
        }
    }
}

@Composable
private fun scanFieldColors() = OutlinedTextFieldDefaults.colors(
    focusedBorderColor = Color.Transparent,
    unfocusedBorderColor = Color.Transparent,
    focusedTextColor = Ink,
    unfocusedTextColor = Ink,
    cursorColor = Ink,
    focusedContainerColor = Glass,
    unfocusedContainerColor = Glass,
    focusedPlaceholderColor = Label,
    unfocusedPlaceholderColor = Label,
)

/** Bunyi + getar pendek per status: panitia tidak perlu melihat layar untuk tahu hasilnya. */
private class ScanFeedback(private val context: android.content.Context) {
    private val tone: ToneGenerator? = runCatching { ToneGenerator(AudioManager.STREAM_MUSIC, 70) }.getOrNull()

    fun play(status: String) {
        runCatching {
            when (status) {
                "accepted" -> tone?.startTone(ToneGenerator.TONE_PROP_BEEP, 90)
                "duplicate" -> tone?.startTone(ToneGenerator.TONE_PROP_BEEP2, 160)
                "needs_sign" -> tone?.startTone(ToneGenerator.TONE_PROP_PROMPT, 200)
                else -> tone?.startTone(ToneGenerator.TONE_PROP_NACK, 220)
            }
        }
        vibrate(status)
    }

    fun release() {
        runCatching { tone?.release() }
    }

    private fun vibrate(status: String) {
        val vibrator = if (Build.VERSION.SDK_INT >= 31) {
            context.getSystemService(VibratorManager::class.java)?.defaultVibrator
        } else {
            @Suppress("DEPRECATION")
            context.getSystemService(Vibrator::class.java)
        } ?: return
        if (Build.VERSION.SDK_INT >= 29) {
            val effect = when (status) {
                "accepted" -> VibrationEffect.EFFECT_CLICK
                "duplicate", "needs_sign" -> VibrationEffect.EFFECT_DOUBLE_CLICK
                else -> VibrationEffect.EFFECT_HEAVY_CLICK
            }
            vibrator.vibrate(VibrationEffect.createPredefined(effect))
            return
        }
        val ms = if (status == "accepted") 36L else 80L
        if (Build.VERSION.SDK_INT >= 26) {
            vibrator.vibrate(VibrationEffect.createOneShot(ms, VibrationEffect.DEFAULT_AMPLITUDE))
        } else {
            @Suppress("DEPRECATION")
            vibrator.vibrate(ms)
        }
    }
}

@Composable
private fun rememberScanFeedback(): ScanFeedback {
    val context = LocalContext.current
    val feedback = remember { ScanFeedback(context.applicationContext) }
    DisposableEffect(feedback) { onDispose { feedback.release() } }
    return feedback
}
