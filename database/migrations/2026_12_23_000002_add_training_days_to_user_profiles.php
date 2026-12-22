<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $t) {
            // Hari latihan pilihan pengguna (ISO 1=Senin … 7=Minggu). Hanya untuk tampilan jadwal;
            // urutan sesi tetap berbasis giliran (STR-03), bukan tanggal.
            $t->json('training_days')->nullable()->after('requested_days_per_week');
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $t) => $t->dropColumn('training_days'));
    }
};
