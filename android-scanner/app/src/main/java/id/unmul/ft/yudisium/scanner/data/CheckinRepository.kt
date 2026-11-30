package id.unmul.ft.yudisium.scanner.data

import id.unmul.ft.yudisium.scanner.data.local.AppDatabase
import id.unmul.ft.yudisium.scanner.data.local.EventEntity
import id.unmul.ft.yudisium.scanner.data.local.ParticipantEntity
import id.unmul.ft.yudisium.scanner.data.local.PendingScanEntity
import id.unmul.ft.yudisium.scanner.data.remote.ApiFactory
import id.unmul.ft.yudisium.scanner.data.remote.ErrorMessage
import id.unmul.ft.yudisium.scanner.data.remote.EventsResponse
import id.unmul.ft.yudisium.scanner.data.remote.ScanDto
import id.unmul.ft.yudisium.scanner.data.remote.SyncRequest
import id.unmul.ft.yudisium.scanner.data.remote.SyncResultDto
import id.unmul.ft.yudisium.scanner.scan.QrParser
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock
import kotlinx.coroutines.withContext
import kotlinx.serialization.json.Json
import retrofit2.HttpException
import java.io.IOException
import java.net.SocketTimeoutException
import java.time.Instant
import java.util.UUID

data class LocalScanResult(
    val clientScanId: String,
    val status: String,
    val message: String,
    val name: String?,
    val nim: String?,
    val program: String?,
    val pending: Boolean,
    val rsvpStatus: String? = null,
    val onsiteSigned: Boolean = false,
)

data class EventCacheStats(
    val rosterDownloaded: Boolean,
    val checkedIn: Int,
    val localTotal: Int,
)

