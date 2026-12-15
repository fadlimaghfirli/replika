# Design System & UI Architecture — REPLIKA

## 1. Filosofi & Arsitektur Tata Letak (App Shell)

Aplikasi menggunakan konsep **Unified Frame & Elevated Content Sheet** (terinspirasi dari _mockup_ dashboard akademik modern):

1. **Outer Canvas (`#F7F8FA` / `var(--bg-canvas)`):** Latar belakang menyatu tanpa garis pemisah keras yang mencakup **Top Header**, **Left Sidebar**, dan **Optional Right Sidebar**.
2. **Main Content Sheet (`#FFFFFF` / `var(--bg-surface)`):** Kontainer konten utama di tengah dengan sudut membulat besar (`rounded-3xl` / `24px`), border tipis (`border border-slate-200/80`), dan ruang napas yang lega (`p-6 lg:p-8`).
3. **Adaptasi Kolom Dinamis:**
    - **2 Kolom (Left Sidebar + Main Sheet):** Digunakan pada halaman _Dashboard_, _Detail Publikasi_, _Form Unggah_, dan _Profil_.
    - **3 Kolom (Left Sidebar + Main Sheet + Right Contextual Sidebar):** Digunakan pada halaman manajemen data seperti _Kelola Data Master_, _Kelola Pengguna_, dan _Validasi Publikasi_ untuk menampung tombol aksi utama (misal: `+ Tambah Data Baru`) serta kartu informasi/panduan kontekstual.

---

## 2. Spesifikasi Komponen Utama Shell

### 2.1 Top Header (Menyatu dengan `#F7F8FA`)

Tinggi `h-16` atau `h-20`, terbagi menjadi 4 zona horizontal:

1. **Kiri (Brand Identity):** Ikon logo buku/repositori + teks tebal **`REPLIKA`** (`font-bold tracking-tight text-slate-800`).
2. **Kiri-Tengah (Navigasi Cepat):** Tautan horizontal ringkas (`Beranda`, `Tentang`, `Panduan`) menggunakan `<Link>` Inertia (`text-sm font-medium text-slate-500 hover:text-slate-900`).
3. **Tengah (Global Search dengan Shortcut):** Input pencarian berbentuk kapsul (`rounded-full bg-white border border-slate-200/90 px-4 py-2 shadow-2xs`) dengan ikon kaca pembesar, placeholder _"Cari publikasi ilmiah..."_, serta badge shortcut **`Ctrl + K`** di sisi kanan. Menekan `Ctrl + K` membuka modal pencarian cepat (_Command Palette_).
4. **Kanan (Live Date-Time & Notifikasi):**
    - Widget waktu _real-time_ rata kanan: baris atas tanggal format Indonesia (`Jumat, 29 Mei 2026` — `text-[11px] text-slate-400`), baris bawah jam digital (`11.30.29 AM` — `text-xs font-bold text-slate-700 tabular-nums`).
    - Tombol ikon lonceng bulat (`w-10 h-10 rounded-full bg-white border border-slate-200/80`) dengan titik indikator merah/amber jika terdapat permintaan klaim publikasi (`status_klaim = 'pending'`) atau ajuan baru.

### 2.2 Left Sidebar (Collapsible + 2-Column Tile Grid)

- **Lebar:** `w-64` (256px) saat _expanded_, dan `w-20` (80px) saat _collapsed_ dengan transisi halus.
- **Baris Kontrol Atas:** Tombol ikon _collapse/expand_ sidebar di kiri (`rounded-xl border border-slate-200 bg-white/70 p-2`) dan tombol opsi `...` di kanan.
- **Blok Profil Pengguna (Saat Expanded):**
    - Foto profil bulat (`w-20 h-20 rounded-full object-cover ring-4 ring-white shadow-sm mx-auto`).
    - Sapaan `Hello {auth.user.name}` (`text-sm font-semibold text-slate-800 mt-3 text-center`) dan email pengguna (`text-xs text-slate-400 text-center truncate`).
