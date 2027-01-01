<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hki_details', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->primary('publication_id');
            $table->foreignId('intellectual_property_type_id')->nullable()->constrained('intellectual_property_types')->restrictOnDelete();
            $table->string('application_number', 100)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->date('application_date')->nullable();
            $table->date('registration_date')->nullable();
            $table->text('rights_holder')->nullable();
            $table->string('registration_authority', 255)->nullable();
            $table->text('reference_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hki_details');
    }
};
