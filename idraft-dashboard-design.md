# iDraft Dashboard — Design Specification

Dokumentasi desain untuk UI dashboard manajemen tugas **iDraft**. Gaya: *monochrome glassmorphism* dengan kontras hitam–putih yang tegas, sudut sangat membulat, dan latar abstrak abu-abu bertekstur sutra.

---

## 1. Ringkasan

| Item | Detail |
|---|---|
| Nama produk | iDraft |
| Tipe | Web dashboard (desktop, rasio 4:3) |
| Gaya visual | Monokrom, glassmorphism, rounded, minimalis |
| Tujuan | Memantau tugas, progres, target bulanan, dan proyek terakhir |
| Pengguna contoh | Dilan (sapaan "Hi, Dilan!") |

---

## 2. Design Tokens

### 2.1 Warna

| Token | Nilai (perkiraan) | Penggunaan |
|---|---|---|
| `--bg-canvas` | `#C9C9C9` → `#EDEDED` (gradasi abstrak) | Latar belakang halaman |
| `--surface-glass` | `rgba(255,255,255,0.35)` + blur | Kartu semi-transparan (Weekly progress) |
| `--surface-white` | `#FFFFFF` | Sidebar, Month progress, Month goals, kartu task |
| `--surface-dark` | `#262626` | Overall Information, kartu Last Projects, tombol Create |
| `--surface-gray` | `#BDBDBD` | Kartu "Projects" aktif |
| `--text-primary` | `#1A1A1A` | Judul & angka |
| `--text-on-dark` | `#FFFFFF` | Teks di atas kartu gelap |
| `--text-muted` | `#9A9A9A` | Label sekunder, item checklist belum selesai |
| `--border-glass` | `rgba(255,255,255,0.6)` | Garis tepi bingkai & kartu kaca |
| `--accent-dark` | `#262626` | Chip aktif, badge, tombol |

### 2.2 Tipografi

Font: sans-serif geometris modern (mirip **Inter / Manrope / Sofia Pro**).

| Level | Ukuran | Weight | Contoh |
|---|---|---|---|
| Greeting | 28 px | Medium | "Hi, Dilan!" |
| Card title | 18–20 px | Medium | "Overall Information", "Weekly progress" |
| Big number | 36–40 px | Medium | `43`, `2` |
| Sub-number | 24–26 px | Medium | `28`, `14`, `11` |
| Body | 14–15 px | Regular | "Read 2 books" |
| Caption | 11–12 px | Regular | "Tasks done for all time" |

### 2.3 Radius, Spasi, Efek

| Token | Nilai |
|---|---|
| `--radius-frame` | 40 px (bingkai luar) |
| `--radius-card` | 28 px |
| `--radius-inner` | 16 px (chip statistik) |
| `--radius-pill` | 999 px (tombol, nav aktif) |
| `--space-grid-gap` | 18–20 px |
| `--card-padding` | 24–26 px |
| `--blur-glass` | `backdrop-filter: blur(20px)` |
| `--shadow-card` | `0 8px 30px rgba(0,0,0,0.06)` |

---

## 3. Layout

```
┌──────────────────────────────────────────────────────────────┐
│  Frame (rounded, border glass)                               │
│ ┌────────┐  Hi, Dilan!               [Create] (🔍) (🔔) (👤) │
│ │        │ ┌──────────┐ ┌───────────┐ ┌─────────────┐        │
│ │Sidebar │ │ Overall  │ │  Weekly   │ │   Month     │        │
│ │        │ │  Info    │ │  progress │ │   progress  │        │
│ │        │ └──────────┘ └───────────┘ └─────────────┘        │
│ │        │ ┌──────────┐ Task In process (2)   Open archive > │
│ │        │ │  Month   │ ┌────────┐ ┌────────┐ ┌ ─ ─ ─ ┐      │
│ │        │ │  goals   │ │ Task 1 │ │ Task 2 │ │+ Add   │      │
│ │        │ └──────────┘ └────────┘ └────────┘ └ ─ ─ ─ ┘      │
│ │        │  Last Projects                  Sort by ▾  ▦ ▤    │
│ │        │ ┌──────────┐ ┌───────────┐ ┌─────────────┐        │
│ └────────┘ │ Project  │ │ Project   │ │ Project     │        │
│            └──────────┘ └───────────┘ └─────────────┘        │
└──────────────────────────────────────────────────────────────┘
```

- **Grid utama:** sidebar tetap (~180 px) + konten 3 kolom.
- **Baris 1:** 3 kartu statistik berdampingan (lebar relatif ± 1 : 1 : 0.85).
- **Baris 2:** Month goals (1 kolom) + Task In process (2 kolom, berisi 3 slot).
- **Baris 3:** Last Projects — 3 kartu gelap, terpotong di tepi bawah bingkai.

---

## 4. Komponen

### 4.1 Sidebar
- Kartu putih, radius 28 px, tinggi penuh.
- **Logo:** ikon zig-zag hitam + teks "iDraft".
- **Navigasi utama:** Dashboard (aktif), Calendar, My Tasks, Statistics, Documents.
  - *Aktif:* pill hitam, teks & ikon putih.
  - *Normal:* teks abu gelap, ikon outline.
- **INTEGRATIONS** (label kapital kecil): Slack, Notion, `+ Add new plugin` (ikon lingkaran putus-putus).
- **TEAMS:** SEO (titik hitam), Marketing (titik abu).
- **Footer:** Settings (ikon gear).

### 4.2 Header
- Sapaan "Hi, Dilan!" rata kiri.
- Kanan: tombol **+ Create** (pill hitam), tombol ikon **Search** & **Notification** (lingkaran putih, ada badge titik hitam), **Avatar** bulat.

