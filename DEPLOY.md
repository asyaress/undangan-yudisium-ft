# Deploy via GitHub → SSH

Repo: https://github.com/asyaress/undangan-yudisium-ft  
Periode aktif lokal: **Yudisium Tahun 2026 Angkatan 84 Periode 4** (`slug: yudisium-tahun-2026-angkatan-84-periode-4`)

## 1) GitHub (sudah siap di `main`)

```bash
git pull origin main
```

Kode admin UX, simulasi mahasiswa, dan skrip rekaman ikut di branch `main`.

## 2) Di server (SSH)

```bash
cd /path/ke/undangan-yudisium   # sesuaikan path production
git fetch origin
git checkout main
git pull origin main

composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

Restart PHP-FPM / queue worker jika dipakai:

```bash
sudo systemctl reload php8.2-fpm   # sesuaikan versi
# php artisan queue:restart
```

## 3) Data periode terbaru

Data peserta/tamu **tidak** ikut di GitHub (ada di database). Setelah pull kode:

- Pastikan period **Angkatan 84 Periode 4** aktif di admin, **atau**
- Import dump DB dari lokal ke server (sekali), lalu set period aktif.

Export contoh (lokal):

```bash
# contoh mysqldump — sesuaikan kredensial .env
mysqldump -u USER -p DB_NAME > yudisium-periode4.sql
```

Import di server:

```bash
mysql -u USER -p DB_NAME < yudisium-periode4.sql
```

## 4) Cek cepat setelah deploy

- Admin login
- Event aktif = Periode 4
- Gate mahasiswa: `/?event=yudisium-tahun-2026-angkatan-84-periode-4&to=yudisiawan`
- Check-in scanner / manual
