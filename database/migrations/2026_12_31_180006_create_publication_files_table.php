<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('category', 50);
            $table->string('original_name');
            $table->string('path', 500);
            $table->string('disk', 50);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64);
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->unique(['disk', 'path']);
            $table->index(['publication_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_files');
    }
};
