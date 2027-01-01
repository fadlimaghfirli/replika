<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_details', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->primary('publication_id');
            $table->foreignId('book_type_id')->nullable()->constrained('book_types')->restrictOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->string('eisbn', 20)->nullable();
            $table->string('publisher', 255)->nullable();
            $table->string('publisher_city', 150)->nullable();
            $table->string('edition', 100)->nullable();
            $table->unsignedInteger('page_count')->nullable();
            $table->string('language', 100)->nullable();
            $table->date('publication_date')->nullable();
            $table->text('publication_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_details');
    }
};
