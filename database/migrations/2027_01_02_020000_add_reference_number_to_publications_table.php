<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table): void {
            $table->string('reference_number', 11)->nullable()->after('id');
        });

        DB::table('publications')
            ->select(['id', 'type'])
            ->orderBy('id')
            ->chunkById(100, function ($publications): void {
                foreach ($publications as $publication) {
                    $prefix = match ($publication->type) {
                        'article' => 'art',
                        'book' => 'buk',
                        'hki' => 'hki',
                        default => throw new RuntimeException(
                            'Jenis publikasi tidak dikenal saat membuat nomor permohonan.',
                        ),
                    };

                    do {
                        $referenceNumber = $prefix.random_int(10000000, 99999999);
                    } while (DB::table('publications')->where('reference_number', $referenceNumber)->exists());

                    DB::table('publications')
                        ->where('id', $publication->id)
                        ->update(['reference_number' => $referenceNumber]);
                }
            });

        Schema::table('publications', function (Blueprint $table): void {
            $table->unique('reference_number');
        });
    }

    public function down(): void
    {
        Schema::table('publications', function (Blueprint $table): void {
            $table->dropUnique(['reference_number']);
            $table->dropColumn('reference_number');
        });
    }
};
