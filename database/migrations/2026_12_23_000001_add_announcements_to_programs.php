<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $t) {
            $t->unsignedTinyInteger('phase_announced')->default(1)->after('current_phase'); // fase terakhir yang sudah diumumkan ke pengguna
            $t->timestamp('graduation_seen_at')->nullable()->after('graduated_at');           // layar kelulusan tampil sekali (STR-07)
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $t) {
            $t->dropColumn(['phase_announced', 'graduation_seen_at']);
        });
    }
};
