<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class IndonesianFormRequest extends FormRequest
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'email' => 'Masukkan alamat email yang valid.',
            'lowercase' => 'Kolom :attribute harus menggunakan huruf kecil.',
            'unique' => ':attribute sudah digunakan.',
            'max.string' => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
            'max.file' => 'Ukuran :attribute tidak boleh lebih dari :max KB.',
            'digits' => 'Kolom :attribute harus terdiri dari :digits angka.',
            'integer' => 'Kolom :attribute harus berupa angka.',
            'between.numeric' => 'Kolom :attribute harus berada di antara :min dan :max.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'image' => 'Berkas :attribute harus berupa gambar.',
            'mimes' => 'Berkas :attribute harus berformat: :values.',
            'password' => 'Kata sandi belum memenuhi ketentuan keamanan.',
            'min.string' => 'Kolom :attribute minimal terdiri dari :min karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'email' => 'email',
            'password' => 'kata sandi',
            'password_confirmation' => 'konfirmasi kata sandi',
            'nim' => 'NIM',
            'angkatan' => 'angkatan',
            'nidn' => 'NIDN',
            'bidang_riset' => 'bidang riset',
            'nip' => 'NIP',
            'foto' => 'foto profil',
            'nama_bidang' => 'nama bidang ilmu',
            'kode' => 'kode bidang ilmu',
            'nama_jenis' => 'nama jenis publikasi',
            'nama_jurnal' => 'nama jurnal',
            'akreditasi' => 'akreditasi',
            'institusi' => 'institusi',
        ];
    }
}
