package id.unmul.ft.yudisium.scanner.ui

import android.app.Application
import android.content.Context
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import id.unmul.ft.yudisium.scanner.ScannerApp
import id.unmul.ft.yudisium.scanner.data.EventCacheStats
import id.unmul.ft.yudisium.scanner.data.LocalScanResult
import id.unmul.ft.yudisium.scanner.data.Session
import id.unmul.ft.yudisium.scanner.data.local.EventEntity
import id.unmul.ft.yudisium.scanner.data.local.ParticipantEntity
import id.unmul.ft.yudisium.scanner.data.local.PendingScanEntity
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.collectLatest
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlinx.coroutines.withTimeout

/** Mahasiswa ditemukan tapi belum konfirmasi hadir: tunggu TTD sebelum dicatat. */
data class RsvpGate(
    val code: String,
    val participant: ParticipantEntity,
)

data class ScanUiState(
    val session: Session = Session(),
    val events: List<EventEntity> = emptyList(),
    val recent: List<PendingScanEntity> = emptyList(),
    val pendingCount: Int = 0,
    val pendingAll: Int = 0,
    val total: Int = 0,
    val checkedIn: Int = 0,
    val eventName: String = "",
    val loading: Boolean = false,
    val notice: String? = null,
    val result: LocalScanResult? = null,
    val gate: RsvpGate? = null,
    val suggestions: List<ParticipantEntity> = emptyList(),
    val online: Boolean = true,
    val lastSyncAt: Long = 0L,
    val eventStats: Map<Int, EventCacheStats> = emptyMap(),
)

class ScannerViewModel(application: Application) : AndroidViewModel(application) {
    private val repository = (application as ScannerApp).container.repository
    private val _uiState = MutableStateFlow(ScanUiState())
    val uiState: StateFlow<ScanUiState> = _uiState
    private var lastCode = ""
    private var lastAt = 0L
    private var periodJobs: Job? = null
    private var syncJob: Job? = null
    private var searchJob: Job? = null
    private var autoCloseJob: Job? = null
    private var rosterAt = 0L
    private var rosterPeriod = 0
    private val connectivity = application.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
    private val networkCallback = object : ConnectivityManager.NetworkCallback() {
        override fun onAvailable(network: Network) = setOnline(true)
        override fun onLost(network: Network) = setOnline(currentlyOnline())
    }

    init {
        setOnline(currentlyOnline())
        runCatching { connectivity.registerDefaultNetworkCallback(networkCallback) }
        viewModelScope.launch {
            runCatching { repository.ensureInternalSession() }
            runCatching { repository.refreshEvents() }
                .onFailure { error ->
                    _uiState.update { it.copy(notice = repository.apiError(error)) }
                }
        }
        viewModelScope.launch {
            repository.session.collectLatest { session ->
                _uiState.update {
                    it.copy(
                        session = session,
                        eventName = it.events.firstOrNull { event -> event.id == session.periodId }?.name.orEmpty(),
                    )
                }
                bindPeriod(session.periodId)
                startSyncLoop(session)
            }
        }
        viewModelScope.launch {
            repository.events().collect { events ->
                _uiState.update { state ->
                    state.copy(
                        events = events,
                        eventName = events.firstOrNull { it.id == state.session.periodId }?.name.orEmpty(),
                    )
                }
                refreshEventStats(events)
            }
        }
    }

    override fun onCleared() {
        runCatching { connectivity.unregisterNetworkCallback(networkCallback) }
        super.onCleared()
    }

    private fun currentlyOnline(): Boolean {
        val caps = connectivity.getNetworkCapabilities(connectivity.activeNetwork ?: return false) ?: return false
        return caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
    }

    private fun setOnline(online: Boolean) {
        val wasOffline = !_uiState.value.online
        _uiState.update { it.copy(online = online) }
        // Sinyal balik: langsung kirim antrian, tidak tunggu loop berikutnya.
        if (online && wasOffline) syncQuietly()
    }

