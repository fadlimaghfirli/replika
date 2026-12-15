# Product Requirements Document (PRD) — REPLIKA

## 1. Ringkasan Produk

**REPLIKA (Repositori Publikasi Ilmiah Mahasiswa)** adalah aplikasi web berbasis Single Page Application (SPA) untuk mendokumentasikan, memvalidasi, dan memublikasikan karya ilmiah mahasiswa Program Studi Pendidikan Informatika secara terpusat dan terstruktur.

---

## 2. Aktor & Matriks Hak Akses (Berdasarkan Use Case Diagram)

| Aktor                  | Autentikasi                     | Hak Akses & Fitur Utama                                                                                                                                                                                                                        |
| :--------------------- | :------------------------------ | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Pengunjung (Guest)** | Tanpa Login                     | Melihat daftar publikasi berstatus `approved`, mencari & memfilter publikasi, melihat detail metadata, dan mengunduh berkas publikasi.                                                                                                         |
| **Mahasiswa**          | Wajib Login (`role: mahasiswa`) | Mengelola profil pribadi (NIM, angkatan, foto), mengunggah publikasi baru beserta lampiran berkas, memperbaiki ajuan berstatus `revisi`, melihat daftar publikasi, serta merespons notifikasi klaim publikasi sebagai rekan penulis.           |
| **Dosen**              | Wajib Login (`role: dosen`)     | Mengelola profil pribadi (NIDN, bidang riset, foto), melihat daftar publikasi, mencari publikasi, serta merespons pesan/notifikasi klaim publikasi (sebagai pembimbing / _co-author_).                                                         |
| **Admin**              | Wajib Login (`role: admin`)     | Mengelola data master (`bidang_ilmu`, `jenis_publikasi`, `penerbit_jurnal`), mengelola data pengguna (Mahasiswa, Dosen, Admin), mengelola seluruh data publikasi, dan memvalidasi ajuan publikasi mahasiswa (`approved` / `revisi` + catatan). |

---

## 3. Spesifikasi Alur Fungsional (Berdasarkan Activity Diagram)

### 3.1 Autentikasi & Sesi Pengguna (`Activity Diagram Login`)

- Pengguna mengakses halaman utama publik dan memilih menu **Login**.
- Sistem memvalidasi kredensial (`email` dan `password`).
- Jika gagal, sistem menampilkan pesan kesalahan validasi pada form login.
- Jika berhasil, sistem membuat sesi autentikasi dan mengarahkan pengguna ke **Dashboard** sesuai `role` masing-masing.

### 3.2 Pencarian & Unduh Publikasi (`Activity Diagram Pencarian Publikasi`)

- Dapat diakses oleh **Guest** maupun pengguna terautentikasi di halaman Katalog Repositori.
- Sistem hanya menampilkan publikasi dengan `status_validasi = 'approved'`.
- Pengguna memasukkan kata kunci pencarian (mencocokkan `judul`, `abstrak`, `kata_kunci`, atau nama `author`) serta filter opsional (`bidang_ilmu_id`, `jenis_publikasi_id`, `tahun_terbit`).
- Jika tidak ditemukan, sistem menampilkan state kosong yang informatif dan tetap mempertahankan antarmuka pencarian.
- Jika ditemukan, sistem menampilkan daftar hasil pencarian lengkap dengan tautan detail dan tombol unduh berkas (`dokumen_publikasis`).

### 3.3 Unggah Publikasi Ilmiah (`Activity Diagram Unggah Publikasi Ilmiah`)

- Diakses oleh **Mahasiswa** melalui menu **Unggah Publikasi**.
- Mahasiswa mengisi metadata wajib: `judul`, `abstrak`, `kata_kunci`, `bidang_ilmu_id`, `jenis_publikasi_id`, `tahun_terbit`, serta metadata opsional: `penerbit_jurnal_id`, `doi`, `url_publikasi`.
- Mahasiswa menentukan daftar penulis (`authors`) beserta `urutan_author`:
    - Pengunggah otomatis tercatat dengan `status_klaim = 'claimed'`.
    - Penulis pendamping (Mahasiswa lain atau Dosen Pembimbing yang dipilih dari daftar pengguna) otomatis mendapatkan record `authors` dengan `status_klaim = 'pending'`.
- Mahasiswa melampirkan minimal 1 file dokumen (`dokumen_publikasis`, format PDF maksimal 10MB).
- Sistem memvalidasi kelengkapan form dan format file; jika lolos, data disimpan dengan `status_validasi = 'pending'`.
- Jika status validasi dikembalikan Admin menjadi `'revisi'`, Mahasiswa dapat menyunting metadata/berkas dan mengirim ulang ajuan (`status_validasi` kembali menjadi `'pending'`).

### 3.4 Klaim Publikasi (`Activity Diagram Klaim Publikasi`)

- Berlaku bagi **Mahasiswa** dan **Dosen** yang ditandai sebagai penulis pendamping pada sebuah publikasi (`authors.status_klaim = 'pending'`).
- Pengguna membuka menu **Pesan Masuk / Notifikasi** untuk melihat daftar permintaan klaim publikasi yang belum dikonfirmasi.
- Pengguna memilih salah satu pesan untuk meninjau **Halaman Detail Publikasi**.
- Pengguna menekan tombol **Klaim Publikasi** (atau **Tolak Klaim**).
- Sistem memperbarui `authors.status_klaim` menjadi `'claimed'` di database dan menampilkan karya ilmiah tersebut pada portofolio/halaman profil pengguna yang bersangkutan.

### 3.5 Validasi Dokumen Publikasi (`Activity Diagram Validasi Dokumen`)

- Diakses oleh **Admin** melalui menu **Daftar Ajuan Mahasiswa**.
- Sistem menampilkan daftar publikasi yang masuk (dapat difilter berdasarkan status `pending`, `revisi`, `approved`).
- Admin membuka **Halaman Detail Publikasi** untuk memeriksa metadata, daftar penulis, serta pratinjau/unduhan dokumen PDF terlampir.
- Admin menentukan keputusan status (`approved` atau `revisi`) dan mengisi `catatan` evaluasi.
- Sistem menyimpan `status_validasi`, `catatan`, dan `admin_id` ke tabel `publikasis`. Publikasi berstatus `approved` langsung tayang di katalog publik.

### 3.6 Manajemen Data Master & Pengguna (Admin)

- **Data Master:** CRUD penuh untuk `bidang_ilmus`, `jenis_publikasis`, dan `penerbit_jurnals` (dilengkapi proteksi agar data yang masih dipakai publikasi tidak terhapus sembarangan).
- **Data Pengguna:** CRUD akun `users` beserta profil relasinya (`mahasiswas`, `dosens`, `admins`), termasuk fitur reset password dan pengaturan role.
