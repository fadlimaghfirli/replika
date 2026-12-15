# GitHub Copilot Instructions — REPLIKA

## Konteks Proyek

- **Nama Sistem:** REPLIKA (Repositori Publikasi Ilmiah Mahasiswa) — Program Studi Pendidikan Informatika.
- **Tujuan:** Luaran Tugas Akhir (Artikel Ilmiah SINTA 3) dan pendaftaran Hak Kekayaan Intelektual (HKI).
- **Tech Stack:** Laravel 13, PHP 8.5, MySQL 8.4, Laravel Breeze (React + Inertia.js, JavaScript `.jsx`), TailwindCSS, Vite.
- **Sumber Kebenaran Utama:** Selalu rujuk `docs/PRD.md` (fitur & role), `docs/SCHEMA.md` (struktur tabel & relasi), dan `docs/DESIGN.md` (aturan UI/UX) sebelum membuat atau mengubah kode.

## Aturan Backend (Laravel 13)

1. **Arsitektur Inertia SPA:** Jangan membuat REST API JSON terpisah kecuali diminta eksplisit. Semua endpoint web harus mengembalikan `Inertia::render('NamaFolder/NamaHalaman', [...])` atau `redirect()->route(...)` dengan flash message.
2. **Validasi:** Selalu pisahkan aturan validasi ke dalam class `App\Http\Requests\...` (FormRequest), jangan menaruh validasi panjang di dalam Controller.
3. **Otorisasi & Role:** Gunakan Middleware atau Policy untuk membatasi akses berdasarkan kolom `users.role` (`admin`, `dosen`, `mahasiswa`). Guest hanya dapat mengakses halaman publik.
4. **Database & Eloquent:**
    - Patuhi nama tabel dan kolom pada `docs/SCHEMA.md`.
    - Selalu gunakan _eager loading_ (`with(...)`) untuk mencegah _N+1 query problem_.
    - Gunakan `DB::transaction()` saat menyimpan data lintas tabel (contoh: menyimpan `publikasis` sekaligus `authors` dan `dokumen_publikasis`).
    - Jangan mengubah file migration lama yang sudah dijalankan; buat file migration baru jika ada penyesuaian skema.
5. **Manajemen File:** Simpan unggahan dokumen PDF publikasi dan foto profil di disk `public` (`storage/app/public/...`) menggunakan `Storage::disk('public')`, dan simpan path relatifnya ke database.

## Aturan Frontend (React + Inertia.js + TailwindCSS)

1. **Ekstensi File:** Gunakan `.jsx` (JavaScript, bukan TypeScript).
2. **Navigasi & Form:**
    - Gunakan `<Link>` dari `@inertiajs/react` untuk navigasi internal SPA (hindari tag `<a href>` biasa untuk rute internal).
    - Gunakan hook `useForm` dari `@inertiajs/react` untuk seluruh pengiriman form, termasuk unggah file (`forceFormData: true`).
3. **Struktur Komponen:**
    - Halaman utama diletakkan di `resources/js/Pages/{Public,Admin,Dosen,Mahasiswa}/...`.
    - Komponen UI yang dapat digunakan ulang (Badge status, Modal konfirmasi, Card publikasi, Search filter, Tabel data) diletakkan di `resources/js/Components/`.
4. **Konsistensi Visual:** Ikuti palet warna, tipografi, dan pola komponen di `docs/DESIGN.md`. Seluruh teks antarmuka pengguna (label, tombol, pesan validasi, notifikasi) wajib menggunakan **Bahasa Indonesia** yang baku dan komunikatif.

5. **Layout Shell & Theme Variables:**
    - Gunakan layout utama `AuthenticatedLayout.jsx` dengan struktur **Unified Frame (`#F7F8FA` / `var(--bg-canvas)`)** + **Main Content Sheet (`#FFFFFF` / `var(--bg-surface)`)**, **Collapsible 2-Column Tile Sidebar**, dan slot opsional `rightSidebar`.
    - Untuk warna aksen utama (tombol primer, menu sidebar aktif, indikator tab, link aktif), selalu gunakan CSS variable `var(--color-primary)` dan `var(--color-primary-hover)` (bukan hardcoded `blue-600`), agar fitur _Floating Theme Customizer_ berfungsi di seluruh halaman.
    - Gunakan ikon dari `lucide-react`.
    - Bungkus root aplikasi dengan komponen global `<ThemeCustomizer />` dan modal pencarian `<CommandSearchModal />` (`Ctrl + K`).
