<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_details', function (Blueprint $table) {
            $table->unsignedTinyInteger('sinta_rank')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('article_details', function (Blueprint $table) {
            $table->dropColumn('sinta_rank');
        });
    }
};
