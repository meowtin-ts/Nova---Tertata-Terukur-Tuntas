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
│   ├── base/            # GLOBAL: design tokens tema terang & gelap (tokens.css)
│   ├── layout/          # GLOBAL: shell aplikasi, sidebar, header, footer, responsif
│   ├── components/      # GLOBAL: kartu, tabel, modal, form controls, toast, utilitas,
│   │                    #   playlist, ckeditor, glassmorphism
│   └── pages/           # PER MODUL: gaya khusus halaman, satu folder per modul
│       ├── activity-log/
│       ├── auth/
│       ├── dashboard/
│       ├── errors/
│       └── profile/
├── js/
│   ├── nova-ui.js       # Entry JS Vite (impor bootstrap, pages, app-init)
│   ├── i18n/            # GLOBAL: kamus terjemahan JSON (id.json, ja.json)
│   ├── modules/         # GLOBAL: fitur lintas halaman (toast, confirm-dialog,
│   │                    #   form-controls, theme, sidebar, music-player, dll.)
│   └── pages/           # PER MODUL: handler halaman terikat via [data-nova-page]
│       ├── index.js     #   Registri semua handler
│       ├── activity-log/index.js
│       ├── auth/index.js
│       ├── chatbot/index.js
│       ├── client/index.js
│       ├── dashboard/index.js
│       ├── manager-report/index.js
│       ├── minutes-of-meeting/{index,form,show}.js
│       ├── profile/{index,edit}.js
│       ├── project/{index,create,edit,show}.js
│       ├── settings/index.js
│       └── user-management/{index,create}.js
└── views/
    ├── auth/            # Halaman login & registrasi
    │   └── scripts/     # Partial data-nova-page khusus auth
    ├── components/      # GLOBAL: komponen UI & shell (header, sidebar, ui/*)
    ├── errors/          # Halaman error (403)
    ├── layouts/         # Kerangka utama (app, head, footer, scripts)
    └── pages/           # View per modul (<modul>/*.blade.php)
        └── <modul>/
            ├── partials/   # Potongan markup khusus modul
            └── scripts/    # Partial @push('scripts') / data-nova-page + config per view
```

## Pola Global vs Per Halaman

- **Global** = dipakai lebih dari satu halaman. Tempatkan di folder global: `resources/css/base|layout|components`, `resources/js/modules`, dan `resources/views/components`.
- **Per halaman/modul** = hanya dipakai satu modul. Tempatkan berdekatan dengan modulnya:
  - Blade: `resources/views/pages/<modul>/scripts/script.blade.php` (index) atau `<view>-script.blade.php` (create/edit/show). View cukup memanggil `@include('pages.<modul>.scripts.<file>')` di dalam `@push('scripts')`.
  - CSS: `resources/css/pages/<modul>/<nama>.css`, lalu impor di `resources/css/nova-ui.css` sesuai urutan cascade.
  - JS: `resources/js/pages/<modul>/<view>.js`, lalu daftarkan di `resources/js/pages/index.js`.

## Di Mana Menaruh Kode Baru

- **CSS baru:**
  - Token warna/tema terang & gelap → `resources/css/base/tokens.css` (gunakan CSS variables agar kontras AA tetap terjaga di kedua tema).
  - Gaya komponen UI bersama → `resources/css/components/`.
  - Gaya khusus satu modul → `resources/css/pages/<modul>/`, lalu impor di `resources/css/nova-ui.css` sesuai urutan cascade.
- **JavaScript baru:**
  - Fitur lintas halaman → buat modul di `resources/js/modules/` dan daftarkan inisialisasinya di `resources/js/modules/app-init.js`.
  - Logika halaman baru → buat file di `resources/js/pages/<modul>/<view>.js`, daftarkan key-nya di `resources/js/pages/index.js`, lalu pasang `<div class="d-none" data-nova-page="<key>" data-nova-config="{{ json_encode(...) }}"></div>` di partial `resources/views/pages/<modul>/scripts/`.
  - Pengiriman data server ke JS hanya melalui `data-nova-config` / `data-*`, bukan Blade yang merangkai script.
- **Teks / Terjemahan baru (JSON):**
  - Tambahkan key ke `resources/js/i18n/id.json` dan `resources/js/i18n/ja.json`, lalu referensikan lewat `data-i18n="<key>"` atau `NovaI18n.t('<key>')` (dan jangan memindahkan/mengubah key lama).
- **Setelah mengubah CSS/JS:** jalankan `npm run build` agar manifest & aset Vite di `public/build/` terbarui, serta `php artisan test` untuk memastikan test arsitektur dan fitur tetap lolos.

## Chatbot AI (Nova AI Assistant)

- `app/Services/ChatbotService.php`: orkestrasi provider Gemini (3 key) dan OpenRouter (2 key) dengan rotasi key, fallback model, batas waktu total, dan log error teknis.
- `app/Services/ChatbotContextService.php`: konteks data sesuai peran (`visibleTo`), konteks halaman aktif (`from` path / path halaman), dan pemuatan dokumen terkait.
- `app/Services/DocumentTextExtractor.php`: ekstraksi teks aman dari PDF, DOCX, TXT, CSV, MD, JSON (maks 10 MB, 12.000 karakter).
- `app/Services/ChatbotConversationService.php`: persistensi percakapan dan metadata hasil AI.
- `resources/views/pages/chatbot/`: UI chatbot (unggah dokumen, indikator konteks halaman).
- `resources/js/pages/chatbot/index.js`: pengiriman pesan (FormData), lampiran, dan konteks halaman.
- Env key: `GEMINI_API_KEY_1..3` dan `OPENROUTER_API_KEY_1..2` (lihat `.env.example`), atur juga di Environment Variables Vercel.
