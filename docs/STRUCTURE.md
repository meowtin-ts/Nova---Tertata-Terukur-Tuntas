# Struktur Proyek Nova

Dokumen ini menjelaskan peta folder proyek Nova serta pemisahan tanggung jawab antara PHP (logika & data), Blade (markup & desain), CSS, JavaScript, dan JSON terjemahan.

## Prinsip Utama: Logika di PHP, Desain di Blade

1. **Routes (`routes/web.php`)** hanya berisi definisi route dan middleware; tidak boleh ada closure logika.
2. **Controllers (`app/Http/Controllers/`)** dibuat tipis: menerima request tervalidasi, memanggil Service/Model, lalu mengembalikan view, redirect, atau JSON.
3. **FormRequests (`app/Http/Requests/`)** menangani seluruh aturan validasi dan otorisasi request.
4. **Policies & Gates (`app/Policies/`, `app/Providers/AppServiceProvider.php`)** menangani kontrol akses.
5. **Services (`app/Services/`) & Model Scopes (`app/Models/`)** menampung logika bisnis, transaksi, pembersihan file, dan query berulang.
6. **View Composers & Components (`app/View/Composers/`, `app/View/Components/`)** menyiapkan data siap pakai untuk shell layout dan komponen UI.
7. **Blade (`resources/views/`)** hanya berisi markup presentasi (`@foreach`, `@if` tampil/sembunyi, `@can`, komponen, `data-i18n` / `t(key)`). Dilarang menulis `@php` berisi query/logika, `<script>` inline, handler `onclick`/`on*=` inline, atau `<style>` inline (kecuali template cetak PDF DomPDF yang terisolasi).

## Peta Folder

```text
app/
├── Http/
│   ├── Controllers/     # Controller tipis per modul
│   ├── Middleware/      # Middleware role & request
│   └── Requests/        # FormRequest validasi per aksi
├── Models/              # Eloquent model + query scopes
├── Policies/            # Policy otorisasi resource
├── Services/            # Logika bisnis & agregasi data view
└── View/
    ├── Components/      # Class View Component (FilterBar, SortButton, MusicDndPanel)
    └── Composers/       # ShellComposer (data global sidebar & header)

resources/
├── css/
│   ├── nova-ui.css      # Entry CSS Vite (hanya @import berurutan)
│   ├── base/            # Design tokens tema terang & gelap (tokens.css)
│   ├── layout/          # Shell aplikasi, sidebar, header, footer, responsif
│   ├── components/      # Kartu, tabel, modal, form controls, toast, utilitas
│   ├── pages/           # Gaya spesifik halaman (auth, dashboard, profile, dll.)
│   ├── playlist.css     # Panel playlist musik
│   └── ckeditor-theme.css
├── js/
│   ├── nova-ui.js       # Entry JS Vite (impor bootstrap, pages, app-init)
│   ├── i18n/            # Kamus terjemahan JSON (id.json, ja.json)
│   ├── modules/         # Modul fitur global (toast, confirm-dialog, theme, sidebar, dll.)
│   └── pages/           # Handler halaman terikat via [data-nova-page] + index.js
└── views/
    ├── auth/            # Halaman login & registrasi
    ├── components/      # Komponen UI & shell (header, sidebar, ui/*)
    ├── errors/          # Halaman error (403)
    ├── layouts/         # Kerangka utama (app, head, footer, scripts)
    └── pages/           # View per modul (<modul>/*.blade.php, partials/)
```

## Di Mana Menaruh Kode Baru

- **CSS baru:**
  - Token warna/tema terang & gelap → `resources/css/base/tokens.css` (gunakan CSS variables agar kontras AA tetap terjaga di kedua tema).
  - Gaya komponen UI bersama → `resources/css/components/`.
  - Gaya khusus satu halaman → `resources/css/pages/`, lalu impor di `resources/css/nova-ui.css` sesuai urutan cascade.
- **JavaScript baru:**
  - Fitur lintas halaman → buat modul di `resources/js/modules/` dan daftarkan inisialisasinya di `resources/js/modules/app-init.js`.
  - Logika halaman baru → buat file di `resources/js/pages/<modul>.js`, daftarkan key-nya di `resources/js/pages/index.js`, lalu pasang `<div class="d-none" data-nova-page="<key>" data-nova-config="{{ json_encode(...) }}"></div>` di Blade.
  - Pengiriman data server ke JS hanya melalui `data-nova-config` / `data-*`, bukan Blade yang merangkai script.
- **Teks / Terjemahan baru (JSON):**
  - Tambahkan key ke `resources/js/i18n/id.json` dan `resources/js/i18n/ja.json`, lalu referensikan lewat `data-i18n="<key>"` atau `NovaI18n.t('<key>')` (dan jangan memindahkan/mengubah key lama).
- **Setelah mengubah CSS/JS:** jalankan `npm run build` agar manifest & aset Vite di `public/build/` terbarui, serta `php artisan test` untuk memastikan test arsitektur dan fitur tetap lolos.
