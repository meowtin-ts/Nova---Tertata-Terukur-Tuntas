# Kreative — Login Page Design Specification

Dokumentasi desain untuk halaman **Login "Welcome Back!"** produk **Kreative**. Gaya: bersih, putih lapang, kartu bersudut sangat membulat, dengan ilustrasi 3D playful berwarna cerah (kuning, ungu, biru) di sisi kiri sebagai penyeimbang form minimalis hitam–putih di sisi kanan.

---

## 1. Ringkasan

| Item | Detail |
|---|---|
| Nama produk | Kreative |
| Halaman | Login / Sign in |
| Tipe | Web, desktop (split layout) |
| Gaya visual | Minimalis, rounded, ilustrasi 3D soft, tipografi geometris |
| Aksi utama | Log in dengan email + password |
| Aksi sekunder | Log in with Google, Forgot password, Sign Up |

---

## 2. Design Tokens

### 2.1 Warna

| Token | Nilai (perkiraan) | Penggunaan |
|---|---|---|
| `--bg-page` | `#E6E6E8` | Latar halaman luar |
| `--surface-card` | `#FFFFFF` | Kartu utama (container) |
| `--surface-art` | `#DCDCDC` | Latar panel ilustrasi |
| `--btn-primary` | `#1A1A1C` | Tombol Log in |
| `--btn-secondary` | `#F3F3F3` | Tombol Log in with Google |
| `--text-primary` | `#1F1F21` | Judul, teks input |
| `--text-muted` | `#8A8A8F` | Subjudul, label, "Forgot password?" |
| `--line-input` | `#B5B5B8` | Garis bawah input |
| `--accent-yellow` | `#F2C230` | Objek 3D (bean, bola belang) |
| `--accent-violet` | `#8F7CF0` | Objek 3D (bunga, donat) |
| `--accent-blue` | `#4D63E8` | Objek 3D (bola, kubus) |
| `--pill-url` | `#EEEEF2` + teks `#6B77C9` | Chip domain di atas |

### 2.2 Tipografi

Font: sans-serif geometris (mirip **Outfit / Urbanist / Sofia Pro**).

| Level | Ukuran | Weight | Contoh |
|---|---|---|---|
| Heading | 34–36 px | Bold | "Welcome Back!" |
| Subheading | 11 px | Regular | "Enter Your Details Below" |
| Brand | 16 px | Medium | "Kreative" |
| Input value | 14 px | Regular | `hello.alex@gmail.com` |
| Input label | 11 px | Regular | "Email", "Password" |
| Button | 13–14 px | Medium | "Log in" |
| Caption | 10–11 px | Regular | "Remember me", "Don't have an account?" |

### 2.3 Radius, Spasi, Efek

| Token | Nilai |
|---|---|
| `--radius-card` | 48 px (kartu utama) |
| `--radius-art` | 32 px (panel ilustrasi) |
| `--radius-pill` | 999 px (tombol, chip URL) |
| `--radius-check` | 3 px (checkbox) |
| `--card-padding` | 40 px |
| `--form-width` | ± 315 px |
| `--field-gap` | 28 px |

---

## 3. Layout

```
┌───────────────────────────────────────────────────────────┐
│                  ( alexkyr.com )   ← chip URL             │
│ ┌───────────────────────────────────────────────────────┐ │
│ │ ┌──────────────────┐        ▣ Kreative                │ │
│ │ │                  │                                  │ │
│ │ │   Ilustrasi 3D   │       Welcome Back!              │ │
│ │ │   (rounded 32)   │    Enter Your Details Below      │ │
│ │ │                  │                                  │ │
│ │ │                  │   Email                          │ │
│ │ │                  │   ───────────────────            │ │
│ │ │                  │   Password                  👁   │ │
│ │ │                  │   ───────────────────            │ │
│ │ │                  │   ☑ Remember me   Forgot pass?   │ │
│ │ │                  │   ( ████ Log in ████ )           │ │
│ │ │                  │   ( G  Log in with Google )      │ │
│ │ └──────────────────┘   Don't have an account? Sign Up │ │
│ └───────────────────────────────────────────────────────┘ │
└───────────────────────────────────────────────────────────┘
```

