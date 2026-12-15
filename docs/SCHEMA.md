# Database Schema Specification — REPLIKA

Database: `replika` (MySQL 8.4.3)  
Konvensi: Menggunakan primary key `id` (`BIGINT UNSIGNED AUTO_INCREMENT`) dan kolom `created_at`, `updated_at` (`timestamps`) standar Laravel.

---

## 1. Daftar Tabel & Struktur Kolom

### 1.1 `users` (Entitas ERD: `user`)

Tabel utama autentikasi bawaan Laravel Breeze yang diperluas dengan atribut `role`.
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `name` | `varchar(255)` | Nama tampilan akun |
| `email` | `varchar(255)` | Unique, Not Null |
| `email_verified_at` | `timestamp` | Nullable |
| `password` | `varchar(255)` | Hashed password |
| `role` | `enum('admin', 'dosen', 'mahasiswa')` | Default: `'mahasiswa'` |
| `remember_token` | `varchar(100)` | Nullable |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.2 `mahasiswas` (Entitas ERD: `mahasiswa`)

Relasi `1:1` dengan `users` (`role = 'mahasiswa'`).
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `user_id` | `bigint unsigned` | Foreign Key -> `users.id` (`ON DELETE CASCADE`), Unique |
| `nim` | `varchar(30)` | Unique, Not Null |
| `nama` | `varchar(255)` | Not Null |
| `foto` | `varchar(255)` | Nullable (path foto profil) |
| `angkatan` | `year` / `varchar(10)` | Not Null (contoh: `2022`) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.3 `dosens` (Entitas ERD: `dosen`)

Relasi `1:1` dengan `users` (`role = 'dosen'`).
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `user_id` | `bigint unsigned` | Foreign Key -> `users.id` (`ON DELETE CASCADE`), Unique |
| `nidn` | `varchar(30)` | Unique, Not Null |
| `nama` | `varchar(255)` | Not Null (lengkap dengan gelar) |
| `foto` | `varchar(255)` | Nullable |
| `bidang_riset` | `varchar(255)` | Nullable |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.4 `admins` (Entitas ERD: `admin`)

Relasi `1:1` dengan `users` (`role = 'admin'`).
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `user_id` | `bigint unsigned` | Foreign Key -> `users.id` (`ON DELETE CASCADE`), Unique |
| `nip` | `varchar(30)` | Unique, Not Null |
| `nama` | `varchar(255)` | Not Null |
| `foto` | `varchar(255)` | Nullable |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.5 `bidang_ilmus` (Entitas ERD: `bidang_ilmu`)

Data master rumpun/topik keilmuan Pendidikan Informatika.
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `nama_bidang` | `varchar(150)` | Unique, Not Null (contoh: Rekayasa Perangkat Lunak, Media Pembelajaran, Jaringan Komputer) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.6 `jenis_publikasis` (Entitas ERD: `jenis_publikasi`)

Data master kategori luaran ilmiah.
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `nama_jenis` | `varchar(100)` | Unique, Not Null (contoh: Artikel Jurnal Nasional, Prosiding Seminar, Artikel Jurnal Internasional) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.7 `penerbit_jurnals` (Entitas ERD: `penerbit_jurnal`)

Data master wadah publikasi/jurnal tujuan.
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `nama_jurnal` | `varchar(255)` | Not Null |
| `akreditasi` | `varchar(50)` | Nullable (contoh: SINTA 1–6, Scopus, Non-SINTA) |
| `institusi` | `varchar(255)` | Nullable (nama kampus/asosiasi penerbit) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.8 `publikasis` (Entitas ERD: `publikasi`)

Entitas inti penyimpanan metadata karya ilmiah mahasiswa.
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `bidang_ilmu_id` | `bigint unsigned` | Foreign Key -> `bidang_ilmus.id` (`ON DELETE RESTRICT`) |
| `jenis_publikasi_id` | `bigint unsigned` | Foreign Key -> `jenis_publikasis.id` (`ON DELETE RESTRICT`) |
| `penerbit_jurnal_id` | `bigint unsigned` | Nullable, Foreign Key -> `penerbit_jurnals.id` (`ON DELETE SET NULL`) |
| `admin_id` | `bigint unsigned` | Nullable, Foreign Key -> `admins.id` (`ON DELETE SET NULL`) — admin yang memvalidasi |
| `judul` | `varchar(500)` | Not Null |
| `abstrak` | `text` | Not Null |
| `kata_kunci` | `varchar(255)` | Not Null (dipisahkan koma) |
| `doi` | `varchar(150)` | Nullable |
| `url_publikasi` | `varchar(500)` | Nullable (tautan OJS/artikel daring) |
| `tahun_terbit` | `year` | Not Null |
| `status_validasi` | `enum('pending', 'approved', 'revisi')` | Default: `'pending'` |
| `catatan` | `text` | Nullable (catatan revisi/persetujuan dari Admin) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

### 1.9 `authors` (Entitas ERD: `author`)

Tabel penghubung (`N:M` antara `users` dan `publikasis`) yang menyimpan urutan penulis serta status klaim kolaborator (Mahasiswa/Dosen).
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `publikasi_id` | `bigint unsigned` | Foreign Key -> `publikasis.id` (`ON DELETE CASCADE`) |
| `user_id` | `bigint unsigned` | Foreign Key -> `users.id` (`ON DELETE CASCADE`) |
| `urutan_author` | `tinyint unsigned` | Not Null (1 = Penulis Pertama, 2 = Penulis Kedua, dst.) |
| `status_klaim` | `enum('pending', 'claimed', 'rejected')` | Default: `'pending'` (`'claimed'` otomatis bagi pengunggah utama) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |
| _Unique Index_ | `(publikasi_id, user_id)` | Mencegah duplikasi penulis yang sama dalam satu publikasi |

### 1.10 `dokumen_publikasis` (Entitas ERD: `dokumen_publikasi`)

Relasi `1:N` dari `publikasis` untuk menyimpan lampiran berkas (PDF naskah, LoA, dll.).
| Kolom | Tipe Data | Constraint / Keterangan |
| :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary Key |
| `publikasi_id` | `bigint unsigned` | Foreign Key -> `publikasis.id` (`ON DELETE CASCADE`) |
| `nama_file` | `varchar(255)` | Not Null (nama asli berkas yang diunggah) |
| `file_path` | `varchar(500)` | Not Null (path di `storage/app/public/publikasi/...`) |
| `tipe_dokumen` | `varchar(50)` | Not Null (contoh: `'naskah_artikel'`, `'letter_of_acceptance'`, `'lampiran'`) |
| `timestamps` | `timestamp` | `created_at`, `updated_at` |

---

## 2. Urutan Eksekusi Migration

Buat file migration sesuai urutan dependensi Foreign Key berikut:

1. Modifikasi `users` (tambah kolom `role`)
2. `mahasiswas`
3. `dosens`
4. `admins`
5. `bidang_ilmus`
6. `jenis_publikasis`
7. `penerbit_jurnals`
8. `publikasis`
9. `authors`
10. `dokumen_publikasis`
