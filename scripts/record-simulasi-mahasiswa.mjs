/**
 * Simulasi mahasiswa — mockup HP, pacing santai, caption detail, 1080p sandbox.
 */
import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { execFileSync } from 'child_process';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(__dirname, '..');
const outDir = path.join(root, 'public', 'simulasi-mahasiswa', 'video-raw');
const base = process.env.APP_URL || 'http://127.0.0.1:8000';
const data = JSON.parse(fs.readFileSync(path.join(root, 'public', 'simulasi-mahasiswa', 'data.json'), 'utf8'));

fs.mkdirSync(outDir, { recursive: true });
for (const f of fs.readdirSync(outDir)) {
  fs.rmSync(path.join(outDir, f), { force: true, recursive: true });
}

async function hold(page, ms = 1600) {
  await page.waitForTimeout(ms);
}

async function caption(page, title, detail = '', step = null) {
  await page.evaluate(({ title, detail, step }) => {
    window.simStage?.setCaption(title, detail, step);
  }, { title, detail, step });
}

async function appFrame(page) {
  const handle = await page.waitForSelector('#appFrame', { timeout: 20000 });
  const frame = await handle.contentFrame();
  if (!frame) throw new Error('Iframe HP mahasiswa tidak siap');
  return frame;
}

async function softScroll(frame, page, selector, { block = 'center', ms = 1100 } = {}) {
  await frame.evaluate(async ({ selector, block, ms }) => {
    const el = document.querySelector(selector);
    if (!el) return;
    const scroller = document.scrollingElement || document.documentElement;
    const rect = el.getBoundingClientRect();
    const current = scroller.scrollTop;
    let targetTop = current + rect.top;
    if (block === 'center') targetTop = current + rect.top - (window.innerHeight / 2 - rect.height / 2);
    if (block === 'start') targetTop = current + rect.top - 28;
    targetTop = Math.max(0, targetTop);
    const dist = targetTop - current;
    if (Math.abs(dist) < 6) return;
    const t0 = performance.now();
    await new Promise((resolve) => {
      const tick = (now) => {
        const p = Math.min(1, (now - t0) / ms);
        // smootherstep
        const eased = p * p * p * (p * (p * 6 - 15) + 10);
        scroller.scrollTop = current + dist * eased;
        if (p < 1) requestAnimationFrame(tick);
        else resolve();
      };
      requestAnimationFrame(tick);
    });
  }, { selector, block, ms });
  await page.waitForTimeout(220);
}

async function typeSlow(locator, text, page, perChar = 90) {
  await locator.click({ force: true });
  await locator.fill('');
  for (const ch of text) {
    await locator.type(ch, { delay: perChar });
  }
  await page.waitForTimeout(250);
}

