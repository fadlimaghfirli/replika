<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_status_logs', function (Blueprint $table) {
            $table->boolean('article_manuscript_shows_publication')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('publication_status_logs', function (Blueprint $table) {
            $table->dropColumn('article_manuscript_shows_publication');
        });
    }
};