### 4.3 Overall Information (kartu gelap)
- Judul + ikon *share* dan *more* (⋮).
- Dua metrik: `43` "Tasks done for all time" | `2` "projects are stopped" (dipisah garis vertikal tipis).
- Garis progres pendek tebal putih.
- 3 chip statistik (radius 16 px):
  - **28 Projects** — latar abu (aktif)
  - **14 In Progress** — putih
  - **11 Completed** — putih
  - Masing-masing dengan ikon radial di atas angka.

### 4.4 Weekly Progress (kartu kaca)
- Judul + ikon pie chart.
- Legenda: ● Sport (hitam), ● Study (abu).
- **Line chart** 2 seri (hitam & abu), kurva halus (*smooth*), area di bawah garis transparan, garis grid horizontal samar.
- Tooltip chip hitam `+24%` pada titik puncak.
- Sumbu X: M T W T F **S** S — hari aktif (S) ditandai lingkaran hitam.

### 4.5 Month Progress (kartu putih)
- Judul + ikon grafik naik.
- Teks: **+20%** compared to last month\*
- Legenda: Sport, Study, Project (titik hitam / abu tua / abu muda).
- **Donut chart konsentris** 3 cincin; teks tengah `120%` + label kecil "overdone".
- Aksi: tombol bulat hitam *share* + tombol outline pill **Download Report ⬇**.

### 4.6 Month Goals (kartu putih)
- Judul "Month goals:" + indikator radial `1/4` + ikon pensil (edit).
- Checklist:
  - ☑ Read 2 books *(selesai — teks gelap)*
  - ☐ Sports every day *(muted)*
  - ☐ Complete the course *(muted)*
  - ☐ Bend down with a parachute *(muted)*
- Checkbox: rounded square 6 px; terisi hitam saat dicentang.

### 4.7 Task In Process (2)
Header: judul kiri, link **Open archive ›** kanan.

| Kartu | Ikon | Teks | Footer |
|---|---|---|---|
| Task 1 | 🎁 gift | "Buy Susan a gift for Bitherday" | "Today" + tombol lonceng (kotak hitam, sudut membulat) |
| Task 2 | ➕ medis | "Doctor's appointment on Tuesday" | Tanggal `02.09.2023` + ikon lonceng outline |
| Add task | — | `+ Add task` | Kartu border putus-putus, transparan |

- Kartu task putih, radius 28 px, **sedikit dirotasi (±3°)** untuk kesan playful.
- Menu `⋯` membuka **context menu** gelap: *Pin Note*, *Edit*, *Delete* (ikon di kanan).

### 4.8 Last Projects
- Header: judul kiri; kanan `Sort by ▾` + toggle tampilan **grid** (aktif, putih) / **list**.
- 3 kartu gelap (radius 28 px):
  - Judul putih + indikator radial progres (`3/6`, `1/1`, `2/8`).
  - Status dengan titik: "In progress" / "Completed".
  - Deskripsi singkat berawalan **Done:** (hanya di kartu pertama).

---

## 5. Status & Interaksi

| Elemen | State | Tampilan |
|---|---|---|
| Nav item | Hover | Latar abu sangat muda |
| Nav item | Active | Pill hitam, teks putih |
| Tombol Create | Hover | Abu gelap `#3A3A3A` |
| Checkbox | Checked | Isi hitam + centang putih |
| Task card | Hover | Naik 2 px + bayangan lebih kuat |
| Context menu | Open | Muncul di atas tombol `⋯`, latar `#262626` |
| Chart | Hover titik | Tooltip chip hitam dengan persentase |
| Add task | Hover | Border berubah solid |

---

## 6. Ikonografi

- Gaya **outline**, stroke ± 1.5 px, sudut membulat.
- Ikon utama: dashboard, calendar, checklist, chart, folder, Slack, Notion, plus, gear, search, bell, share, more, pie, trending, gift, medical cross, pencil, pin, trash, download.

---

## 7. Prinsip Desain

1. **Kontras tinggi** — kartu hitam sebagai pusat perhatian, kartu putih/kaca sebagai pendukung.
2. **Satu aksen warna: tidak ada** — hierarki dibangun dari nilai (hitam, abu, putih), bukan hue.
3. **Sudut besar & konsisten** — kesan ramah dan modern.
4. **Ruang napas** — padding lega dan gap seragam antar kartu.
5. **Playful detail** — kartu task miring dan menu konteks kecil memberi karakter.

---

## 8. Contoh Implementasi (CSS)

```css
:root {
  --surface-dark: #262626;
  --surface-white: #ffffff;
  --text-muted: #9a9a9a;
  --radius-card: 28px;
  --radius-pill: 999px;
}

.card {
  background: var(--surface-white);
  border-radius: var(--radius-card);
  padding: 24px;
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
}

.card--dark {
  background: var(--surface-dark);
  color: #fff;
}

.card--glass {
  background: rgba(255, 255, 255, 0.35);
  border: 1px solid rgba(255, 255, 255, 0.6);
  backdrop-filter: blur(20px);
}

.nav-item--active {
  background: var(--surface-dark);
  color: #fff;
  border-radius: var(--radius-pill);
}

.task-card { transform: rotate(-3deg); }
.task-card + .task-card { transform: rotate(0deg); }
```

---

## 9. Catatan

- Nilai warna, ukuran, dan font adalah **perkiraan** dari gambar referensi; sesuaikan dengan file desain asli (Figma) bila tersedia.
- Pastikan kontras teks muted (`#9A9A9A`) pada latar putih tetap memenuhi WCAG untuk teks non-esensial, dan gunakan warna lebih gelap untuk teks penting.
