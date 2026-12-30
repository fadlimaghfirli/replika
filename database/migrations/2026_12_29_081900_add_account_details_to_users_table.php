<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->where('role', 'admin')->count() > 1) {
            throw new RuntimeException('Terdapat lebih dari satu admin. Periksa akun sebelum melanjutkan migrasi.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status', 24)->default('menunggu_aktivasi')->index();
            $table->string('whatsapp_number', 24)->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('recovery_email')->nullable()->unique();
            $table->timestamp('recovery_email_verified_at')->nullable();
        });

        // Pertahankan akses admin dan pengguna lama yang sudah terverifikasi.
        DB::table('users')
            ->where('role', 'admin')
            ->orWhereNotNull('email_verified_at')
            ->update(['account_status' => 'aktif']);

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX users_single_admin ON users (role) WHERE role = 'admin'");
        } else {
            // MySQL mengizinkan banyak nilai NULL pada indeks unik.
            Schema::table('users', function (Blueprint $table) {
                $table->tinyInteger('admin_slot')->nullable()
                    ->virtualAs("CASE WHEN role = 'admin' THEN 1 ELSE NULL END");
                $table->unique('admin_slot', 'users_single_admin');
            });
        }
    }

    public function down(): void
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        Schema::table('users', function (Blueprint $table) use ($sqlite) {
            $table->dropUnique('users_single_admin');

            if (! $sqlite) {
                $table->dropColumn('admin_slot');
            }

            $table->dropIndex(['account_status']);
            $table->dropUnique(['recovery_email']);
            $table->dropColumn([
                'account_status',
                'whatsapp_number',
                'profile_photo_path',
                'recovery_email',
                'recovery_email_verified_at',
            ]);
        });
    }
};
