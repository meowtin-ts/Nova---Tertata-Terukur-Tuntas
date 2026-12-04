# Nova — UI Design Specification (v2, sesuai implementasi)

Dokumentasi desain dari tampilan **aplikasi Nova yang sudah berjalan** (Laravel Blade + Bootstrap 5/Metronic + Vite). Gaya: *soft glassmorphism* bernuansa **biru langit & biru laut tua**, kartu putih bersudut besar, ilustrasi 3D playful di halaman auth, dan komponen yang konsisten di semua halaman.

> Nilai warna, ukuran, dan font adalah **perkiraan** dari screenshot. Sesuaikan dengan token di `resources/css/nova-ui.css` bila berbeda.

---

## 1. Ringkasan

| Item | Detail |
|---|---|
| Produk | Nova (workspace manajemen proyek: Project, Client, MoM, Manager Report, User) |
| Tipe | Web app internal, desktop-first |
| Bahasa UI | Indonesia (default) dan Jepang (toggle di Profil) |
| Tema | Light (default) dan Dark (toggle di header/Profil) |
| Fitur UI global | Sidebar collapse, toggle tema, toggle musik (mute), notifikasi, footer legal |
| Font | Sans-serif geometris (mirip **Inter**) |

---

## 2. Design Tokens

### 2.1 Warna

| Token | Nilai (perkiraan) | Penggunaan |
|---|---|---|
| `--bg-canvas` | gradasi `#DCE8F5` → `#EDF4FB` → `#F6F9FD` | Latar halaman |
| `--surface` | `#FFFFFF` | Kartu utama, sidebar, modal |
| `--surface-soft` | `#F1F6FC` | Kolom input, panel filter, kartu info dalam modal |
| `--surface-glass` | `rgba(255,255,255,.52)` + blur | Kartu "Progres Mingguan", bingkai luar |
| `--primary` | `#1C4D8D` | Tombol utama, item nav aktif, halaman aktif pagination |
| `--primary-hover` | `#4988C4` | Hover effect mouse pada tombol, nav, chip, dan kontrol interaktif |
| `--primary-ink` | `#FFFFFF` | Teks di atas tombol primary |
| `--navy` | `#0F2854` | Kartu gelap (Informasi Keseluruhan, Total Project, Proyek Terakhir), chip kategori aktif |
| `--text` | `#0B1F3A` | Judul dan teks utama |
| `--text-muted` | `#546F91` | Label, breadcrumb, placeholder |
| `--border` | `#D5E2F0` | Garis tipis, divider, border input |
| `--success` | `#1F8B4C` (teks) di `#E3F7EA` | Badge Active, role Manager |
| `--danger` | `#E5484D` (teks) di `#FDEEF0` | Tombol Keluar, tanda wajib `*` |
| `--info-pill` | `#E3EEF9` | Badge status (Perencanaan), role Staff, label kecil |

### 2.2 Tipografi

| Level | Ukuran | Weight | Contoh |
|---|---|---|---|
| Page title | 28–30 px | Semibold | "Project", "Hi, Waqqir…!" |
| Auth heading | 36 px | Bold | "Welcome Back!", "Buat Akun Baru" |
| Card title | 20–22 px | Semibold | "Daftar Project", "Progres Project" |
| Section label | 15–16 px | Medium | "Document name", "Nama Tugas" |
| Body / tabel | 15–16 px | Regular | isi tabel |
| Table header | 11–12 px, UPPERCASE, letter-spacing | Semibold | NAMA PROJECT, STATUS |
| Caption | 11–13 px | Regular | breadcrumb, "Menampilkan 1 sampai 1 dari 1 data" |
| Angka besar | 36–40 px | Medium | `1`, `0` pada kartu statistik |

### 2.3 Radius, Spasi, Efek

| Token | Nilai |
|---|---|
| `--radius-frame` | 40 px (bingkai luar aplikasi) |
| `--radius-card` | 28–32 px |
| `--radius-input` | 16–20 px (input form berisi isian lembut, hampir pill) |
| `--radius-btn` | 12–14 px (tombol aksi), 999 px (chip, badge, tombol ikon) |
| `--radius-modal` | 32 px |
| `--gap` | 18–24 px antar kartu |
| `--shadow-card` | `0 10px 30px rgba(15,58,82,.08)` |
| `--blur-glass` | `backdrop-filter: blur(16px)` (batasi pemakaiannya, lihat bagian Performa) |

---

## 3. Layout Aplikasi (App Shell)

