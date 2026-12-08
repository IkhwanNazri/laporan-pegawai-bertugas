<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log masuk No. KP + kata laluan untuk semua peranan.
     * Akaun perlu diaktifkan (pautan e-mel) sebelum boleh log masuk.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Kolum email sudah wujud dalam DB lama tetapi tiada dalam migration asal
            if (! Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->after('bahagian_id');
            }
            $table->timestamp('diaktifkan_pada')->nullable()->after('password');
            $table->timestamp('kata_laluan_ditukar_pada')->nullable()->after('diaktifkan_pada');
            $table->boolean('wajib_tukar_kata_laluan')->default(false)->after('kata_laluan_ditukar_pada');
        });

        // Superadmin & Admin sudah ada kata laluan yang diketahui: kekal boleh log masuk.
        // Pengguna lain (kata laluan rawak) perlu aktifkan akaun melalui e-mel.
        DB::table('users')->whereIn('role', ['superadmin', 'admin'])->update([
            'diaktifkan_pada' => now(),
            'kata_laluan_ditukar_pada' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['diaktifkan_pada', 'kata_laluan_ditukar_pada', 'wajib_tukar_kata_laluan']);
        });
    }
};
