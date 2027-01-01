<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table): void {
            $table->enum('type', [
                'article',
                'book',
                'hki',
            ])->change();

            $table->enum('status', [
                'draft',
                'submitted',
                'under_review',
                'revision_required',
                'approved',
                'rejected',
            ])->default('draft')->change();
        });
    }

    public function down(): void
    {
        // Constraint ENUM merupakan bagian dari struktur asli tabel.
    }
};
