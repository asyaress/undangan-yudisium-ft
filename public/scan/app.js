/*
 * Scan Yudisium PWA: backup for the Android scanner, same /api/mobile contract.
 * Offline-first: roster lives in IndexedDB, scans are matched locally and queued,
 * then pushed in batches to /sync (idempotent per client_scan_id).
 */
(() => {
  'use strict';

  const API = '/api/mobile';
  // Penanda mode tanpa login (bukan rahasia). Server hanya menerimanya bila SCAN_TANPA_LOGIN=true di .env.
  const PUBLIC_SCAN_TOKEN = 'public-scan';
  const DB_NAME = 'yft-scan';
  const SYNC_EVERY_MS = 15000;
  const SAME_CODE_COOLDOWN_MS = 2500;
  const ROSTER_REFRESH_MS = 120000;

  const $ = (id) => document.getElementById(id);
  const state = {
    token: null, user: null, event: null,
    roster: [], byId: new Map(), byNim: new Map(),
    scans: [],            // newest first, persisted
    online: navigator.onLine, syncing: false, lastSyncAt: null,
    paused: false, lastCode: '', lastCodeAt: 0,
    stream: null, detector: null, worker: null, workerBusy: false,
    wakeLock: null,
  };

  // ---------- IndexedDB (tiny key-value + scans store) ----------
  let dbPromise;
  function db() {
    dbPromise ||= new Promise((resolve, reject) => {
      const req = indexedDB.open(DB_NAME, 1);
      req.onupgradeneeded = () => {
        const d = req.result;
        d.createObjectStore('kv');
        const scans = d.createObjectStore('scans', { keyPath: 'client_scan_id' });
        scans.createIndex('period', 'period_id');
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
    return dbPromise;
  }
  async function tx(store, mode, fn) {
    const d = await db();
    return new Promise((resolve, reject) => {
      const t = d.transaction(store, mode);
      const result = fn(t.objectStore(store));
      t.oncomplete = () => resolve(result && 'result' in result ? result.result : result);
      t.onerror = () => reject(t.error);
    });
  }
  const kvGet = (key) => tx('kv', 'readonly', (s) => s.get(key));
  const kvSet = (key, value) => tx('kv', 'readwrite', (s) => s.put(value, key));
  const kvDel = (key) => tx('kv', 'readwrite', (s) => s.delete(key));
  const scanPut = (scan) => tx('scans', 'readwrite', (s) => s.put(scan));
  const scansFor = (periodId) => tx('scans', 'readonly', (s) => s.index('period').getAll(periodId));
  const scansClear = () => tx('scans', 'readwrite', (s) => s.clear());

  // ---------- API ----------
  class ApiError extends Error {
    constructor(status, message) { super(message); this.status = status; }
  }
  async function api(path, { method = 'GET', body } = {}) {
    let res;
    try {
      res = await fetch(API + path, {
        method,
        headers: {
          Accept: 'application/json',
          ...(body ? { 'Content-Type': 'application/json' } : {}),
          ...(state.token ? { Authorization: 'Bearer ' + state.token } : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
        cache: 'no-store',
      });
    } catch (e) {
      throw new ApiError(0, 'Tidak ada koneksi ke server.');
    }
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new ApiError(res.status, data.message || 'Server error ' + res.status);
    return data;
  }

  // ---------- Screens ----------
  function show(id) {
    ['loginScreen', 'eventScreen', 'scanScreen'].forEach((s) => { $(s).hidden = s !== id; });
    if (id !== 'scanScreen') stopCamera();
  }
  function toast(message, ms = 2600) {
    const el = $('toast');
    el.textContent = message; el.hidden = false;
    clearTimeout(toast.t); toast.t = setTimeout(() => { el.hidden = true; }, ms);
  }

  // ---------- Feedback (beep + vibrate, like the app) ----------
  let audio;
  function beep(kind) {
    try {
      audio ||= new (window.AudioContext || window.webkitAudioContext)();
      const tones = { ok: [[1320, 0.12]], dup: [[880, 0.1], [880, 0.1]], bad: [[220, 0.35]] }[kind];
      let t = audio.currentTime;
      tones.forEach(([freq, dur]) => {
        const o = audio.createOscillator(); const g = audio.createGain();
        o.frequency.value = freq; o.type = 'square'; g.gain.value = 0.08;
        o.connect(g); g.connect(audio.destination); o.start(t); o.stop(t + dur); t += dur + 0.06;
      });
    } catch (_) { /* audio is best-effort */ }
    if (navigator.vibrate) navigator.vibrate({ ok: 60, dup: [60, 80, 60], bad: [250] }[kind]);
  }

  // ---------- Roster ----------
  function indexRoster() {
    state.byId = new Map(state.roster.map((p) => [p.id, p]));
    state.byNim = new Map(state.roster.map((p) => [String(p.nim), p]));
  }
  function match(code) {
    if (code.startsWith('YFT|')) {
      const parts = code.split('|');
      if (parts.length !== 4 || Number(parts[1]) !== state.event.id) return null;
      const p = state.byId.get(Number(parts[2]));
      return p && p.invitation_token === parts[3] ? p : null;
    }
    return /^[0-9]+$/.test(code) ? state.byNim.get(code) || null : null;
  }
  async function saveRoster() {
    await kvSet('roster:' + state.event.id, state.roster);
  }
  async function downloadRoster() {
    const data = await api('/events/' + state.event.id + '/roster');
    // Keep local check-ins that have not reached the server yet.
    const pendingIds = new Set(state.scans.filter((s) => !s.synced && s.status === 'accepted').map((s) => s.participant_id));
    const local = state.byId;
    state.roster = data.participants.map((p) => {
      const mine = local.get(p.id);
      if (mine && pendingIds.has(p.id)) return { ...p, checked_in: true, checked_in_at: mine.checked_in_at, rsvp_status: mine.rsvp_status };
      return p;
    });
    indexRoster();
    await saveRoster();
    await kvSet('rosterAt:' + state.event.id, Date.now());
  }

  // ---------- Scan flow ----------
  function newId() {
    if (crypto.randomUUID) return crypto.randomUUID();
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40; b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
  }

  function onCode(raw) {
    const code = String(raw || '').trim();
    if (!code || state.paused) return;
    const now = Date.now();
    if (code === state.lastCode && now - state.lastCodeAt < SAME_CODE_COOLDOWN_MS) return;
    state.lastCode = code; state.lastCodeAt = now;
    handleCode(code);
  }

  async function handleCode(code, signature = null) {
    // Same unsent code scanned again: show the existing result instead of queueing twice.
    const queued = state.scans.find((s) => !s.synced && s.scan_code === code);
    if (queued && !signature) { showResult(queued); return; }

    const p = match(code);
    if (p && !p.checked_in && p.rsvp_status !== 'attending' && !signature) {
      askSignature(p, code);
      return;
    }

    const wasCheckedIn = !!(p && p.checked_in);
    const status = !p ? 'not_found' : wasCheckedIn ? 'duplicate' : 'accepted';
    const at = new Date().toISOString();
    if (status === 'accepted') {
      p.checked_in = true; p.checked_in_at = at; p.checkin_source = 'mobile';
      if (signature) p.rsvp_status = 'attending';
      saveRoster();
    }
    const awaitingFirstSync = p && state.scans.some((s) => !s.synced && s.status === 'accepted' && s.participant_id === p.id);
    const skipServer = status === 'not_found' || (status === 'duplicate' && !awaitingFirstSync);

    const scan = {
      client_scan_id: newId(), period_id: state.event.id, scan_code: code, scanned_at: at,
      status, participant_id: p ? p.id : null, name: p ? p.name : null, nim: p ? p.nim : null,
      program: p ? p.program : null, signature: status === 'accepted' ? signature : null,
      synced: skipServer, error: null,
    };
    state.scans.unshift(scan);
    await scanPut(scan);
    showResult(scan);
    renderStats(); renderResults();
    if (!scan.synced) sync();
  }

  function showResult(scan) {
    const kind = scan.status === 'accepted' ? 'ok' : scan.status === 'duplicate' ? 'dup' : 'bad';
    beep(kind);
    state.paused = true;
    $('resultCard').className = 'result-card ' + kind;
    $('resultTitle').textContent = { ok: 'HADIR', dup: 'SUDAH CHECK-IN', bad: 'TIDAK DITEMUKAN' }[kind];
    $('resultName').textContent = scan.name || '';
    $('resultMeta').textContent = scan.nim ? `${scan.nim} · ${scan.program || ''}` : 'QR atau NIM tidak ada di data event ini.';
    $('resultNote').textContent = scan.status === 'not_found' ? '' : scan.synced
      ? (scan.error ? 'Ditolak server: ' + scan.error : scan.server_status ? 'Tersimpan di server.' : 'Sudah tercatat hadir sebelumnya.')
      : (scan.signature ? 'TTD konfirmasi tersimpan. ' : '') + (state.online ? 'Mengirim ke server…' : 'Tersimpan di HP, dikirim saat online.');
    $('result').hidden = false;
    clearTimeout(showResult.t);
    if (kind === 'ok') showResult.t = setTimeout(closeResult, 1400);
  }
  function closeResult() {
    clearTimeout(showResult.t);
    $('result').hidden = true;
    state.paused = false;
  }

  // ---------- Onsite signature ----------
  let padCtx, padDrawn = false, signCode = null;
  function askSignature(p, code) {
    state.paused = true;
    signCode = code;
    $('signWho').textContent = `${p.name} · ${p.nim} · ${p.program}. Minta TTD untuk konfirmasi hadir.`;
    $('signModal').hidden = false;
    beep('dup');
    setupPad();
  }
  function setupPad() {
    const canvas = $('pad');
    const ratio = Math.max(1, window.devicePixelRatio || 1);
    const rect = canvas.getBoundingClientRect();
    canvas.width = Math.round(rect.width * ratio); canvas.height = Math.round(rect.height * ratio);
    padCtx = canvas.getContext('2d');
    padCtx.scale(ratio, ratio);
    padCtx.fillStyle = '#fff'; padCtx.fillRect(0, 0, rect.width, rect.height);
    padCtx.lineWidth = 2.6; padCtx.lineCap = 'round'; padCtx.lineJoin = 'round'; padCtx.strokeStyle = '#111';
    padDrawn = false; $('signSave').disabled = true; $('padPh').hidden = false;
  }
  (function bindPad() {
    const canvas = $('pad');
    let drawing = false, last = null;
    const pos = (e) => { const r = canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
    canvas.addEventListener('pointerdown', (e) => { drawing = true; last = pos(e); canvas.setPointerCapture(e.pointerId); });
    canvas.addEventListener('pointermove', (e) => {
      if (!drawing) return;
      const p = pos(e);
      padCtx.beginPath(); padCtx.moveTo(last.x, last.y); padCtx.lineTo(p.x, p.y); padCtx.stroke();
      last = p;
      if (!padDrawn) { padDrawn = true; $('signSave').disabled = false; $('padPh').hidden = true; }
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((t) => canvas.addEventListener(t, () => { drawing = false; }));
  })();
  function signatureJpeg() {
    // Downscale to keep each queued scan ~10 KB (server limit 350 KB, monitoring reads jpeg/png).
    const src = $('pad');
    const out = document.createElement('canvas');
    out.width = 520; out.height = Math.round(520 * src.height / src.width);
    const ctx = out.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, out.width, out.height);
    ctx.drawImage(src, 0, 0, out.width, out.height);
    return out.toDataURL('image/jpeg', 0.7);
  }
  function closeSign() { $('signModal').hidden = true; state.paused = false; signCode = null; }

  // ---------- Sync ----------
  async function sync({ withRoster = false } = {}) {
    if (state.syncing || !state.event || !state.token) return;
    state.syncing = true; renderNet();
    try {
      for (;;) {
        const pending = state.scans.filter((s) => !s.synced).reverse(); // oldest first
        const batch = pending.slice(0, pending.some((s) => s.signature) ? 10 : 50);
        const last = batch.length === pending.length;
        if (!batch.length && !withRoster) break;
        let data;
        try {
          data = await api('/events/' + state.event.id + '/sync', {
            method: 'POST', body: { scans: batch.map(toDto), include_checked_in: last },
          });
        } catch (e) {
          if (e.status === 401) { await expireSession(); return; }
          if ([400, 413, 422].includes(e.status) && batch.length) { await pushOneByOne(batch); continue; }
          throw e;
        }
        await applyResults(data.results || []);
        if (last) { applyCheckedIn(data.checked_in || []); break; }
      }
      state.lastSyncAt = Date.now();
      setOnline(true);
    } catch (e) {
      if (e.status === 0) setOnline(false);
    } finally {
      state.syncing = false;
      renderNet(); renderStats(); renderResults();
    }
  }
  const toDto = (s) => ({ client_scan_id: s.client_scan_id, scan_code: s.scan_code, scanned_at: s.scanned_at, signature: s.signature || null });
  async function pushOneByOne(batch) {
    for (const s of batch) {
      try {
        const data = await api('/events/' + state.event.id + '/sync', { method: 'POST', body: { scans: [toDto(s)] } });
        await applyResults(data.results || []);
      } catch (e) {
        if (![400, 413, 422].includes(e.status)) throw e;
        s.synced = true; s.error = e.message; await scanPut(s);
      }
    }
  }
  async function applyResults(results) {
    for (const r of results) {
      const s = state.scans.find((x) => x.client_scan_id === r.client_scan_id);
      if (s) { s.synced = true; s.server_status = r.status; s.signature = null; await scanPut(s); }
      const card = r.participant;
      if (card) {
        const p = state.byId.get(card.id);
        if (p) Object.assign(p, { rsvp_status: card.rsvp_status, checked_in: card.checked_in || p.checked_in, checked_in_at: card.checked_in_at || p.checked_in_at, checkin_source: card.checkin_source || p.checkin_source });
      }
    }
    if (results.length) await saveRoster();
  }
  function applyCheckedIn(list) {
    let changed = false;
    list.forEach((row) => {
      const p = state.byId.get(row.id);
      if (p && !p.checked_in) { p.checked_in = true; p.checked_in_at = row.checked_in_at; p.checkin_source = row.checkin_source; changed = true; }
    });
    if (changed) saveRoster();
  }

  function setOnline(value) { state.online = value; renderNet(); }
  function pendingCount() { return state.scans.filter((s) => !s.synced).length; }
  function renderNet() {
    const chip = $('netChip');
    const n = pendingCount();
    chip.className = 'chip ' + (state.online ? 'online' : 'offline');
    chip.textContent = (state.syncing ? 'Sinkron… ' : state.online ? 'Online' : 'Offline') + (n ? ` · ${n}` : '');
    $('lastSync').textContent = state.lastSyncAt
      ? 'Sinkron ' + new Date(state.lastSyncAt).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
      : 'Belum sinkron';
  }
  function renderStats() {
    $('statIn').textContent = state.roster.filter((p) => p.checked_in).length;
    $('statTotal').textContent = state.roster.length;
    $('statPending').textContent = pendingCount();
    renderNet();
  }

  // ---------- Search + recent ----------
  function badgeFor(scan) {
    if (scan.error) return '<span class="badge bad">Ditolak</span>';
    if (scan.status === 'not_found') return '<span class="badge bad">Tidak ada</span>';
    if (!scan.synced) return '<span class="badge wait">Antri</span>';
    return scan.status === 'accepted' ? '<span class="badge ok">Hadir</span>' : '<span class="badge dup">Sudah</span>';
  }
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  function renderResults() {
    const q = $('search').value.trim().toLowerCase();
    const box = $('results');
    if (q.length >= 2) {
      const hits = state.roster.filter((p) => String(p.nim).includes(q) || p.name.toLowerCase().includes(q)).slice(0, 12);
      box.innerHTML = hits.length ? hits.map((p) => `
        <button class="row" type="button" data-nim="${esc(p.nim)}">
          <div class="who"><strong>${esc(p.name)}</strong><span>${esc(p.nim)} · ${esc(p.program)}</span></div>
          ${p.checked_in ? '<span class="badge ok">Hadir</span>' : p.rsvp_status === 'attending' ? '<span class="badge wait">Konfirmasi</span>' : '<span class="badge dup">Belum konfirmasi</span>'}
        </button>`).join('') : '<p class="muted">Tidak ada yang cocok.</p>';
      return;
    }
    const recent = state.scans.slice(0, 15);
    box.innerHTML = recent.length ? recent.map((s) => `
      <div class="row"><div class="who"><strong>${esc(s.name || s.scan_code)}</strong>
      <span>${esc(s.nim || '')} ${new Date(s.scanned_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}</span></div>
      ${badgeFor(s)}</div>`).join('') : '<p class="muted">Arahkan kamera ke QR kartu konfirmasi mahasiswa.</p>';
  }

  // ---------- Camera + decoding ----------
  async function startCamera() {
    const video = $('video');
    $('cameraMsg').hidden = false;
    $('cameraMsg').textContent = 'Menyalakan kamera…';
    try {
      state.stream = await navigator.mediaDevices.getUserMedia({
        audio: false,
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
      });
    } catch (e) {
      $('cameraMsg').textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera, atau cari pakai NIM/nama di bawah.';
      return;
    }
    video.srcObject = state.stream;
    await video.play().catch(() => {});
    $('cameraMsg').hidden = true;
    setupTorch();
    requestWakeLock();

    if ('BarcodeDetector' in window) {
      try {
        const formats = await window.BarcodeDetector.getSupportedFormats();
        if (formats.includes('qr_code')) state.detector = new window.BarcodeDetector({ formats: ['qr_code'] });
      } catch (_) { state.detector = null; }
    }
    if (!state.detector && !state.worker) {
      state.worker = new Worker('qr-worker.js');
      state.worker.onmessage = (e) => { state.workerBusy = false; if (e.data) onCode(e.data); };
    }
    loop();
  }
  const grab = document.createElement('canvas');
  const grabCtx = grab.getContext('2d', { willReadFrequently: true });
  function loop() {
    if (!state.stream) return;
    const video = $('video');
    const next = () => setTimeout(() => requestAnimationFrame(loop), state.detector ? 90 : 140);
    if (state.paused || video.readyState < 2) { next(); return; }
    if (state.detector) {
      state.detector.detect(video).then((codes) => { if (codes[0]) onCode(codes[0].rawValue); }).catch(() => {}).finally(next);
      return;
    }
    if (!state.workerBusy) {
      // Centre square, downscaled: jsQR cost grows with pixels, the QR sits in the frame anyway.
      const side = Math.min(video.videoWidth, video.videoHeight);
      const size = Math.min(side, 640);
      grab.width = size; grab.height = size;
      grabCtx.drawImage(video, (video.videoWidth - side) / 2, (video.videoHeight - side) / 2, side, side, 0, 0, size, size);
      const img = grabCtx.getImageData(0, 0, size, size);
      state.workerBusy = true;
      state.worker.postMessage({ data: img.data.buffer, width: size, height: size }, [img.data.buffer]);
    }
    next();
  }
  function stopCamera() {
    if (state.stream) state.stream.getTracks().forEach((t) => t.stop());
    state.stream = null;
    if (state.wakeLock) { state.wakeLock.release().catch(() => {}); state.wakeLock = null; }
  }
  function setupTorch() {
    const track = state.stream && state.stream.getVideoTracks()[0];
    const caps = track && track.getCapabilities ? track.getCapabilities() : {};
    const btn = $('torchBtn');
    btn.hidden = !caps.torch;
    let on = false;
    btn.onclick = () => { on = !on; track.applyConstraints({ advanced: [{ torch: on }] }).catch(() => {}); };
  }
  async function requestWakeLock() {
    try { if ('wakeLock' in navigator) state.wakeLock = await navigator.wakeLock.request('screen'); } catch (_) { /* optional */ }
  }

  // ---------- Session / navigation ----------
  async function expireSession() {
    const wasPublic = state.token === PUBLIC_SCAN_TOKEN;
    const wasKey = !wasPublic && state.user && state.user.email === 'tanpa login';
    state.token = null;
    await kvDel('token');
    show('loginScreen');
    $('loginError').textContent = wasPublic
      ? 'Scan tanpa login sedang dimatikan di server. Masuk dengan akun admin/panitia; scan yang belum terkirim tetap aman di HP ini.'
      : wasKey
        ? 'Kunci scanner ditolak server. Buka ulang link khusus scanner dari admin; scan yang belum terkirim tetap aman di HP ini.'
        : 'Sesi berakhir. Masuk lagi; scan yang belum terkirim tetap aman di HP ini.';
  }
  async function loadEvents() {
    show('eventScreen');
    $('userLabel').textContent = state.user ? `${state.user.name} · ${state.user.email}` : '';
    const list = $('eventList');
    let events = await kvGet('events') || [];
    try {
      events = (await api('/events')).events;
      await kvSet('events', events);
      $('eventError').textContent = '';
    } catch (e) {
      if (e.status === 401) { await expireSession(); return; }
      $('eventError').textContent = events.length ? 'Offline: memakai daftar event tersimpan.' : e.message;
    }
    list.innerHTML = events.map((ev) => `
      <button class="event-item" type="button" data-id="${ev.id}">
        <strong>${esc(ev.name)}${ev.is_active ? '<span class="tag">Aktif</span>' : ''}</strong>
        <span class="muted">${esc(ev.event_date || '')} · ${ev.participant_count} mahasiswa</span>
      </button>`).join('');
    list.querySelectorAll('[data-id]').forEach((b) => b.addEventListener('click', () => openEvent(events.find((e) => e.id === Number(b.dataset.id)))));
  }
  async function openEvent(ev) {
    state.event = ev;
    await kvSet('eventId', ev.id);
    $('eventTitle').textContent = ev.name;
    state.roster = (await kvGet('roster:' + ev.id)) || [];
    indexRoster();
    state.scans = ((await scansFor(ev.id)) || []).sort((a, b) => b.scanned_at.localeCompare(a.scanned_at));
    show('scanScreen');
    renderStats(); renderResults();
    if (!state.roster.length) toast('Mengunduh data mahasiswa…', 4000);
    try {
      await downloadRoster();
      setOnline(true);
      toast(`Data siap: ${state.roster.length} mahasiswa. Bisa dipakai offline.`);
    } catch (e) {
      if (e.status === 401) { await expireSession(); return; }
      setOnline(false);
      toast(state.roster.length ? 'Offline: memakai data tersimpan.' : 'Butuh internet untuk unduh data mahasiswa pertama kali.', 4000);
    }
    renderStats(); renderResults();
    startCamera();
    sync({ withRoster: true });
  }

  // ---------- Wire up ----------
  $('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = new FormData(e.target);
    const btn = e.target.querySelector('button');
    btn.disabled = true; $('loginError').textContent = '';
    try {
      const data = await api('/login', { method: 'POST', body: { email: form.get('email'), password: form.get('password'), device_name: 'PWA ' + (navigator.userAgentData?.platform || navigator.platform || 'browser') } });
      state.token = data.token; state.user = data.user;
      await kvSet('token', data.token); await kvSet('user', data.user);
      e.target.reset();
      const lastEvent = await kvGet('eventId');
      const events = await kvGet('events');
      const ev = lastEvent && events && events.find((x) => x.id === lastEvent);
      ev ? openEvent(ev) : loadEvents();
    } catch (err) {
      $('loginError').textContent = err.message;
    } finally { btn.disabled = false; }
  });
  $('logoutBtn').addEventListener('click', async () => {
    const all = await tx('scans', 'readonly', (s) => s.getAll());
    const unsent = (all || []).filter((s) => !s.synced).length;
    if (unsent && !confirm(`${unsent} scan belum terkirim dan akan hilang kalau keluar. Tetap keluar?`)) return;
    api('/logout', { method: 'POST' }).catch(() => {});
    state.token = null;
    await Promise.all([kvDel('token'), kvDel('user'), kvDel('eventId'), scansClear()]);
    show('loginScreen');
  });
  $('backBtn').addEventListener('click', async () => {
    await kvDel('eventId');
    state.event = null;
    loadEvents();
  });
  $('netChip').addEventListener('click', () => { toast('Sinkron sekarang…', 1200); sync({ withRoster: true }); });
  $('resultClose').addEventListener('click', closeResult);
  $('result').addEventListener('click', (e) => { if (e.target === $('result')) closeResult(); });
  $('signClear').addEventListener('click', setupPad);
  $('signCancel').addEventListener('click', closeSign);
  $('signSave').addEventListener('click', () => {
    const code = signCode; const sig = signatureJpeg();
    $('signModal').hidden = true; signCode = null;
    handleCode(code, sig);
  });
  $('search').addEventListener('input', renderResults);
  // Enter = process the typed NIM or a code from a USB/Bluetooth scanner (keyboard wedge).
  $('search').addEventListener('keydown', (e) => {
    if (e.key !== 'Enter') return;
    const value = $('search').value.trim();
    if (!/^(YFT\|.+|[0-9]{6,20})$/.test(value)) return;
    e.preventDefault();
    $('search').value = '';
    state.lastCode = ''; handleCode(value);
    renderResults();
  });
  $('results').addEventListener('click', (e) => {
    const row = e.target.closest('[data-nim]');
    if (!row) return;
    $('search').value = ''; $('search').blur();
    state.lastCode = ''; handleCode(row.dataset.nim);
    renderResults();
  });

  window.addEventListener('online', () => { setOnline(true); sync({ withRoster: true }); });
  window.addEventListener('offline', () => setOnline(false));
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { stopCamera(); return; }
    if (!$('scanScreen').hidden) { startCamera(); sync({ withRoster: true }); }
  });
  setInterval(async () => {
    if (!state.event || document.hidden) return;
    await sync({ withRoster: true });
    // Students added mid-event show up without reopening the event.
    const fetchedAt = (await kvGet('rosterAt:' + state.event.id)) || 0;
    if (state.online && Date.now() - fetchedAt > ROSTER_REFRESH_MS) {
      downloadRoster().then(() => { renderStats(); renderResults(); }).catch(() => {});
    }
  }, SYNC_EVERY_MS);

  if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(() => {});

  // Link khusus panitia: /scan/#k=<MOBILE_SCANNER_KEY>. Kunci disimpan di HP ini lalu dihapus dari alamat,
  // sehingga panitia tidak perlu login dan kunci tidak tertanam di file publik.
  function scannerKeyFromUrl() {
    const fromHash = new URLSearchParams(location.hash.replace(/^#/, '')).get('k');
    const fromQuery = new URLSearchParams(location.search).get('k');
    const key = (fromHash || fromQuery || '').trim();
    if (fromHash || fromQuery) history.replaceState(null, '', location.pathname);
    return key;
  }
  async function useScannerKey(key) {
    state.token = key;
    state.user = { name: 'Panitia scanner', email: 'tanpa login' };
    await kvSet('token', key); await kvSet('user', state.user);
  }

  (async function boot() {
    const linkKey = scannerKeyFromUrl();
    if (linkKey) await useScannerKey(linkKey);
    state.token = await kvGet('token');
    state.user = await kvGet('user');
    if (!state.token) {
      // Tanpa sesi tersimpan: pakai mode tanpa login (hanya di memori, tidak disimpan).
      // Bila server menolak, expireSession() menampilkan form login cadangan.
      state.token = PUBLIC_SCAN_TOKEN;
      state.user = { name: 'Panitia scanner', email: 'scan tanpa login' };
    }
    const lastEvent = await kvGet('eventId');
    const events = (await kvGet('events')) || [];
    const ev = events.find((x) => x.id === lastEvent);
    ev ? openEvent(ev) : loadEvents();
  })();
})();