- **Split layout 50 : 50** di dalam satu kartu putih.
- Kolom kiri: panel ilustrasi (rounded, inset dari tepi kartu ± 40 px).
- Kolom kanan: form terpusat secara horizontal, rata tengah untuk judul, rata kiri untuk field.
- Footer "Don't have an account?" berada di dasar kolom kanan.

---

## 4. Komponen

### 4.1 Chip Domain (atas)
- Pill di tengah atas halaman, latar abu muda.
- Avatar bulat kecil (biru) + teks `alexkyr.com` berwarna biru-ungu redup.
- Bersifat dekoratif/branding, bukan elemen fungsional form.

### 4.2 Panel Ilustrasi (kiri)
- Kontainer rounded 32 px, latar abu terang.
- Komposisi objek **3D soft/glossy** melayang:
  - **Maskot utama:** bunga ungu bergelombang dengan dua mata oval hitam dan hidung kecil — terletak di tengah, ukuran terbesar.
  - Bola kuning belang krem (kiri atas), bola biru (kanan atas), gelembung kaca transparan.
  - Donat ungu (kiri bawah), bean kuning (bawah), kubus/piramida biru (bawah kanan), bola ungu (kanan bawah).
- Objek dipotong di tepi panel untuk memberi kesan komposisi yang lebih besar dari bingkai.
- Disarankan: gambar statis atau animasi ringan (mata maskot mengikuti kursor).

### 4.3 Brand
- Ikon kotak hitam kecil dengan wajah (dua titik) + teks "Kreative".
- Di tengah atas kolom form.

### 4.4 Heading Block
- **"Welcome Back!"** — besar, tebal, rata tengah.
- **"Enter Your Details Below"** — kecil, abu muted, rata tengah.

### 4.5 Input Field (style *underline*)
- Tanpa kotak; hanya **garis bawah 1 px** abu.
- **Label** kecil di atas (muted), **nilai** di bawah label (gelap).
- Field:
  | Field | Contoh isi | Catatan |
  |---|---|---|
  | Email | `hello.alex@gmail.com` | Tipe `email` |
  | Password | `41|` (kursor aktif) | Tipe `password`, ikon mata di kanan |
- **State aktif/fokus:** garis bawah menjadi lebih gelap (`#1F1F21`) dan caret terlihat.
- **Ikon mata:** toggle tampilkan/sembunyikan password.

### 4.6 Opsi Form
- Baris sejajar: kiri **checkbox "Remember me"** (kotak kecil dengan centang), kanan link **"Forgot password?"** (muted, sangat terang).

### 4.7 Tombol
| Tombol | Gaya | Detail |
|---|---|---|
| **Log in** | Pill hitam, teks putih, lebar penuh, tinggi ± 48 px | Aksi utama |
| **Log in with Google** | Pill abu sangat muda, teks gelap, ikon Google berwarna di kiri teks | Aksi sekunder, tanpa border |

### 4.8 Footer Form
- Teks kecil: "Don't have an account?" (muted) + **Sign Up** (tebal, gelap), rata tengah.

### 4.9 Indikator Mute (overlay)
- Ikon speaker dicoret dalam lingkaran abu di pojok kanan bawah — merupakan overlay pemutar video, **bukan bagian dari UI** dan tidak perlu diimplementasikan.

---

## 5. State & Interaksi

| Elemen | State | Tampilan |
|---|---|---|
| Input | Default | Garis abu terang, label muted |
| Input | Focus | Garis gelap, caret terlihat |
| Input | Error | Garis merah `#E5484D` + pesan kecil di bawah |
| Ikon mata | Klik | Toggle `type="password"` ↔ `"text"` |
| Checkbox | Checked | Kotak dengan centang abu gelap |
| Tombol Log in | Hover | Sedikit lebih terang `#2E2E31` |
| Tombol Log in | Loading | Spinner kecil, teks diganti "Logging in…" |
| Tombol Google | Hover | Latar `#EAEAEA` |
| Link | Hover | Garis bawah / warna lebih gelap |
| Maskot | Idle | Animasi melayang pelan, mata berkedip |

---

## 6. Responsif

