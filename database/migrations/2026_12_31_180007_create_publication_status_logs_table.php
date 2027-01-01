<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->enum('from_status', ['draft', 'submitted', 'under_review', 'revision_required', 'approved', 'rejected'])->nullable();
            $table->enum('to_status', ['draft', 'submitted', 'under_review', 'revision_required', 'approved', 'rejected']);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['publication_id', 'created_at', 'id'], 'publication_status_logs_chronology_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_status_logs');
    }
};