async function dismissGuides(frame, page) {
  await page.keyboard.press('Escape').catch(() => {});
  for (const name of ['Selesai', 'Tutup', 'Mengerti', 'OK']) {
    const btn = frame.getByRole('button', { name });
    if (await btn.first().isVisible().catch(() => false)) {
      await btn.first().click({ force: true }).catch(() => {});
      await page.waitForTimeout(220);
    }
  }
  await frame.evaluate(() => {
    document.querySelectorAll('.modal.show, [role="dialog"]').forEach((el) => {
      el.style.display = 'none';
      el.classList.remove('show');
    });
    document.querySelectorAll('.modal-backdrop').forEach((el) => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
  });
}

async function ensureFormalOpen(frame) {
  await frame.evaluate(() => {
    const stage = document.getElementById('formalPreviewStage');
    if (stage) {
      stage.classList.add('is-open');
      stage.style.visibility = 'visible';
      stage.style.opacity = '1';
      stage.style.pointerEvents = 'auto';
    }
    document.documentElement.classList.remove('app-booting');
    document.documentElement.style.scrollBehavior = 'smooth';
  });
}

async function pinQrCard(frame) {
  await frame.evaluate(() => {
    const card = document.querySelector('[data-student-qr-card], #letterStudentQr');
    if (!card) return;
    const y = Math.max(0, window.scrollY + card.getBoundingClientRect().top - 40);
    window.scrollTo({ top: y, behavior: 'instant' in window ? 'instant' : 'auto' });
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    let n = card.parentElement;
    while (n && n !== document.body) {
      [...n.children].forEach((sib) => {
        if (sib === card || sib.contains(card)) return;
        if (sib.getBoundingClientRect().top > card.getBoundingClientRect().bottom - 8) {
          sib.style.transition = 'opacity .5s ease';
          sib.style.opacity = '0';
          sib.style.pointerEvents = 'none';
        }
      });
      n = n.parentElement;
    }
  });
}

async function drawSignatureVisible(frame, page) {
  const canvas = frame.locator('#playground-participant-signature');
  await canvas.waitFor({ state: 'visible', timeout: 15000 });
  await softScroll(frame, page, '#playground-participant-signature', { block: 'center', ms: 1100 });
  await page.waitForTimeout(400);

  await frame.evaluate(async () => {
    const c = document.querySelector('#playground-participant-signature');
    if (!c) return;
    const ctx = c.getContext('2d');
    const w = c.width || Math.max(1, Math.floor(c.getBoundingClientRect().width));
    const h = c.height || Math.max(1, Math.floor(c.getBoundingClientRect().height));
    if (c.width !== w || c.height !== h) {
      c.width = w;
      c.height = h;
    }
    ctx.clearRect(0, 0, w, h);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = Math.max(4, Math.round(h * 0.07));
    const pts = [
      [0.10, 0.58], [0.18, 0.34], [0.28, 0.70], [0.40, 0.40],
      [0.52, 0.62], [0.64, 0.36], [0.76, 0.55], [0.88, 0.42],
    ];
    ctx.beginPath();
    ctx.moveTo(pts[0][0] * w, pts[0][1] * h);
    for (let i = 1; i < pts.length; i++) {
      const [x, y] = pts[i];
      ctx.lineTo(x * w, y * h);
      ctx.stroke();
      await new Promise((r) => setTimeout(r, 95));
      ctx.beginPath();
      ctx.moveTo(x * w, y * h);
    }
    ctx.beginPath();
    ctx.arc(0.90 * w, 0.48 * h, Math.max(2, h * 0.035), 0, Math.PI * 2);
    ctx.fillStyle = '#0f172a';
    ctx.fill();
  });

  const box = await canvas.boundingBox();
  if (box) {
    const points = [
      [0.10, 0.58], [0.18, 0.34], [0.28, 0.70], [0.40, 0.40],
      [0.52, 0.62], [0.64, 0.36], [0.76, 0.55], [0.88, 0.42],
    ];
    const toXY = ([px, py]) => [box.x + box.width * px, box.y + box.height * py];
    const [x0, y0] = toXY(points[0]);
    await page.mouse.move(x0, y0);
    await page.mouse.down();
    for (const p of points.slice(1)) {
      const [x, y] = toXY(p);
      await page.mouse.move(x, y, { steps: 12 });
      await page.waitForTimeout(35);
    }
    await page.mouse.up();
  }

  await frame.evaluate(() => {
    const canvas = document.querySelector('#playground-participant-signature');
    const input = document.querySelector('#playgroundParticipantRsvpForm [data-playground-signature-input]');
    const drawn = document.querySelector('#playgroundParticipantRsvpForm [data-playground-signature-drawn]');
    const field = document.querySelector('#playgroundParticipantRsvpForm [data-playground-signature-field]');
    if (field) {
      field.hidden = false;
      field.classList.add('is-drawn');
      field.style.display = '';
    }
    if (canvas && input) {
      try { input.value = canvas.toDataURL('image/png'); } catch (_) {}
    }
    if (drawn) drawn.value = '1';
  });
  await page.waitForTimeout(1600);
}

async function spotlightSaveBarcode(frame) {
  await frame.evaluate(() => {
    document.getElementById('sim-save-overlay')?.remove();
    const btn = document.querySelector('[data-download-qr-card], .student-qr-download');
    if (btn) {
      btn.style.transition = 'box-shadow .35s ease, outline .35s ease';
      btn.style.outline = '3px solid #ea580c';
      btn.style.outlineOffset = '6px';
      btn.style.borderRadius = '12px';
      btn.style.boxShadow = '0 0 0 12px rgba(234,88,12,.22)';
      btn.scrollIntoView({ block: 'center' });
    }
    const tag = document.createElement('div');
    tag.id = 'sim-save-overlay';
    tag.style.cssText = [
      'position:fixed', 'left:12px', 'right:12px', 'top:64px', 'z-index:2147483646',
      'background:#ea580c', 'color:#fff', 'padding:14px 14px', 'border-radius:14px',
      'font:800 15px/1.35 Segoe UI,sans-serif', 'text-align:center',
      'box-shadow:0 14px 30px rgba(234,88,12,.4)', 'pointer-events:none',
      'animation: none',
    ].join(';');
    tag.innerHTML = 'WAJIB · Simpan barcode dulu<br><span style="font-weight:600;font-size:12px;opacity:.95">Tekan Unduh PNG → simpan di galeri HP sebelum hari-H</span>';
    document.body.appendChild(tag);
  });
}

async function clearSaveSpotlight(frame) {
  await frame.evaluate(() => {
    document.getElementById('sim-save-overlay')?.remove();
    const btn = document.querySelector('[data-download-qr-card], .student-qr-download');
    if (btn) {
      btn.style.outline = '';
      btn.style.outlineOffset = '';
      btn.style.boxShadow = '';
    }
  });
}

const browser = await chromium.launch({
  headless: true,
  args: ['--disable-dev-shm-usage', '--font-render-hinting=none'],
});
const context = await browser.newContext({
  viewport: { width: 1920, height: 1080 },
  deviceScaleFactor: 2,
  recordVideo: { dir: outDir, size: { width: 1920, height: 1080 } },
  acceptDownloads: true,
  locale: 'id-ID',
  isMobile: false,
  colorScheme: 'light',
});
const page = await context.newPage();
let fatal = null;

const gateUrl = `${base}/?event=${encodeURIComponent(data.period_slug)}&to=yudisiawan`;
const stageUrl = `${base}/simulasi-mahasiswa/phone-stage.html?url=${encodeURIComponent(gateUrl)}`;

try {
  await page.goto(stageUrl, { waitUntil: 'domcontentloaded' });
  await page.evaluate(() => {
    const stage = document.getElementById('stage');
    if (!stage) return;
    document.body.style.display = 'grid';
    document.body.style.placeItems = 'center';
    document.body.style.width = '1920px';
    document.body.style.height = '1080px';
    stage.style.transformOrigin = 'center center';
    stage.style.transform = 'scale(1.32)';
  });

  let frame = await appFrame(page);
  await frame.waitForLoadState('domcontentloaded');
  await hold(page, 800);

  await caption(page, '1 · Buka undangan di HP mahasiswa', 'Mahasiswa menerima link undangan yudisium, lalu membuka di handphone.', 1);
  await hold(page, 2600);
  await frame.getByRole('button', { name: 'Buka Undangan' }).first().click();
  await hold(page, 700);

  await caption(page, '2 · Verifikasi NIM', `Ketik NIM ${data.nim} agar sistem membuka undangan pribadi.`, 2);
  await hold(page, 1400);
  const nimInput = frame.getByLabel('NIM Mahasiswa').or(frame.locator('input[name="nim"]')).first();
  await nimInput.waitFor({ state: 'visible', timeout: 12000 });
  await typeSlow(nimInput, data.nim, page, 85);
  await hold(page, 1000);
  await frame.getByRole('button', { name: 'Buka Undangan' }).last().click();

  await page.waitForFunction(() => {
    const f = document.querySelector('#appFrame');
    try { return f?.contentWindow?.location?.href?.includes('ref='); } catch { return false; }
  }, null, { timeout: 25000 }).catch(() => {});
  await hold(page, 1000);
  frame = await appFrame(page);
  await ensureFormalOpen(frame);
  await dismissGuides(frame, page);

  await caption(page, '3 · Undangan formal terbuka', 'Mahasiswa membaca undangan, lalu mengisi konfirmasi kehadiran.', 3);
  await hold(page, 2400);

  await softScroll(frame, page, '#letterRsvp', { block: 'start', ms: 1200 });
  await caption(page, '3 · Pilih status kehadiran', 'Pilih “Bersedia Hadir”, lalu bubuhkan tanda tangan digital.', 3);
  await hold(page, 1800);

  await frame.locator('#letterRsvp label').filter({ hasText: 'Bersedia Hadir' }).first().click({ force: true });
  await frame.evaluate(() => {
    const form = document.querySelector('#playgroundParticipantRsvpForm');
    const attending = form?.querySelector('input[name="attendance"][value="attending"]');
    if (attending) {
      attending.checked = true;
      attending.dispatchEvent(new Event('change', { bubbles: true }));
    }
    const field = form?.querySelector('[data-playground-signature-field]');
    if (field) {
      field.hidden = false;
      field.style.display = '';
    }
  });
  await hold(page, 900);

  await caption(page, '3 · Tanda tangan (TTD)', 'Goresan di pad TTD menjadi bukti konfirmasi kehadiran.', 3);
  await drawSignatureVisible(frame, page);

  await caption(page, '3 · Simpan konfirmasi', 'Setelah TTD, tekan Simpan Konfirmasi. Sistem akan menerbitkan barcode.', 3);
  await hold(page, 1800);
  await softScroll(frame, page, '#playgroundParticipantRsvpForm button.playground-submit', { block: 'center', ms: 800 });

  const submitBtn = frame.locator('#playgroundParticipantRsvpForm button.playground-submit');
  try {
    await submitBtn.click({ force: true, timeout: 5000 });
  } catch (_) {
    const payload = await frame.evaluate(() => {
      const form = document.querySelector('#playgroundParticipantRsvpForm');
      const input = form.querySelector('[data-playground-signature-input]');
      const canvas = form.querySelector('#playground-participant-signature');
      if (canvas && input && !input.value) input.value = canvas.toDataURL('image/png');
      const fd = new FormData(form);
      fd.set('attendance', 'attending');
      fd.set('signature_drawn', '1');
      const body = {};
      for (const [k, v] of fd.entries()) body[k] = v;
      return { action: form.action, body };
    });
    await page.request.post(payload.action, { form: payload.body, maxRedirects: 5 });
  }

  await hold(page, 900);
  await page.evaluate(async () => { await window.simStage.dimFrame(true); });
  const qrUrl = `${base}/?event=${encodeURIComponent(data.period_slug)}&to=yudisiawan&ref=${encodeURIComponent(data.token)}#letterStudentQr`;
  await frame.evaluate((url) => { location.replace(url); }, qrUrl);
  await hold(page, 800);
  frame = await appFrame(page);
  await ensureFormalOpen(frame);
  await dismissGuides(frame, page);
  await page.evaluate(async () => { await window.simStage.dimFrame(false); });

  await softScroll(frame, page, '[data-student-qr-card], #letterStudentQr', { block: 'center', ms: 900 });
  await pinQrCard(frame);

  await caption(page, '4 · Barcode / QR terbit', 'Ini tiket masuk mahasiswa. Bukan link web, melainkan kode untuk dipindai petugas.', 4);
  await hold(page, 2800);

  await caption(page, '4 · WAJIB simpan barcode', 'Tekan Unduh PNG dan simpan ke galeri HP sebelum hari-H.', 4);
  await spotlightSaveBarcode(frame);
  await hold(page, 3000);

  const downloadBtn = frame.locator('[data-download-qr-card], .student-qr-download').first();
  if (await downloadBtn.count()) {
    try {
      const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: 4000 }).catch(() => null),
        downloadBtn.click({ force: true }),
      ]);
      if (download) {
        await download.saveAs(path.join(root, 'public', 'simulasi-mahasiswa', 'barcode-alya.png')).catch(() => {});
      }
    } catch (_) {
      await downloadBtn.click({ force: true }).catch(() => {});
    }
  }
  await clearSaveSpotlight(frame);
  await frame.evaluate(() => {
    const t = document.createElement('div');
    t.style.cssText = 'position:fixed;top:72px;left:12px;right:12px;z-index:2147483647;background:#047857;color:#fff;padding:13px;border-radius:14px;font:700 14px/1.35 Segoe UI,sans-serif;text-align:center;box-shadow:0 12px 28px rgba(4,120,87,.35)';
    t.textContent = '✓ Barcode tersimpan di HP — bawa ke meja registrasi';
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  });
  await hold(page, 2600);

  const qrDataUrl = await frame.evaluate(() => {
    const canvas = document.querySelector('.student-qr-canvas, [data-student-qr-card] canvas');
    if (canvas) {
      try { return canvas.toDataURL('image/png'); } catch (_) {}
    }
    const c = document.createElement('canvas');
    c.width = 220; c.height = 220;
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, 220, 220);
    ctx.fillStyle = '#111';
    for (let y = 0; y < 11; y++) {
      for (let x = 0; x < 11; x++) {
        if ((x + y) % 2 === 0) ctx.fillRect(18 + x * 16, 18 + y * 16, 14, 14);
      }
    }
    return c.toDataURL('image/png');
  });

  await caption(page, '5 · Tunjukkan barcode ke petugas', 'Di meja registrasi, mahasiswa membuka PNG barcode di HP.', 5);
  await hold(page, 1800);
  await page.evaluate(async () => { await window.simStage.showOfficer(); });
  await caption(page, '5 · Petugas scan dengan mobile apps', 'Barcode ditransfer ke scanner, lalu sistem mem-parsing payload.', 5);
  await hold(page, 900);
  await page.evaluate(async ({ qrDataUrl, payload, meta }) => {
    await window.simStage.transferAndParse(qrDataUrl, payload, meta);
  }, {
    qrDataUrl,
    payload: data.qr,
    meta: {
      period_id: data.period_id,
      name: data.name,
      nim: data.nim,
    },
  });

  try {
    execFileSync('php', ['artisan', 'simulasi:mahasiswa', '--stop-after=checkin'], {
      cwd: root,
      stdio: 'ignore',
      timeout: 30000,
    });
  } catch (_) {}

  await page.evaluate((name) => window.simStage.showEnd(name), data.name);
  await hold(page, 3600);
} catch (err) {
  fatal = err;
  await caption(page, 'Error rekaman', String(err.message || err)).catch(() => {});
  await hold(page, 1200).catch(() => {});
} finally {
  await context.close();
  await browser.close();
}

const videos = fs.readdirSync(outDir).filter((f) => f.endsWith('.webm'));
if (!videos.length) {
  console.error('No video recorded');
  process.exit(1);
}
const src = path.join(outDir, videos[0]);
const destWebm = path.join(root, 'public', 'simulasi-mahasiswa', 'simulasi-mahasiswa-e2e.webm');
fs.copyFileSync(src, destWebm);
console.log(JSON.stringify({ webm: destWebm, raw: src, qr: data.qr, nim: data.nim, ok: !fatal }, null, 2));
if (fatal) {
  console.error(fatal);
  process.exit(1);
}