| Breakpoint | Perilaku |
|---|---|
| ≥ 1024 px | Split layout 2 kolom (seperti referensi) |
| 768–1023 px | Panel ilustrasi menyusut (40%), form 60% |
| < 768 px | Ilustrasi disembunyikan / jadi banner kecil di atas, form 1 kolom penuh |

---

## 7. Aksesibilitas

- Label input harus terhubung dengan `for`/`id` (jangan hanya placeholder).
- Kontras teks muted (`#8A8A8F` di atas putih ≈ 3.4:1) kurang untuk teks kecil; gunakan `#6B6B70` ke atas untuk "Forgot password?" dan label.
- Tombol ikon mata perlu `aria-label="Tampilkan password"`.
- Urutan tab: Email → Password → Toggle mata → Remember me → Forgot password → Log in → Google → Sign Up.
- Beri `alt` / `aria-hidden` pada ilustrasi dekoratif.

---

## 8. Contoh Implementasi (HTML + CSS)

```html
<main class="page">
  <span class="url-chip"><img src="avatar.png" alt="" />alexkyr.com</span>

  <section class="card">
    <figure class="art" aria-hidden="true">
      <img src="hero-3d.png" alt="" />
    </figure>

    <form class="form">
      <div class="brand"><span class="logo"></span> Kreative</div>
      <h1>Welcome Back!</h1>
      <p class="sub">Enter Your Details Below</p>

      <label class="field">
        <span>Email</span>
        <input type="email" value="hello.alex@gmail.com" />
      </label>

      <label class="field">
        <span>Password</span>
        <input type="password" />
        <button type="button" class="eye" aria-label="Tampilkan password">👁</button>
      </label>

      <div class="row">
        <label><input type="checkbox" checked /> Remember me</label>
        <a href="#">Forgot password?</a>
      </div>

      <button class="btn btn--primary">Log in</button>
      <button type="button" class="btn btn--secondary">Log in with Google</button>

      <p class="foot">Don't have an account? <a href="#"><b>Sign Up</b></a></p>
    </form>
  </section>
</main>
```

```css
:root {
  --bg-page: #e6e6e8;
  --text: #1f1f21;
  --muted: #6b6b70;
  --line: #b5b5b8;
  --radius-card: 48px;
}

body { background: var(--bg-page); font-family: "Outfit", system-ui, sans-serif; }

.card {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 40px;
  padding: 40px;
  background: #fff;
  border-radius: var(--radius-card);
  max-width: 1060px;
  margin: 40px auto;
}

.art { margin: 0; background: #dcdcdc; border-radius: 32px; overflow: hidden; }
.art img { width: 100%; height: 100%; object-fit: cover; }

.form { width: min(315px, 100%); margin: auto; text-align: center; }
h1 { font-size: 36px; font-weight: 700; margin: 36px 0 6px; }
.sub { font-size: 11px; color: var(--muted); }

.field { display: block; position: relative; text-align: left; margin-top: 28px; }
.field span { font-size: 11px; color: var(--muted); }
.field input {
  width: 100%; border: 0; border-bottom: 1px solid var(--line);
  padding: 6px 0; font-size: 14px; outline: none; background: none;
}
.field input:focus { border-bottom-color: var(--text); }
.eye { position: absolute; right: 0; bottom: 8px; background: none; border: 0; }

.row { display: flex; justify-content: space-between; font-size: 11px; margin: 14px 0 22px; }

.btn { width: 100%; height: 48px; border: 0; border-radius: 999px; font-size: 13px; font-weight: 500; }
.btn--primary { background: #1a1a1c; color: #fff; }
.btn--secondary { background: #f3f3f3; color: var(--text); margin-top: 12px; }

.foot { font-size: 10px; color: var(--muted); margin-top: 48px; }
```

---

## 9. Catatan

- Nilai warna, ukuran, dan font adalah **perkiraan** dari gambar referensi; sesuaikan dengan file desain asli bila tersedia.
- Aset ilustrasi 3D perlu dibuat/diekspor terpisah (Blender, Spline, atau generator 3D) — tidak dapat direproduksi dengan CSS murni.
- Chip `alexkyr.com` dan ikon mute adalah elemen presentasi dari sumber referensi, bukan bagian inti halaman login.
