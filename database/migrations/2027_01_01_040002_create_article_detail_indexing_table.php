<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_detail_indexing', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained('article_details', 'publication_id')->cascadeOnDelete();
            $table->foreignId('indexing_id')->constrained('indexings')->restrictOnDelete();
            $table->primary(['publication_id', 'indexing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_detail_indexing');
    }
};
