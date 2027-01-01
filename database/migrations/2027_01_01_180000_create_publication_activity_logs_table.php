<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('event', ['correction', 'catalog_published', 'catalog_unpublished']);
            $table->text('note')->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['publication_id', 'created_at', 'id'], 'publication_activity_logs_chronology_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_activity_logs');
    }
};
