<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['article', 'book', 'hki']);
            $table->string('title', 500)->nullable();
            $table->text('abstract')->nullable();
            $table->json('keywords')->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_for')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'submitted', 'under_review', 'revision_required', 'approved', 'rejected'])->default('draft');
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->timestamp('author_consent_confirmed_at')->nullable();
            $table->foreignId('author_consent_confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['submitted_for', 'status']);
            $table->index(['status', 'published_at']);
            $table->index('publication_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
