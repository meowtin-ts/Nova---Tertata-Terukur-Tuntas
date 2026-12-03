# Panduan Deploy Nova: Supabase (PostgreSQL + Storage) & Vercel / Alternatif

## 1. Migrasi Database Lokal (SQLite/MySQL) ke Supabase PostgreSQL
1. Buat project di Supabase dan catat dua connection string:
   - **Direct Connection** (port `5432`, host `db.<project-ref>.supabase.co`) untuk `php artisan migrate`.
   - **Transaction / Session Pooler** (port `6543` / `5432`, host `aws-0-<region>.pooler.supabase.com`) untuk runtime serverless.
2. Atur `.env` (lokal) atau Environment Variables (hosting) tanpa menyimpan kredensial di Git:
   - `DB_CONNECTION=pgsql`
   - `DB_SSLMODE=require`
   - Bila memakai Transaction Pooler (port `6543`), aktifkan `DB_PGSQL_EMULATE_PREPARES=true`.
3. Jalankan migrasi & seeder pada database Supabase kosong:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```
4. **Memindahkan data lama (bila ada dari SQLite/MySQL)**:
   - Ekspor dari SQLite/MySQL dengan format INSERT kompatibel PostgreSQL (atau gunakan `pgloader`):
     ```bash
     pgloader mysql://user:pass@localhost/nova postgresql://postgres:<pass>@db.<project-ref>.supabase.co:5432/postgres?sslmode=require
     ```
   - Setelah impor manual, sinkronkan sequence `id` di PostgreSQL agar `INSERT` baru tidak bentrok:
     ```sql
     SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE(MAX(id), 1)) FROM users;
     SELECT setval(pg_get_serial_sequence('clients', 'id'), COALESCE(MAX(id), 1)) FROM clients;
     SELECT setval(pg_get_serial_sequence('projects', 'id'), COALESCE(MAX(id), 1)) FROM projects;
     SELECT setval(pg_get_serial_sequence('project_tasks', 'id'), COALESCE(MAX(id), 1)) FROM project_tasks;
     SELECT setval(pg_get_serial_sequence('project_documents', 'id'), COALESCE(MAX(id), 1)) FROM project_documents;
     SELECT setval(pg_get_serial_sequence('minutes_of_meetings', 'id'), COALESCE(MAX(id), 1)) FROM minutes_of_meetings;
     SELECT setval(pg_get_serial_sequence('notifications', 'id'), COALESCE(MAX(id), 1)) FROM notifications;
     SELECT setval(pg_get_serial_sequence('audio_tracks', 'id'), COALESCE(MAX(id), 1)) FROM audio_tracks;
     ```

## 2. Supabase Storage (S3-Compatible)
Disk serverless bersifat sementara/read-only. Nova memakai `App\Support\MediaStorage` (`NOVA_MEDIA_DISK=s3`) untuk foto profil, banner, dokumen project, lampiran MoM, dan upload musik MP3:
1. Buat bucket publik/privat `nova-media` di Supabase Storage dan buat **S3 Access Key** di *Project Settings → Storage*.
2. Install driver S3 Flysystem bila belum terpasang (`composer require league/flysystem-aws-s3-v3`).
3. Set environment variables:
   - `NOVA_MEDIA_DISK=s3`
   - `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET=nova-media`
   - `AWS_ENDPOINT=https://<project-ref>.storage.supabase.co/storage/v1/s3`
   - `AWS_USE_PATH_STYLE_ENDPOINT=true`

## 3. Deploy ke Vercel (`vercel.json` + `api/index.php`)
- Driver serverless sudah diarahkan ke database (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `LOG_CHANNEL=stderr`), dan `api/index.php` mengarahkan cache view/config/routes Laravel ke `/tmp`.
- Set `APP_KEY` (dari `php artisan key:generate --show`), `APP_URL` (URL produksi HTTPS), `SESSION_SECURE_COOKIE=true`, serta kredensial `DB_*` & `AWS_*` di *Vercel Project Settings → Environment Variables*.

## 4. Batasan Vercel PHP & Alternatif yang Disarankan
- **Batasan Vercel untuk Laravel**:
  1. Timeout serverless function (10 detik di plan Hobby) untuk generate PDF (`dompdf`) atau upload file besar.
  2. Ekstensi PHP `pdo_pgsql`, `gd`, dan `mbstring` bergantung pada runtime komunitas (`vercel-php`), dan cold start + ukuran bundle `vendor/` mendekati batas lambda (250 MB).
  3. Tidak ada long-running queue worker (`queue:work`) atau cron native tanpa pemicu HTTP terpisah.
- **Alternatif yang lebih stabil (tetap memakai database & storage Supabase)**:
  - **Railway**, **Render**, atau **Fly.io** (Docker/Nixpacks PHP 8.3 + Nginx + PHP-FPM): mendukung ekstensi `pdo_pgsql` penuh, proses worker/scheduler, timeout panjang untuk ekspor PDF/upload audio, dan koneksi pool/direct Supabase tanpa batasan bundle serverless.
