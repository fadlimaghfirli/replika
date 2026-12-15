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
        Schema::create('penerbit_jurnals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jurnal');
            $table->string('akreditasi', 50)->nullable();
            $table->string('institusi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penerbit_jurnals');
    }
};