```
┌──────────────────────────────────────────────────────────────────┐
│ Frame (radius 40, border glass)                                  │
│ ┌──────────┐  Judul Halaman              [Aksi] ☀ 🔇 🔔 (👤)    │
│ │ Logo  [‹]│  Beranda / Modul / Halaman                          │
│ │ MENU     │ ┌────────────────────────────────────────────────┐  │
│ │ Dashboard│ │ Konten (kartu putih)                           │  │
│ │ Project  │ │                                                │  │
│ │ Client   │ └────────────────────────────────────────────────┘  │
│ │ MoM      │                                                     │
│ │ Mgr Rpt  │                                                     │
│ │ User Mgmt│                                                     │
│ │ AKUN     │                                                     │
│ │ Profil   │  © 2026 Nova. All rights reserved.   Terms · Privacy│
│ │ Keluar   │                                                     │
│ │ [User]   │                                                     │
│ └──────────┘                                                     │
└──────────────────────────────────────────────────────────────────┘
```

- **Sidebar** (± 320 px): kartu putih rounded, tinggi penuh, tombol **collapse `‹`** di kanan atas logo.
- **Konten**: header halaman + kartu-kartu putih. Halaman panjang scroll di dalam bingkai.
- **Footer legal**: garis tipis, copyright kiri, link *Terms of Service* dan *Privacy Policy* kanan.

---

## 4. Komponen Global

### 4.1 Sidebar
- Logo Nova (huruf "N" biru bergradasi dengan bintang) di kiri atas.
- Grup **MENU**: Dashboard, Project, Client, Minutes of Meeting, Manager Report, User Management.
- Grup **AKUN**: Pengaturan & Profil, Keluar.
- Label grup kecil, uppercase, muted.
- **Item aktif:** pill penuh warna `--primary` dengan bayangan lembut. **Normal:** ikon outline + teks navy.
- **Footer sidebar:** avatar bulat + nama + role (mis. "Admin"), dipisah garis tipis.
- **Collapse:** mode ikon saja dengan tooltip; status disimpan di localStorage.

### 4.2 Header Halaman
- Kiri: judul besar + **breadcrumb** (`Beranda / Project / All Project`).
- Kanan, berurutan: **tombol aksi primary** (mis. "+ Tambah Project"), tombol ikon **Tema** (☀/🌙), **Musik** (🔇 mute), **Notifikasi** (🔔), **Avatar** bulat.
- Tombol ikon: lingkaran putih 48 px dengan border tipis.
- Aksi primary berubah per halaman: *Buat* (dashboard), *Tambah Project*, *Tambah Client*, *Tambah MoM*, *Export PDF*, *Tambah User*, *Edit Profil*, *Kembali ke Profil* (varian netral).

### 4.3 Filter Bar (konsisten di semua halaman list)
Panel `--surface-soft` rounded di dalam kartu:
1. **Search bar** lebar penuh, ikon kaca pembesar, placeholder menyebut kolom yang dicari.
2. Baris kontrol: **dropdown filter** (sesuai halaman), **date range** ("Rentang tanggal…" + ikon kalender), tombol **sort** "Lama → Baru" (toggle ke "Baru → Lama"), tombol **Reset Filter**.

| Halaman | Filter |
|---|---|
| Project | Semua Status, Semua Phase, Semua Client, Rentang tanggal |
| Client | Semua Tipe, Semua Status, Rentang tanggal |
| MoM | Rentang tanggal, Semua Pekerjaan, chip Kategori |
| Manager Report | Semua Status Project, Semua Project, Semua Client, Rentang tanggal |
| User Management | Semua Role, Semua Manager, Rentang tanggal |

### 4.4 Tabel dan Pagination
- Header kolom uppercase kecil, garis pemisah tipis antar baris, tanpa zebra.
- Kolom **AKSI** berisi tombol tiga titik `⋮` (menu konteks); pada hover baris muncul lingkaran putih di sekitar ikon.
- Footer tabel: **"Baris [10 ▾]"** + teks "Menampilkan 1 sampai N dari N data" di kiri.
- **Pagination pill/floating** di kanan: kapsul putih berbayangan dengan `‹`, nomor halaman aktif (kotak `--primary`), `›`.

### 4.5 Badge dan Chip
| Jenis | Gaya |
|---|---|
| Status proyek | Pill `--info-pill` teks navy tebal ("Perencanaan") |
| Active | Pill hijau muda, teks hijau |
| Role Manager | Hijau (teks kapital) |
| Role Staff | Biru-abu muda |
| Role Admin | Pill navy teks putih (di Profil) |
| Chip kategori (MoM) | Pill biru muda; aktif = navy teks putih ("Semua") |

