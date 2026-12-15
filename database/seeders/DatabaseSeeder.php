<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\Dosen;
use App\Models\JenisPublikasi;
use App\Models\Mahasiswa;
use App\Models\PenerbitJurnal;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $adminUser = User::updateOrCreate(
                ['email' => 'admin@replika.test'],
                [
                    'name' => 'Administrator REPLIKA',
                    'password' => 'password',
                    'role' => 'admin',
                    'email_verified_at' => now(),
                ],
            );
            $dosenUser = User::updateOrCreate(
                ['email' => 'dosen@replika.test'],
                [
                    'name' => 'Dr. Rina Puspitasari, M.Pd.',
                    'password' => 'password',
                    'role' => 'dosen',
                    'email_verified_at' => now(),
                ],
            );
            $mahasiswaUser = User::updateOrCreate(
                ['email' => 'mahasiswa@replika.test'],
                [
                    'name' => 'Andi Pratama',
                    'password' => 'password',
                    'role' => 'mahasiswa',
                    'email_verified_at' => now(),
                ],
            );
            $mahasiswaKeduaUser = User::updateOrCreate(
                ['email' => 'mahasiswa2@replika.test'],
                [
                    'name' => 'Siti Nurhaliza',
                    'password' => 'password',
                    'role' => 'mahasiswa',
                    'email_verified_at' => now(),
                ],
            );

            $admin = Admin::updateOrCreate(
                ['user_id' => $adminUser->id],
                [
                    'nip' => '198705152010011001',
                    'nama' => 'Administrator REPLIKA',
                ],
            );
            Dosen::updateOrCreate(
                ['user_id' => $dosenUser->id],
                [
                    'nidn' => '0015088703',
                    'nama' => 'Dr. Rina Puspitasari, M.Pd.',
                    'bidang_riset' => 'Rekayasa Perangkat Lunak dan Sistem Informasi',
                ],
            );
            Mahasiswa::updateOrCreate(
                ['user_id' => $mahasiswaUser->id],
                [
                    'nim' => '2201010001',
                    'nama' => 'Andi Pratama',
                    'angkatan' => '2022',
                ],
            );
            Mahasiswa::updateOrCreate(
                ['user_id' => $mahasiswaKeduaUser->id],
                [
                    'nim' => '2201010002',
                    'nama' => 'Siti Nurhaliza',
                    'angkatan' => '2022',
                ],
            );

            $bidangIlmus = [];
            foreach ([
                ['nama_bidang' => 'Rekayasa Perangkat Lunak', 'kode' => 'SE-01'],
                ['nama_bidang' => 'Kecerdasan Buatan', 'kode' => 'AI-02'],
                ['nama_bidang' => 'Sistem Informasi', 'kode' => 'IS-03'],
                ['nama_bidang' => 'Keamanan Siber', 'kode' => 'CS-04'],
                ['nama_bidang' => 'Jaringan Komputer', 'kode' => 'NW-05'],
            ] as $bidangIlmu) {
                $bidangIlmus[$bidangIlmu['nama_bidang']] = BidangIlmu::updateOrCreate(
                    ['nama_bidang' => $bidangIlmu['nama_bidang']],
                    ['kode' => $bidangIlmu['kode']],
                );
            }

            $jenisPublikasis = [];
            foreach ([
                'Artikel Jurnal Nasional',
                'Artikel Jurnal Internasional',
                'Prosiding Seminar Nasional',
                'Prosiding Seminar Internasional',
            ] as $namaJenis) {
                $jenisPublikasis[$namaJenis] = JenisPublikasi::updateOrCreate(
                    ['nama_jenis' => $namaJenis],
                );
            }

            $penerbitJurnals = [];
            foreach ([
                [
                    'nama_jurnal' => 'Jurnal Inovasi Pendidikan Informatika',
                    'akreditasi' => 'SINTA 2',
                    'institusi' => 'Asosiasi Pendidikan Informatika Indonesia',
                ],
                [
                    'nama_jurnal' => 'Jurnal Teknologi dan Pembelajaran Digital',
                    'akreditasi' => 'SINTA 3',
                    'institusi' => 'Universitas Pendidikan Nusantara',
                ],
                [
                    'nama_jurnal' => 'Jurnal Sistem dan Media Komputasi',
                    'akreditasi' => 'SINTA 4',
                    'institusi' => 'Sekolah Tinggi Teknologi Informatika',
                ],
            ] as $penerbitJurnal) {
                $penerbitJurnals[$penerbitJurnal['akreditasi']] = PenerbitJurnal::updateOrCreate(
                    ['nama_jurnal' => $penerbitJurnal['nama_jurnal']],
                    [
                        'akreditasi' => $penerbitJurnal['akreditasi'],
                        'institusi' => $penerbitJurnal['institusi'],
                    ],
                );
            }

            $publikasis = [
                [
                    'judul' => 'Pengembangan Repositori Publikasi Ilmiah Mahasiswa Berbasis Web',
                    'bidang_ilmu' => 'Rekayasa Perangkat Lunak',
                    'jenis_publikasi' => 'Artikel Jurnal Nasional',
                    'penerbit' => 'SINTA 3',
                    'tahun_terbit' => 2025,
                    'status_validasi' => 'approved',
                    'catatan' => 'Metadata dan dokumen telah diverifikasi oleh admin.',
                    'doi' => '10.12345/replika.2025.001',
                    'url_publikasi' => 'https://journal.example.org/replika/2025/001',
                    'abstrak' => 'Penelitian ini mengembangkan repositori publikasi ilmiah mahasiswa berbasis web untuk mendukung pengelolaan metadata, validasi karya, dan akses terbuka pada lingkungan Program Studi Pendidikan Informatika.',
                    'kata_kunci' => 'repositori ilmiah, publikasi mahasiswa, aplikasi web',
                    'authors' => [
                        ['user_id' => $mahasiswaUser->id, 'urutan_author' => 1, 'status_klaim' => 'claimed'],
                        ['user_id' => $dosenUser->id, 'urutan_author' => 2, 'status_klaim' => 'claimed'],
                    ],
                    'dokumen' => [
                        'nama_file' => 'artikel-repositori-ilmiah.pdf',
                        'file_path' => 'publikasi/demo/artikel-repositori-ilmiah.pdf',
                    ],
                ],
                [
                    'judul' => 'Pemanfaatan Model Pembelajaran Mesin untuk Analisis Hasil Belajar',
                    'bidang_ilmu' => 'Kecerdasan Buatan',
                    'jenis_publikasi' => 'Artikel Jurnal Internasional',
                    'penerbit' => 'SINTA 2',
                    'tahun_terbit' => 2026,
                    'status_validasi' => 'pending',
                    'catatan' => null,
                    'doi' => null,
                    'url_publikasi' => null,
                    'abstrak' => 'Studi ini mengevaluasi pemanfaatan model pembelajaran mesin untuk mengidentifikasi pola hasil belajar dan memberikan dukungan pengambilan keputusan bagi pendidik pada program studi informatika.',
                    'kata_kunci' => 'pembelajaran mesin, hasil belajar, pendidikan informatika',
                    'authors' => [
                        ['user_id' => $mahasiswaUser->id, 'urutan_author' => 1, 'status_klaim' => 'claimed'],
                        ['user_id' => $dosenUser->id, 'urutan_author' => 2, 'status_klaim' => 'pending'],
                    ],
                    'dokumen' => [
                        'nama_file' => 'analisis-hasil-belajar.pdf',
                        'file_path' => 'publikasi/demo/analisis-hasil-belajar.pdf',
                    ],
                ],
                [
                    'judul' => 'Evaluasi Keamanan Informasi pada Sistem Akademik Berbasis Web',
                    'bidang_ilmu' => 'Keamanan Siber',
                    'jenis_publikasi' => 'Prosiding Seminar Nasional',
                    'penerbit' => 'SINTA 4',
                    'tahun_terbit' => 2024,
                    'status_validasi' => 'revisi',
                    'catatan' => 'Lengkapi uraian metode pengujian dan sesuaikan metadata daftar pustaka sebelum mengirim ulang.',
                    'doi' => null,
                    'url_publikasi' => null,
                    'abstrak' => 'Penelitian ini meninjau penerapan kontrol keamanan informasi pada sistem akademik berbasis web dan menyusun rekomendasi perbaikan yang relevan untuk institusi pendidikan.',
                    'kata_kunci' => 'keamanan informasi, sistem akademik, aplikasi web',
                    'authors' => [
                        ['user_id' => $mahasiswaKeduaUser->id, 'urutan_author' => 1, 'status_klaim' => 'claimed'],
                        ['user_id' => $dosenUser->id, 'urutan_author' => 2, 'status_klaim' => 'pending'],
                    ],
                    'dokumen' => [
                        'nama_file' => 'evaluasi-keamanan-sistem-akademik.pdf',
                        'file_path' => 'publikasi/demo/evaluasi-keamanan-sistem-akademik.pdf',
                    ],
                ],
            ];

            foreach ($publikasis as $data) {
                $publikasi = Publikasi::updateOrCreate(
                    ['judul' => $data['judul']],
                    [
                        'bidang_ilmu_id' => $bidangIlmus[$data['bidang_ilmu']]->id,
                        'jenis_publikasi_id' => $jenisPublikasis[$data['jenis_publikasi']]->id,
                        'penerbit_jurnal_id' => $penerbitJurnals[$data['penerbit']]->id,
                        'admin_id' => $data['status_validasi'] === 'pending' ? null : $admin->id,
                        'judul' => $data['judul'],
                        'abstrak' => $data['abstrak'],
                        'kata_kunci' => $data['kata_kunci'],
                        'doi' => $data['doi'],
                        'url_publikasi' => $data['url_publikasi'],
                        'tahun_terbit' => $data['tahun_terbit'],
                        'status_validasi' => $data['status_validasi'],
                        'catatan' => $data['catatan'],
                    ],
                );

                foreach ($data['authors'] as $author) {
                    Author::updateOrCreate(
                        [
                            'publikasi_id' => $publikasi->id,
                            'user_id' => $author['user_id'],
                        ],
                        [
                            'urutan_author' => $author['urutan_author'],
                            'status_klaim' => $author['status_klaim'],
                        ],
                    );
                }

                DokumenPublikasi::updateOrCreate(
                    [
                        'publikasi_id' => $publikasi->id,
                        'tipe_dokumen' => 'naskah_artikel',
                    ],
                    [
                        'nama_file' => $data['dokumen']['nama_file'],
                        'file_path' => $data['dokumen']['file_path'],
                    ],
                );
            }
        });
    }
}
