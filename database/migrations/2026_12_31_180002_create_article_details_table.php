<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_details', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->primary('publication_id');
            $table->foreignId('article_type_id')->nullable()->constrained('article_types')->restrictOnDelete();
            $table->string('journal_name', 255)->nullable();
            $table->string('publisher', 255)->nullable();
            $table->string('issn', 9)->nullable();
            $table->string('eissn', 9)->nullable();
            $table->string('volume', 50)->nullable();
            $table->string('issue', 50)->nullable();
            $table->string('pages', 50)->nullable();
            $table->string('doi', 255)->nullable();
            $table->date('publication_date')->nullable();
            $table->string('indexing', 150)->nullable();
            $table->text('publication_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_details');
    }
};