### 4.6 Form
- **Label** di atas field (medium, navy); tanda wajib `*` merah.
- **Input** fill `--surface-soft`, tanpa border, radius besar; placeholder muted.
- **Searchable dropdown**: chevron di kanan, mendukung tombol clear `×` (terlihat di Priority).
- **Date picker** (Vanilla Calendar Pro): ikon kalender di kiri, placeholder "Pilih tanggal…".
- **Textarea**: handle resize di pojok kanan bawah.
- **Rich text editor** (MoM): toolbar `Paragraph ▾`, **B**, *I*, link, bullet, numbered, quote, undo, redo.
- **File input**: "Choose File / No file chosen" di dalam kolom fill lembut.
- **Repeater field** (Document, Tugas, tindak lanjut): kartu dalam putih dengan chip judul ("Document Baru", "Tugas Baru") + tombol outline **"+ Tambah …"**. Ikon hapus hanya muncul bila baris > 1.
- **Aksi form** di kanan bawah: **Cancel** (netral) dan **Save** (primary, dengan ikon centang).

### 4.7 Modal
- Overlay gelap-biru transparan, kartu putih radius 32 px.
- Header: judul kiri, tombol tutup `×` bulat kanan, garis pemisah.
- Footer: **Batal/Kembali** (netral) dan **Simpan/Edit** (primary).
- Modal detail memakai panel dalam `--surface-soft` per bagian dan area isi putih.

### 4.8 Alert Dialog
Komponen konfirmasi (hapus, simpan, keluar tanpa menyimpan): judul, deskripsi, tombol Batal + aksi (varian danger untuk hapus).

---

## 5. Halaman

### 5.1 Login ("Welcome Back!")
- Latar gradasi biru sangat muda; chip domain **nova.workspace** di tengah atas.
- Kartu putih radius 48 px, **split 50:50**: ilustrasi 3D kiri, form kanan.
- Ilustrasi: maskot bola ungu bermata oval, bola kuning belang, bola biru, gelembung kaca, donat ungu, bean kuning, di panel abu rounded 32 px.
- Form: logo, "Welcome Back!", subjudul "Masukkan detail akun Anda di bawah ini", Email, Password (+ ikon mata), checkbox **Ingat saya**, link **Lupa password?**, tombol **Log in** (primary), **Log in with Google** (netral), "Belum punya akun? **Sign Up**".
- Input auth memakai fill biru muda dengan garis bawah.

### 5.2 Sign Up ("Buat Akun Baru")
- Layout dicerminkan: **form kiri, ilustrasi kanan**.
- Field: Nama Lengkap, Email, Password, Konfirmasi Password (keduanya dengan ikon mata), checkbox "Saya menyetujui Terms of Service dan Privacy Policy".
- Tombol **Sign Up**, **Sign up with Google**, tautan "Sudah punya akun? **Log in**".
- Field aktif ditandai garis bawah navy dan caret.

### 5.3 Dashboard
Grid 3 kolom:
1. **Informasi Keseluruhan** (kartu navy): metrik "Minutes of Meeting tercatat" dan "tugas melewati tenggat", tiga chip statistik **Proyek** (aktif, biru muda), **Tertunda**, **Selesai**.
2. **Progres Mingguan** (kartu kaca): legenda Projects/MoM, line chart halus 2 seri, tooltip "0% active", sumbu M T W T F S S dengan hari aktif ditandai lingkaran biru.
3. **Progres Bulan Ini**: "1 MoM pada December 2026", legenda Active/Finished/Pending, donut `0% active`, tombol bulat share + tombol **Manager Report ⬇**.
4. **Target Proyek:** kartu putih dengan counter `0/1`, ikon edit, checklist.
5. **MoM Bulan Ini (1):** kartu MoM sedikit **dimiringkan** (ikon kalender, judul, nama proyek, tanggal/jam, tombol lonceng navy), kartu putus-putus **+ Tambah MoM**, link **Buka arsip ›**.
6. **Proyek Terakhir:** kartu navy dengan judul, status ber-titik, "Meeting terakhir", ring progres; link **Lihat semua ›**.

### 5.4 Project
- **Index:** kartu "Daftar Project" → filter bar → tabel (NO, NAMA PROJECT, CLIENT, STATUS, PHASE, DIBUAT OLEH, AKSI) → pagination.
- **Create Project:** kartu bertajuk "Create Project", grid 2–3 kolom (Project Name, Client, Project Type, Priority, Status, Start/End Date, Description), bagian **Document** (repeater: Document name, Rincian Document berupa file, Document description) dan **Daftar Tugas** (repeater: Nama Tugas, Rincian Pekerjaan, Deadline, Assign Staff), lalu Cancel / Save Project.

