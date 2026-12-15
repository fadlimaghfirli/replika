<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('publikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_ilmu_id')
                ->constrained('bidang_ilmus')
                ->restrictOnDelete();
            $table->foreignId('jenis_publikasi_id')
                ->constrained('jenis_publikasis')
                ->restrictOnDelete();
            $table->foreignId('penerbit_jurnal_id')
                ->nullable()
                ->constrained('penerbit_jurnals')
                ->nullOnDelete();
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();
            $table->string('judul', 500);
            $table->text('abstrak');
            $table->string('kata_kunci');
            $table->string('doi', 150)->nullable();
            $table->string('url_publikasi', 500)->nullable();
            $table->year('tahun_terbit');
            $table->enum('status_validasi', ['pending', 'approved', 'revisi'])
                ->default('pending');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publikasis');
    }
};
