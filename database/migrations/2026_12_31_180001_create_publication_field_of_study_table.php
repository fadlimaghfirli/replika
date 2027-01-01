<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_field_of_study', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->foreignId('field_of_study_id')->constrained('fields_of_study')->restrictOnDelete();
            $table->primary(['publication_id', 'field_of_study_id']);
            $table->index('field_of_study_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_field_of_study');
    }
};