### 5.5 Client
- **Index:** filter (Tipe, Status, tanggal) + tabel (NO, KODE, NAMA CLIENT, PIC, EMAIL, NO TELEPON, ALAMAT, STATUS, AKSI); status Active hijau.
- **Modal Tambah Client:** Nama Client*, Tipe Client (dropdown), Nama PIC, Email, Alamat, Telepon; Batal / Simpan.

### 5.6 Minutes of Meeting
- **Index:** filter bar + baris **chip Kategori** (Notulensi Rapat, Berita Acara, Surat, Dokumen Lain, Semua). Konten berupa **timeline** per bulan (judul bulan, avatar pembuat, kartu MoM berisi tanggal, chip proyek, status + jam WIB, topik, file lampiran, menu ⋮).
- **Create MoM:** kartu bertahap: *Informasi Meeting* (Hari/Tanggal, Tempat, Topik, Pekerjaan), *Peserta* (rich text), *Hasil Pembahasan* (rich text), *Lampiran Meeting* (rich text + file), *Tindak lanjut Klien* (Rincian + deadline), *Tindak lanjut Konsultan/Developer* (Rincian + deadline + Kode Perkara). Tombol "+ Tambah" per repeater; Cancel / Simpan MoM.
- **Modal Detail MoM:** read-only. Panel Informasi Meeting, Peserta, Hasil Pembahasan, Lampiran Meeting (catatan + file dengan "Download / Buka File"), dua daftar tindak lanjut dengan chip tanggal. Footer Kembali / Edit.

### 5.7 Manager Report
- Aksi header: **Export PDF**.
- Filter bar (search, status, project, client, tanggal, sort, reset).
- Baris **6 kartu ringkasan**: Total Project (navy, aktif), Perencanaan, Berjalan, Selesai, Dibatalkan, MoM Bulan Ini.
- **Progres Project:** tabel (NAMA PROJECT, PROGRES dengan bar, STATUS, TENGGAT, PIC) + pagination.
- **Tindak Lanjut MoM:** tiga kartu (Total Tugas navy, Tugas Developer, Tugas Klien).
- **Performa Tim:** bagian di bawah (di luar viewport).

### 5.8 User Management
- Filter: Role, Manager, tanggal. Tabel: NO, avatar, NAMA, EMAIL, ROLE, AKSI. Baris hover diberi latar biru muda.

### 5.9 Profil
- **Banner** lebar (gradasi biru atau gambar/GIF) dengan **avatar besar** bertepi putih menimpa banner dan titik status hijau.
- Kiri: nama, email, badge **Admin** dan **Akun Aktif**, tombol **Edit Profil** (primary), **Keluar** (merah muda).
- Kanan: **Ringkasan Profil** (Total Project navy, Selesai, Berjalan, Bergabung Sejak) dan **Informasi Akun** (Nama, Email, Role, PIC User).
- Bawah: **Preferensi Tampilan & Bahasa** (segmen Siang/Malam, segmen Indonesia / 日本語) dan **Project Terbaru**.

### 5.10 Edit Profil
- Kartu **Banner Profil**: preview, slider **Zoom**, Reset Posisi; tombol Pilih Banner, Atur Posisi & Zoom, Reset ke Default. Mendukung JPG/PNG/WEBP/GIF (maks 8 MB).
- Kartu **Foto / GIF Profil**: avatar bulat + tombol (maks 5 MB).
- **Informasi Pribadi** (Nama, Email, PIC User, Role read-only dengan catatan), **Ubah Password** (saat ini, baru, konfirmasi), lalu Batal / Simpan Perubahan.

---

## 6. State dan Interaksi

| Elemen | State | Tampilan |
|---|---|---|
| Item sidebar | Hover | Latar biru muda transparan |
| Item sidebar | Aktif | Pill `--primary` + bayangan |
| Tombol primary | Hover | Sedikit lebih gelap, tanpa animasi berat |
| Input | Fokus | Ring/garis `--primary`, caret terlihat |
| Input mode view | Read-only | Tanpa caret, teks tetap bisa diblok dan disalin |
| Baris tabel | Hover | Latar `--surface-soft` + lingkaran pada tombol ⋮ |
| Kartu MoM (dashboard) | Idle | Miring ±3° |
| Pagination | Aktif | Kotak `--primary` |
| Repeater | 1 baris | Tanpa ikon hapus |
| Repeater | >1 baris | Ikon hapus muncul |
| Musik | Mute / Play | Ikon speaker berubah, tidak autoplay |
| Tema | Light / Dark | Token CSS ditukar lewat `data-theme` |

