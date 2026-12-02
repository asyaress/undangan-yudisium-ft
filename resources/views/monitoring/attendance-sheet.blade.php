<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Hadir Yudisiawan - {{ $period->name }}</title>
  <style>
    @page { size: A4 landscape; margin: 10mm 8mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e5e7eb; color: #000; font-family: "Bell MT", "Times New Roman", Times, serif; }

    .toolbar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; padding: 12px 16px; background: #fff; border-bottom: 1px solid #d1d5db; font-family: Arial, sans-serif; font-size: 13px; }
    .toolbar label { display: grid; gap: 4px; color: #374151; font-weight: 600; }
    .toolbar input, .toolbar select { min-width: 220px; padding: 7px 9px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; font-weight: 400; }
    .toolbar button, .toolbar a { padding: 8px 14px; border: 1px solid #0f766e; border-radius: 6px; background: #fff; color: #0f766e; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
    .toolbar .primary { background: #0f766e; color: #fff; }
    .toolbar .hint { flex-basis: 100%; color: #6b7280; font-weight: 400; }

    .sheet { width: 281mm; min-height: 190mm; margin: 16px auto; padding: 6mm 4mm; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.15); page-break-after: always; break-after: page; }
    .sheet:last-of-type { page-break-after: auto; break-after: auto; }
    .title { margin: 0; text-align: center; font-size: 16pt; font-weight: 700; line-height: 1.3; text-transform: uppercase; }
    .title.prodi { margin: 2mm 0 5mm; }

    table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 12pt; }
    thead { display: table-header-group; }
    th, td { border: 1.5px solid #000; padding: 2px 6px; vertical-align: middle; }
    th { font-size: 13pt; font-weight: 700; text-align: center; height: 11mm; }
    tbody tr { height: 11.2mm; page-break-inside: avoid; break-inside: avoid; }
    td.center { text-align: center; }
    td.sign { padding: 0; }
    .sign-cell { display: grid; grid-template-columns: 1fr 1fr; height: 11mm; }
    .sign-half { position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 0.5mm 1mm 0.5mm 5mm; }
    .sign-half + .sign-half { border-left: 1px dashed #9ca3af; }
    .sign-half .num { position: absolute; top: 2px; left: 4px; font-size: 10pt; }
    .sign-half img { display: block; width: 100%; height: 10mm; object-fit: contain; }

    /* Belum check-in: kuning di sepanjang baris (ikut tercetak). */
    tr.not-checked-in td { background: #fff176; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    /* Konfirmasi berhalangan dan memang tidak check-in: merah. */
    tr.declined td { background: #fca5a5; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .legend.red { background: #fca5a5; border-color: #b91c1c; margin-left: 10px; }
    .toolbar .check { display: flex; align-items: center; gap: 6px; padding-bottom: 8px; }
    .toolbar .check input { min-width: 0; }
    .legend { display: inline-block; width: 14px; height: 14px; margin-right: 4px; vertical-align: -2px; background: #fff176; border: 1px solid #ca8a04; }

    .summary { width: auto; table-layout: auto; margin: 4mm 0 0 auto; font-size: 12pt; break-inside: avoid; page-break-inside: avoid; }
    .summary td { height: 8mm; padding: 2px 10px; }
    .summary td:first-child { font-weight: 700; }
    .summary td:last-child { text-align: center; min-width: 22mm; }

    .recap { width: 75%; margin: 0 auto; }
    .recap td, .recap th { height: 9mm; }
    .recap .total td { font-weight: 700; }

    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
    }
  </style>
</head>
<body>
  <form class="toolbar" method="get">
    <input type="hidden" name="period_id" value="{{ $period->id }}">
    <label>Judul baris 2
      <input name="judul" value="{{ $heading }}">
    </label>
    <label>Tanggal
      <input name="tanggal" value="{{ $dateLine }}">
    </label>
    <label>Program studi
      <select name="prodi">
        <option value="">Semua prodi</option>
        @foreach ($studyPrograms as $program)
          <option value="{{ $program->id }}" @selected($selectedProdi === $program->id)>{{ $program->name }}</option>
        @endforeach
      </select>
    </label>
    <input type="hidden" name="kuning" value="0">
    <label class="check"><input type="checkbox" name="kuning" value="1" @checked($highlightMissing) onchange="this.form.submit()"> <span>Tandai warna: <span class="legend"></span>belum check-in ({{ $missingCount }}) <span class="legend red"></span>berhalangan ({{ $declinedCount }})</span></label>
    <button type="submit">Terapkan</button>
    <button type="button" class="primary" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="{{ route('monitoring.mahasiswa') }}">Kembali</a>
    <span class="hint">Klik "Cetak / Simpan PDF", lalu pilih tujuan <strong>Save as PDF</strong> (A4 landscape). Satu prodi satu halaman; tanda tangan diambil dari konfirmasi kehadiran dan hanya tampil untuk mahasiswa yang sudah check-in.</span>
  </form>

  @forelse ($sections as $section)
    <section class="sheet">
      <p class="title">Daftar Hadir Yudisiawan/I</p>
      <p class="title">{{ $heading }}</p>
      @if ($dateLine !== '')
        <p class="title">{{ $dateLine }}</p>
      @endif
      <p class="title prodi">{{ $section['name'] }}</p>

      <table>
        <colgroup>
          <col style="width:5%">
          <col style="width:25%">
          <col style="width:11%">
          <col style="width:18%">
          <col style="width:6%">
          <col style="width:14%">
          <col style="width:21%">
        </colgroup>
        <thead>
          <tr>
            <th>NO</th>
            <th>NAMA</th>
            <th>NIM</th>
            <th>PROGRAM STUDI</th>
            <th>IPK</th>
            <th>PREDIKAT</th>
            <th>TANDA TANGAN</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($section['participants'] as $row)
            @php $isLeft = $loop->iteration % 2 === 1; @endphp
            <tr class="{{ $highlightMissing && ! $row['checked_in'] ? ($row['declined'] ? 'declined' : 'not-checked-in') : '' }}">
              <td class="center">{{ $loop->iteration }}</td>
              <td>{{ $row['name'] }}</td>
              <td class="center">{{ $row['nim'] }}</td>
              <td>{{ $row['program'] }}</td>
              <td class="center">{{ $row['gpa'] }}</td>
              <td>{{ $row['predicate'] }}</td>
              <td class="sign">
                <div class="sign-cell">
                  <div class="sign-half">
                    @if ($isLeft)
                      <span class="num">{{ $loop->iteration }}</span>
                      @if ($row['signature'])<img src="{{ $row['signature'] }}" alt="Tanda tangan {{ $row['name'] }}">@endif
                    @endif
                  </div>
                  <div class="sign-half">
                    @unless ($isLeft)
                      <span class="num">{{ $loop->iteration }}</span>
                      @if ($row['signature'])<img src="{{ $row['signature'] }}" alt="Tanda tangan {{ $row['name'] }}">@endif
                    @endunless
                  </div>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>

      <table class="summary">
        <tr><td>Jumlah peserta</td><td>{{ $section['participants']->count() }}</td></tr>
        <tr><td>Hadir</td><td>{{ $section['present'] }}</td></tr>
        <tr><td>Tidak hadir{{ $section['absentDeclined'] ? ' (berhalangan: '.$section['absentDeclined'].')' : '' }}</td><td>{{ $section['absent'] }}</td></tr>
      </table>
    </section>
  @empty
    <section class="sheet"><p class="title">Belum ada data mahasiswa untuk periode ini.</p></section>
  @endforelse

  <script>
    // Signatures are saved with the whole drawing pad, so the strokes sit in a lot of white space.
    // Crop each one to its ink before printing so it fills the box.
    (function () {
      function trim(img) {
        try {
          var w = img.naturalWidth, h = img.naturalHeight;
          if (!w || !h) return;
          var c = document.createElement('canvas'); c.width = w; c.height = h;
          var ctx = c.getContext('2d');
          ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); ctx.drawImage(img, 0, 0);
          var px = ctx.getImageData(0, 0, w, h).data;
          var top = h, left = w, right = -1, bottom = -1;
          for (var y = 0; y < h; y++) {
            for (var x = 0; x < w; x++) {
              var i = (y * w + x) * 4;
              if (px[i] < 200 || px[i + 1] < 200 || px[i + 2] < 200) {
                if (x < left) left = x; if (x > right) right = x;
                if (y < top) top = y; if (y > bottom) bottom = y;
              }
            }
          }
          if (right < 0) return;
          var pad = Math.round(Math.max(right - left, bottom - top) * 0.04) + 2;
          left = Math.max(0, left - pad); top = Math.max(0, top - pad);
          right = Math.min(w - 1, right + pad); bottom = Math.min(h - 1, bottom + pad);
          var out = document.createElement('canvas');
          out.width = right - left + 1; out.height = bottom - top + 1;
          out.getContext('2d').drawImage(c, left, top, out.width, out.height, 0, 0, out.width, out.height);
          img.src = out.toDataURL('image/png');
        } catch (e) { /* keep the original image */ }
      }
      document.querySelectorAll('.sign-half img').forEach(function (img) {
        if (img.dataset.trimmed) return;
        img.dataset.trimmed = '1';
        if (img.complete) trim(img); else img.addEventListener('load', function () { trim(img); }, { once: true });
      });
    })();
  </script>

  @if ($sections->count() > 1)
    <section class="sheet">
      <p class="title">Daftar Hadir Yudisium</p>
      <p class="title">{{ $heading }}</p>
      @if ($dateLine !== '')
        <p class="title prodi">{{ $dateLine }}</p>
      @endif
      <table class="recap">
        <thead>
          <tr><th style="width:9%">NO</th><th>PROGRAM STUDI</th><th style="width:14%">JUMLAH</th><th style="width:14%">HADIR</th><th style="width:16%">TIDAK HADIR</th></tr>
        </thead>
        <tbody>
          @foreach ($sections as $section)
            <tr>
              <td class="center">{{ $loop->iteration }}</td>
              <td>{{ $section['name'] }}</td>
              <td class="center">{{ $section['participants']->count() }}</td>
              <td class="center">{{ $section['present'] }}</td>
              <td class="center">{{ $section['absent'] }}</td>
            </tr>
          @endforeach
          <tr class="total">
            <td colspan="2" class="center">TOTAL</td>
            <td class="center">{{ $sections->sum(fn ($section) => $section['participants']->count()) }}</td>
            <td class="center">{{ $sections->sum('present') }}</td>
            <td class="center">{{ $sections->sum('absent') }}</td>
          </tr>
        </tbody>
      </table>
    </section>
  @endif
</body>
</html>
