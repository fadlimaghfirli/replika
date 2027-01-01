<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publication_files', function (Blueprint $table): void {
            $table->unsignedInteger('current_version')->default(1);
            $table->foreignId('current_version_uploaded_by')->nullable()->constrained('users')->restrictOnDelete();
        });

        DB::table('publication_files')->whereNull('current_version_uploaded_by')->update([
            'current_version_uploaded_by' => DB::raw('uploaded_by'),
        ]);

        Schema::create('publication_file_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->restrictOnDelete();
            $table->foreignId('publication_file_id')->constrained('publication_files')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('category', 50);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('replaced_by')->constrained('users')->restrictOnDelete();
            $table->string('original_name');
            $table->string('path', 500);
            $table->string('disk', 50);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('checksum', 64);
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['publication_file_id', 'version'], 'publication_file_versions_file_version_unique');
            $table->unique(['disk', 'path'], 'publication_file_versions_disk_path_unique');
            $table->index(['publication_id', 'publication_file_id', 'version'], 'publication_file_versions_history_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_file_versions');

        Schema::table('publication_files', function (Blueprint $table): void {
            $table->dropForeign(['current_version_uploaded_by']);
            $table->dropColumn('current_version');
            $table->dropColumn('current_version_uploaded_by');
        });
    }
};