    private fun refreshEventStats(events: List<EventEntity> = _uiState.value.events) {
        viewModelScope.launch {
            val stats = events.associate { event ->
                event.id to repository.cacheStats(event.id)
            }
            val pendingAll = runCatching { repository.unsyncedTotal() }.getOrDefault(0)
            _uiState.update { it.copy(eventStats = stats, pendingAll = pendingAll) }
        }
    }

    fun refreshEvents() = runAction {
        repository.ensureInternalSession()
        repository.refreshEvents()
        refreshEventStats()
    }

    fun openEvent(periodId: Int) = runAction {
        repository.downloadRoster(periodId)
        markRoster(periodId)
        refreshEventStats()
    }

    private fun markRoster(periodId: Int) {
        rosterPeriod = periodId
        rosterAt = System.currentTimeMillis()
    }

    /**
     * Unduh ulang data mahasiswa diam-diam saat online, supaya data di HP tidak basi
     * (mis. data event diperbarui admin, atau mahasiswa baru konfirmasi online).
     * Check-in lokal yang belum terkirim tetap dipertahankan oleh downloadRoster.
     */
    private suspend fun refreshRosterQuietly(periodId: Int, minGapMs: Long): Boolean {
        if (!_uiState.value.online) return false
        if (rosterPeriod == periodId && System.currentTimeMillis() - rosterAt < minGapMs) return false
        val ok = runCatching { withTimeout(15_000L) { repository.downloadRoster(periodId) } }.isSuccess
        if (ok) markRoster(periodId)
        return ok
    }

    fun syncNow() = runAction {
        val periodId = _uiState.value.session.periodId
        if (periodId != 0) markSynced(repository.sync(periodId))
    }

    fun leaveEvent() = runAction {
        repository.leaveEvent()
        refreshEventStats()
    }

    fun clearLocalData() = runAction {
        repository.clearLocalData()
        refreshEventStats()
    }

    fun consumeNotice() {
        _uiState.update { it.copy(notice = null) }
    }

    fun dismissResult() {
        autoCloseJob?.cancel()
        _uiState.update { it.copy(result = null) }
    }

    fun cancelGate() {
        _uiState.update { it.copy(gate = null) }
    }

    /** TTD selesai: catat check-in + konfirmasi lokal, kirim saat online. */
    fun confirmGate(signature: String) {
        val gate = _uiState.value.gate ?: return
        _uiState.update { it.copy(gate = null) }
        record(gate.code, signature)
    }

    fun search(query: String) {
        searchJob?.cancel()
        val periodId = _uiState.value.session.periodId
        if (periodId == 0 || query.trim().length < 2) {
            _uiState.update { it.copy(suggestions = emptyList()) }
            return
        }
        searchJob = viewModelScope.launch {
            delay(120)
            val rows = runCatching { repository.search(periodId, query) }.getOrDefault(emptyList())
            _uiState.update { it.copy(suggestions = rows) }
        }
    }

    fun onScanned(code: String) {
        if (_uiState.value.gate != null) return
        val now = System.currentTimeMillis()
        if (code == lastCode && now - lastAt < 1500L) return
        lastCode = code
        lastAt = now
        val periodId = _uiState.value.session.periodId
        if (periodId == 0) return
        _uiState.update { it.copy(suggestions = emptyList()) }
        viewModelScope.launch {
            // Tidak ketemu di data HP padahal online: data mungkin basi, ambil terbaru lalu cek lagi.
            val found = runCatching { repository.findParticipant(periodId, code) }.getOrNull()
            if (found == null) refreshRosterQuietly(periodId, minGapMs = 10_000L)
            val needsSign = runCatching { repository.needsOnsiteConfirmation(periodId, code) }.getOrNull()
            if (needsSign != null) {
                autoCloseJob?.cancel()
                _uiState.update { it.copy(result = null, gate = RsvpGate(code, needsSign)) }
                return@launch
            }
            record(code, null)
        }
    }