- **Navigasi 2 Kolom (`grid-cols-2`):**
    - Dibungkus kontainer berbingkai tipis (`rounded-2xl border border-slate-200/80 bg-[#F7F8FA] p-1`).
    - Setiap menu berupa **kotak vertikal membulat** dengan ikon di atas (`w-5 h-5 mb-2`) dan label di bawah (`text-xs font-medium`).
    - **State Tidak Aktif:** Latar menyatu, ikon dan teks berwarna `text-slate-400 hover:text-slate-700`, dipisahkan garis _hairline_ tipis.
    - **State Aktif (Elevated Pop-out Tile):** Berubah menjadi kartu putih solid (`bg-white rounded-2xl shadow-md shadow-slate-200/70 scale-[1.03] z-10`) dengan ikon dan label berwarna aksen utama (`text-[var(--color-primary)] font-semibold`).
    - **Saat Collapsed (`w-20`):** Profil mengecil menjadi avatar mini `w-10 h-10`, dan grid navigasi berubah menjadi 1 kolom ikon vertikal (`grid-cols-1`) dengan _tooltip_ saat di-hover.

### 2.3 Konten di Dalam Main Sheet (`#FFFFFF`)

- **Page Breadcrumb Pill:** Setiap halaman diawali _pill_ penanda halaman di pojok kiri atas (`inline-flex items-center gap-2 rounded-xl bg-slate-100/80 px-3.5 py-1.5 text-xs font-medium text-slate-600`).
- **Kartu Statistik Dashboard:** Grid 3 kolom (`grid-cols-1 md:grid-cols-3 gap-5`), kartu berlatar `bg-slate-50/70 border border-slate-100 rounded-2xl p-5` dengan angka besar (`text-3xl font-bold tabular-nums`), keterangan tren di bawah, dan ikon tren kecil di sudut kanan atas.
- **Tab & Tabel Data:**
    - Tab horizontal menggunakan garis bawah indikator berwarna `var(--color-primary)` (`border-b-2`).
    - Tabel dibungkus area `bg-slate-50/50 rounded-2xl p-2`, header kolom huruf kapital kecil (`text-[11px] font-semibold tracking-wider text-slate-400 uppercase`), baris tanpa garis vertikal, dan badge kode berbentuk kapsul lembut (`bg-blue-50 text-blue-600 rounded-full px-3 py-0.5 text-xs font-medium`).

### 2.4 Optional Right Contextual Sidebar (`#F7F8FA`)

- Lebar `w-72` (288px) di layar `xl`, berisi:
    - Tombol aksi utama lebar penuh (`w-full rounded-2xl bg-[var(--color-primary)] hover:bg-[var(--color-primary-hover)] text-white font-semibold py-3.5 shadow-sm`).
    - Kartu informasi pendukung (`rounded-2xl bg-white/80 border border-slate-200/70 p-4 text-xs text-slate-500 leading-relaxed`) dengan ikon info di sisi kiri.

---

## 3. Floating Appearance & Accessibility Customizer

Wajib tersedia komponen global `<ThemeCustomizer />` berupa tombol mengambang (`fixed bottom-6 right-6 z-50`) berbentuk lingkaran dengan ikon pengaturan/palet yang membuka panel pengaturan tampilan dan menyimpan preferensi ke `localStorage` (diterapkan ke atribut `<html>` dan CSS Custom Properties):

1. **Gaya Tampilan (`data-theme-style`):**
    - `default`: Kanvas `#F7F8FA`, Sheet `#FFFFFF` (Default sesuai _mockup_).
    - `glass`: Latar belakang gradasi lembut (`mesh gradient`) dengan panel _glassmorphism_ (`bg-white/70 backdrop-blur-xl border-white/50`).
    - `dark`: Dark Mode modern (`#0B1120` outer canvas, `#1E293B` content sheet, teks `slate-100`).
    - `contrast`: High Contrast untuk aksesibilitas (`#000000` latar, `#FFFFFF` teks/border tegas `2px`, tanpa transparansi).
