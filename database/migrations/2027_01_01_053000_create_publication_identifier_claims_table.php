<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No submission endpoint existed before this migration. Do not silently
        // leave manually imported or legacy active publications unprotected.
        if (DB::table('publications')->whereIn('status', ['submitted', 'under_review', 'revision_required', 'approved'])->exists()) {
            throw new RuntimeException('Terdapat publikasi non-draft aktif. Rekonsiliasi identitas publikasi sebelum migrasi klaim.');
        }

        Schema::create('publication_identifier_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->string('identifier_type', 20);
            $table->text('normalized_value');
            $table->char('identifier_hash', 64);
            $table->timestamp('created_at');
            $table->index('publication_id');

            // A fixed-length lowercase SHA-256 avoids text collation and index
            // length differences between MySQL and SQLite.
            $table->unique(['identifier_type', 'identifier_hash'], 'publication_identifier_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_identifier_claims');
    }
};