    private fun record(code: String, signature: String?) {
        val periodId = _uiState.value.session.periodId
        if (periodId == 0) return
        viewModelScope.launch {
            runCatching { repository.recordScan(periodId, code, signature) }
                .onSuccess { scan ->
                    _uiState.update { it.copy(result = scan) }
                    scheduleAutoClose(scan)
                    syncQuietly()
                }
                .onFailure { error -> _uiState.update { it.copy(notice = repository.apiError(error)) } }
        }
    }

    /** "Hadir" tertutup sendiri supaya panitia bisa langsung scan berikutnya. */
    private fun scheduleAutoClose(scan: LocalScanResult) {
        autoCloseJob?.cancel()
        if (scan.status != "accepted") return
        autoCloseJob = viewModelScope.launch {
            delay(1_600L)
            _uiState.update { state ->
                if (state.result?.clientScanId == scan.clientScanId) state.copy(result = null) else state
            }
        }
    }

    private fun syncQuietly() {
        val periodId = _uiState.value.session.periodId
        if (periodId == 0) return
        viewModelScope.launch {
            runCatching { repository.sync(periodId) }.onSuccess { markSynced(it) }
        }
    }

    private fun markSynced(ok: Boolean) {
        // Sync berhasil = koneksi pulih: buang pesan error jaringan lama supaya tidak membingungkan.
        if (ok) _uiState.update { it.copy(lastSyncAt = System.currentTimeMillis(), notice = null) }
    }

    private fun bindPeriod(periodId: Int) {
        periodJobs?.cancel()
        if (periodId == 0) {
            _uiState.update {
                it.copy(recent = emptyList(), pendingCount = 0, total = 0, checkedIn = 0, gate = null, result = null, suggestions = emptyList())
            }
            return
        }
        periodJobs = viewModelScope.launch {
            launch {
                repository.recentScans(periodId).collect { rows ->
                    _uiState.update { state ->
                        val result = state.result?.let { current ->
                            val row = rows.firstOrNull { it.clientScanId == current.clientScanId }
                            if (row == null) {
                                current
                            } else {
                                current.copy(
                                    status = row.localStatus,
                                    message = row.message,
                                    name = row.participantName ?: current.name,
                                    nim = row.participantNim ?: current.nim,
                                    pending = !row.synced && row.localStatus != "not_found",
                                )
                            }
                        }
                        state.copy(recent = rows, result = result)
                    }
                }
            }
            launch {
                repository.unsyncedCount(periodId).collect { count ->
                    _uiState.update { it.copy(pendingCount = count) }
                }
            }
            launch {
                repository.totalCount(periodId).collect { count ->
                    _uiState.update { it.copy(total = count) }
                }
            }
            launch {
                repository.checkedInCount(periodId).collect { count ->
                    _uiState.update { it.copy(checkedIn = count) }
                }
            }
        }
    }

    private fun startSyncLoop(session: Session) {
        syncJob?.cancel()
        if (session.periodId == 0) return
        syncJob = viewModelScope.launch {
            while (isActive) {
                if (_uiState.value.online) {
                    runCatching { repository.sync(session.periodId) }.onSuccess { markSynced(it) }
                    // Saat app dibuka langsung ke event, lalu tiap 3 menit: data mahasiswa terbaru.
                    if (_uiState.value.pendingCount == 0) refreshRosterQuietly(session.periodId, minGapMs = 180_000L)
                }
                val pending = _uiState.value.pendingCount
                delay(if (pending > 0) 3_000L else 12_000L)
            }
        }
    }

    private fun runAction(block: suspend () -> Unit) {
        viewModelScope.launch {
            _uiState.update { it.copy(loading = true, notice = null) }
            runCatching { block() }
                .onFailure { error -> _uiState.update { it.copy(notice = repository.apiError(error)) } }
            _uiState.update { it.copy(loading = false) }
        }
    }
}