2. **Tema Warna Aksen (`--color-primary`):**
    - **Royal Blue (Default):** `#2563EB` (Hover: `#1D4ED8`, Soft: `#EFF6FF`)
    - **Emerald Akademik:** `#059669` (Hover: `#047857`, Soft: `#ECFDF5`)
    - **Indigo Kampus:** `#4F46E5` (Hover: `#4338CA`, Soft: `#EEF2FF`)
    - **Amber Gold:** `#D97706` (Hover: `#B45309`, Soft: `#FFFBEB`)
    - **Crimson Rose:** `#E11D48` (Hover: `#BE123C`, Soft: `#FFF1F2`)
3. **Jenis Font (`--font-family`):**
    - `Poppins` (Default)
    - `Inter`
    - `Plus Jakarta Sans`
    - `Atkinson Hyperlegible` (Font khusus keterbacaan/aksesibilitas)
4. **Ukuran Font (`html` root font-size):**
    - `Kecil` (`14px` / `90%`), `Normal` (`16px` / `100%`), `Besar` (`17.5px` / `110%`), `Ekstra Besar` (`19px` / `120%`).
5. **Pengaturan Aksesibilitas Tambahan:**
    - **Kurangi Animasi (`reduce-motion`):** Menonaktifkan animasi AOS, GSAP, dan transisi dekoratif.
    - **Garis Bawah Tautan (`underline-links`):** Menambahkan garis bawah tegas pada seluruh elemen `<a>` dan `<Link>`.
    - **Spasi Huruf Lebar (`wide-spacing`):** Meningkatkan `letter-spacing` dan `line-height` untuk kenyamanan membaca abstrak panjang.
    - Tombol **Reset Pengaturan** untuk mengembalikan semua konfigurasi ke nilai awal.

---

## 4. Sistem Animasi (AOS, GSAP, & Micro-Interactions)

Seluruh animasi wajib mengecek status `reduceMotion` dari pengaturan aksesibilitas sebelum dijalankan:

1. **AOS (Animate On Scroll):**
    - Digunakan pada halaman publik (_Beranda_, _Katalog Publikasi_, _Tentang_) untuk kemunculan kartu publikasi dan bagian informasi (`data-aos="fade-up"`, `duration: 600`, `once: true`).
2. **GSAP (GreenSock Animation Platform):**
    - Digunakan untuk koreografi masuk elemen _Dashboard_ (stagger kartu statistik KPI saat halaman dimuat) dan animasi penghitung angka (_counter-up_) pada metrik total publikasi/mahasiswa.
3. **Micro-Interactions (TailwindCSS):**
    - Efek elevasi lembut saat hover pada kartu publikasi (`transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md`).
    - Efek tekan tombol (`active:scale-[0.98]`) dan transisi halus `duration-300` saat _collapse/expand_ sidebar atau membuka modal `Ctrl + K`.

---

## 5. Indikator Status Reusable (`StatusBadge.jsx`)

- **Validasi Publikasi (`status_validasi`):**
    - `pending`: `bg-amber-50 text-amber-700 border-amber-200` — **Menunggu Validasi**
    - `approved`: `bg-emerald-50 text-emerald-700 border-emerald-200` — **Tervalidasi**
    - `revisi`: `bg-rose-50 text-rose-700 border-rose-200` — **Perlu Revisi**
- **Klaim Penulis (`status_klaim`):**
    - `pending`: `bg-sky-50 text-sky-700 border-sky-200` — **Menunggu Klaim**
    - `claimed`: `bg-emerald-50 text-emerald-700 border-emerald-200` — **Terklaim**
    - `rejected`: `bg-slate-100 text-slate-600 border-slate-200` — **Ditolak**