---

## 7. Catatan Temuan (perlu dirapikan)

Dari screenshot terlihat beberapa hal yang sebaiknya diperbaiki:

| # | Temuan | Lokasi | Saran |
|---|---|---|---|
| 1 | Teks mentah `profile.circular_hint` | Edit Profil → Foto/GIF | Tambahkan key terjemahan `profile.circular_hint` di `lang/id` dan `lang/ja` |
| 2 | `&amp;` tampil apa adanya | Modal Detail MoM (Peserta, Catatan Lampiran) | Data ter-escape ganda; gunakan `{!! !!}` yang telah disanitasi atau decode sebelum disimpan |
| 3 | Format Peserta menyatu tanpa spasi/baris | Modal Detail MoM | Render HTML rich text dengan benar, jangan di-strip tag |
| 4 | Lampiran File menampilkan `[]` | Modal Detail MoM | Parse JSON `attachments`; jika kosong tampilkan "Tidak ada lampiran" |
| 5 | Kartu MoM terpotong | MoM index (judul proyek dan scrollbar horizontal) | Terapkan `text-overflow: ellipsis` dan hilangkan scroll horizontal |
| 6 | Campuran bahasa Inggris dan Indonesia | "Create Project", "Document name", "Welcome Back!", "Buat" vs "Simpan MoM" | Pakai file bahasa untuk semua label |
| 7 | Typo "Document (DPF/Docs)" | Create Project | Ubah menjadi "PDF/Docs" |
| 8 | Judul halaman tidak seragam | "Create Project" di dalam kartu vs header halaman lain | Samakan pola: judul di header, breadcrumb di bawahnya |
| 9 | Chart "0% active" dan legenda pudar saat data kosong | Dashboard | Beri empty state yang jelas |
| 10 | Kontras teks muted | Placeholder, "Buka arsip", "Lihat semua" | Gelapkan sedikit agar memenuhi WCAG AA |

---

## 8. Performa Visual

Karena sebelumnya hover sempat terasa delay:
- Batasi `backdrop-filter` hanya pada bingkai luar dan satu-dua kartu kaca, bukan semua kartu.
- Hindari `transition: all`; gunakan `transition: background-color .15s, transform .15s`.
- Kurangi bayangan besar bertumpuk pada elemen yang sering di-hover (item sidebar, baris tabel).
- Gunakan `will-change: transform` hanya pada kartu yang dianimasikan (kartu MoM miring).

---

## 9. Contoh Token CSS

```css
:root {
  --bg-canvas: linear-gradient(135deg, #dce8f5 0%, #edf4fb 52%, #f6f9fd 100%);
  --surface: #ffffff;
  --surface-soft: #f1f6fc;
  --primary: #1C4D8D;
  --primary-hover: #4988C4;
  --primary-ink: #ffffff;
  --navy: #0f2854;
  --text: #0b1f3a;
  --text-muted: #546f91;
  --border: #d5e2f0;
  --success: #1f8b4c;
  --danger: #e5484d;

  --radius-frame: 40px;
  --radius-card: 30px;
  --radius-input: 18px;
  --radius-btn: 12px;
  --radius-pill: 999px;
  --shadow-card: 0 10px 30px rgba(15, 40, 84, .08);
}

:root[data-theme="dark"] {
  --bg-canvas: linear-gradient(135deg, #081224, #102240);
  --surface: #10203b;
  --surface-soft: #152847;
  --text: #edf4fc;
  --text-muted: #8faed2;
  --border: #1f3860;
}

.card { background: var(--surface); border-radius: var(--radius-card); box-shadow: var(--shadow-card); padding: 24px; }
.card--navy { background: var(--navy); color: #fff; }
.nav-item.active { background: var(--primary); color: var(--primary-ink); border-radius: var(--radius-btn); }
.btn-primary { background: var(--primary); color: var(--primary-ink); border-radius: var(--radius-btn); transition: background-color .15s; }
.filter-bar { background: var(--surface-soft); border-radius: 24px; padding: 18px; }
.badge-status { background: #ddeff8; color: var(--navy); border-radius: var(--radius-pill); padding: 4px 12px; font-weight: 600; }
.pagination-pill { background: var(--surface); border-radius: var(--radius-btn); box-shadow: var(--shadow-card); }
```