class CheckinRepository(
    private val sessionStore: SessionStore,
    private val database: AppDatabase,
    private val apiFactory: ApiFactory,
) {
    private val json = Json { ignoreUnknownKeys = true }
    private val io = Dispatchers.IO
    private val dbGate = Mutex()
    private val uploadGate = Mutex()

    val session = sessionStore.session

    fun events(): Flow<List<EventEntity>> = database.events().observe()

    fun recentScans(periodId: Int): Flow<List<PendingScanEntity>> = database.pendingScans().observeRecent(periodId)

    fun unsyncedCount(periodId: Int): Flow<Int> = database.pendingScans().observeUnsyncedCount(periodId)

    fun totalCount(periodId: Int): Flow<Int> = database.participants().observeTotal(periodId)

    fun checkedInCount(periodId: Int): Flow<Int> = database.participants().observeCheckedIn(periodId)

    suspend fun ensureInternalSession() = withContext(io) {
        val snap = sessionStore.snapshot()
        val baseUrl = snap.baseUrl.ifBlank { DEFAULT_SERVER_URL }
        sessionStore.saveLogin(
            baseUrl,
            INTERNAL_SCANNER_ACCESS_KEY,
            "Panitia registrasi",
            "",
        )
    }

    suspend fun refreshEventsIfOnline() = withContext(io) {
        ensureInternalSession()
        refreshEvents()
    }

    suspend fun leaveEvent() = withContext(io) {
        sessionStore.savePeriod(0)
    }

    suspend fun clearLocalData() = withContext(io) {
        sessionStore.savePeriod(0)
        database.clearAllTables()
        ensureInternalSession()
    }

    suspend fun refreshEvents() = withContext(io) {
        val response = eventsWithAuthRetry()
        database.events().upsertAll(
            response.events.map {
                EventEntity(
                    id = it.id,
                    name = it.name,
                    eventDate = it.eventDate,
                    location = it.location,
                    isActive = it.isActive,
                    participantCount = it.participantCount,
                )
            },
        )
    }

    private suspend fun eventsWithAuthRetry(): EventsResponse {
        return try {
            apiFactory.create().events()
        } catch (error: HttpException) {
            if (error.code() != 401) throw error
            ensureInternalSession()
            apiFactory.create().events()
        }
    }

    suspend fun downloadRoster(periodId: Int) = withContext(io) {
        dbGate.withLock {
            val keepChecked = database.pendingScans().unsyncedAcceptedIds(periodId).toSet()
            val response = apiFactory.create().roster(periodId)
            database.events().upsertAll(
                listOf(
                    EventEntity(
                        id = response.event.id,
                        name = response.event.name,
                        eventDate = response.event.eventDate,
                        location = response.event.location,
                        isActive = response.event.isActive,
                        participantCount = response.summary.total,
                    ),
                ),
            )
            val locals = database.participants().forPeriod(periodId).associateBy { it.id }
            database.participants().clearPeriod(periodId)
            database.participants().upsertAll(
                response.participants.map { remote ->
                    val local = locals[remote.id]
                    val held = remote.checkedIn || keepChecked.contains(remote.id) || local?.checkedIn == true
                    ParticipantEntity(
                        id = remote.id,
                        periodId = periodId,
                        nim = remote.nim,
                        name = remote.name,
                        program = remote.program,
                        invitationToken = remote.invitationToken,
                        qrPayload = remote.qrPayload,
                        rsvpStatus = remote.rsvpStatus,
                        checkedIn = held,
                        checkedInAt = remote.checkedInAt ?: local?.checkedInAt,
                        checkinSource = remote.checkinSource ?: local?.checkinSource,
                    )
                },
            )
            sessionStore.savePeriod(periodId)
        }
    }

    /**
     * Cek lokal sebelum mencatat: mahasiswa yang belum check-in dan belum konfirmasi
     * hadir (pending / berhalangan) harus TTD dulu di HP.
     */
    suspend fun findParticipant(periodId: Int, rawCode: String): ParticipantEntity? = withContext(io) {
        matchParticipant(periodId, QrParser.lookupCode(rawCode))
    }

    suspend fun needsOnsiteConfirmation(periodId: Int, rawCode: String): ParticipantEntity? = withContext(io) {
        val code = QrParser.lookupCode(rawCode)
        val match = matchParticipant(periodId, code) ?: return@withContext null
        if (match.checkedIn || match.rsvpStatus == "attending") null else match
    }

    suspend fun search(periodId: Int, query: String): List<ParticipantEntity> = withContext(io) {
        val q = query.trim()
        if (q.length < 2) emptyList() else database.participants().search(periodId, "%$q%")
    }

    suspend fun unsyncedTotal(): Int = withContext(io) { database.pendingScans().countAllUnsynced() }

    suspend fun recordScan(periodId: Int, rawCode: String, signature: String? = null): LocalScanResult = withContext(io) {
        val clientScanId = dbGate.withLock { recordLocked(periodId, rawCode, signature) }
        val row = database.pendingScans().find(clientScanId)
        val match = row?.participantId?.let { database.participants().find(it) }
        toResult(row, match, pending = row?.synced != true)
    }

    /** @return true kalau antrian sudah terkirim semua, false kalau gagal (offline / server error). */
    suspend fun sync(periodId: Int): Boolean = withContext(io) {
        uploadGate.withLock {
            var ok = true
            while (true) {
                val pending = database.pendingScans().unsynced(periodId)
                if (pending.isEmpty()) break
                // Batch kecil kalau ada TTD (~10 KB/scan) supaya request tetap ringan di sinyal lemah.
                val batch = pending.take(if (pending.any { it.signature != null }) 10 else 50)
                val error = runCatching { pushPending(periodId, batch) }.exceptionOrNull() ?: continue
                if (!isRejection(error)) {
                    ok = false
                    break
                }
                // Server menolak isi request (bukan masalah jaringan). Kirim satu-satu supaya
                // satu scan bermasalah tidak menahan seluruh antrian selamanya.
                for (scan in batch) {
                    val single = runCatching { pushPending(periodId, listOf(scan)) }.exceptionOrNull() ?: continue
                    if (isRejection(single)) {
                        database.pendingScans().markSynced(
                            id = scan.clientScanId,
                            status = "error",
                            message = "Ditolak server: ${apiError(single)}",
                        )
                    } else {
                        ok = false
                        break
                    }
                }
                if (!ok) break
            }
            ok
        }
    }

    private fun isRejection(error: Throwable): Boolean =
        error is HttpException && error.code() in setOf(400, 413, 422)

    suspend fun event(periodId: Int): EventEntity? = database.events().find(periodId)

    suspend fun cacheStats(periodId: Int): EventCacheStats = withContext(io) {
        val localTotal = database.participants().countTotal(periodId)
        EventCacheStats(
            rosterDownloaded = localTotal > 0,
            checkedIn = database.participants().countCheckedIn(periodId),
            localTotal = localTotal,
        )
    }

    fun apiError(error: Throwable): String {
        if (error is HttpException) {
            val raw = error.response()?.errorBody()?.string().orEmpty()
            val serverMessage = runCatching { json.decodeFromString<ErrorMessage>(raw).message }.getOrNull()
            if (serverMessage != null) {
                if (error.code() == 401 && serverMessage.contains("masuk ulang", ignoreCase = true)) {
                    return "Akses scanner ditolak server. Deploy kode terbaru + MOBILE_SCANNER_KEY=YFT-SCANNER-FT-INTERNAL-83P3, lalu config:clear."
                }
                return serverMessage
            }
            if (error.code() == 401) {
                return "Akses scanner ditolak server. Pastikan MOBILE_SCANNER_KEY sudah diset di server."
            }
        }
        if (error is SocketTimeoutException || (error is IOException && error.message?.contains("timeout", true) == true)) {
            return "Koneksi ke server lambat. Scan offline tetap jalan jika data event sudah diunduh."
        }
        return error.message ?: "Tidak bisa terhubung ke server."
    }

    private suspend fun recordLocked(periodId: Int, rawCode: String, signature: String?): String {
        val code = QrParser.lookupCode(rawCode)
        database.pendingScans().findUnsyncedCode(periodId, code)?.let { return it.clientScanId }

        val match = matchParticipant(periodId, code)
        val wasCheckedIn = match?.checkedIn == true
        val now = Instant.now().toString()
        val claimed = if (match != null) {
            database.participants().claimCheckin(match.id, now, "mobile")
        } else {
            0
        }
        val status = when {
            match == null -> "not_found"
            claimed == 0 -> "duplicate"
            else -> "accepted"
        }
        val signed = status == "accepted" && signature != null
        if (signed && match != null) {
            database.participants().updateRsvp(match.id, "attending")
        }
        val awaitingFirstSync = match?.id?.let { database.pendingScans().hasUnsyncedAccepted(periodId, it) } == true
        val skipServerSync = status == "duplicate" && wasCheckedIn && !awaitingFirstSync
        val pending = !skipServerSync && status != "not_found"
        val scan = PendingScanEntity(
            clientScanId = UUID.randomUUID().toString(),
            periodId = periodId,
            scanCode = code,
            scannedAt = now,
            localStatus = status,
            participantId = match?.id,
            participantName = match?.name,
            participantNim = match?.nim,
            message = messageFor(status, pending = pending),
            synced = skipServerSync,
            lastError = null,
            signature = if (signed) signature else null,
        )
        database.pendingScans().insert(scan)
        return scan.clientScanId
    }

    private suspend fun pushPending(periodId: Int, pending: List<PendingScanEntity>) {
        val api = apiFactory.create()
        val results = if (pending.size == 1) {
            val scan = pending.first()
            val body = ScanDto(
                clientScanId = scan.clientScanId,
                scanCode = scan.scanCode,
                scannedAt = scan.scannedAt,
                signature = scan.signature,
            )
            try {
                listOf(api.scan(periodId, body).result)
            } catch (error: HttpException) {
                if (error.code() == 404 || error.code() == 405) {
                    api.sync(periodId, SyncRequest(scans = listOf(body))).results
                } else {
                    throw error
                }
            }
        } else {
            api.sync(
                periodId,
                SyncRequest(
                    scans = pending.map {
                        ScanDto(
                            clientScanId = it.clientScanId,
                            scanCode = it.scanCode,
                            scannedAt = it.scannedAt,
                            signature = it.signature,
                        )
                    },
                ),
            ).results
        }
        applyResults(results)
    }

    private suspend fun applyResults(results: List<SyncResultDto>) {
        results.forEach { result ->
            database.pendingScans().markSynced(
                id = result.clientScanId,
                status = result.status,
                message = messageFor(result.status, pending = false, fallback = result.message),
            )
            val participant = result.participant ?: return@forEach
            database.participants().updateRsvp(participant.id, participant.rsvpStatus)
            if (participant.checkedIn || result.status == "accepted" || result.status == "duplicate") {
                database.participants().markCheckedIn(
                    participant.id,
                    participant.checkedInAt,
                    participant.checkinSource,
                )
            }
        }
    }

    private suspend fun matchParticipant(periodId: Int, code: String): ParticipantEntity? {
        database.participants().match(periodId, code)?.let { return it }
        if (code.startsWith("YFT|")) {
            val parts = code.split("|")
            if (parts.size == 4) {
                val id = parts[2].toIntOrNull() ?: return null
                return database.participants().matchQr(periodId, id, parts[3])
            }
        }
        return null
    }

    private fun toResult(row: PendingScanEntity?, match: ParticipantEntity?, pending: Boolean): LocalScanResult {
        val status = row?.localStatus ?: "not_found"
        return LocalScanResult(
            clientScanId = row?.clientScanId ?: "",
            status = status,
            message = row?.message ?: messageFor(status, pending),
            name = match?.name ?: row?.participantName,
            nim = match?.nim ?: row?.participantNim,
            program = match?.program,
            pending = pending && status != "not_found",
            rsvpStatus = match?.rsvpStatus,
            onsiteSigned = row?.signature != null,
        )
    }

    private fun messageFor(status: String, pending: Boolean, fallback: String? = null): String {
        return when (status) {
            "accepted" -> if (pending) "Tersimpan di HP. Akan dikirim saat online." else "Check-in tersimpan."
            "duplicate" -> if (pending) "Sudah check-in." else "Sudah check-in sebelumnya."
            "not_found" -> "QR atau NIM tidak ada di data event ini."
            else -> fallback ?: "Tidak bisa memproses scan."
        }
    }

    private fun normalizeBaseUrl(raw: String): String {
        val trimmed = raw.trim().trimEnd('/')
        return if (trimmed.startsWith("http://") || trimmed.startsWith("https://")) {
            trimmed
        } else {
            "http://$trimmed"
        }
    }
}
