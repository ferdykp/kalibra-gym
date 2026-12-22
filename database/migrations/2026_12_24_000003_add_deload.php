<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DEL-01..03: minggu deload terjadwal untuk level menengah/mahir.
return new class extends Migration
{
    public function up(): void
    {
        // hasColumn: aman dijalankan ulang bila percobaan sebelumnya berhenti di tengah
        if (! Schema::hasColumn('programs', 'deload_every')) {
            Schema::table('programs', fn (Blueprint $t) => $t->unsignedTinyInteger('deload_every')->nullable()->after('split'));
        }
        if (! Schema::hasColumn('workout_sessions', 'deload')) {
            Schema::table('workout_sessions', fn (Blueprint $t) => $t->boolean('deload')->default(false)->after('phase'));
        }
    }

    public function down(): void
    {
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn('deload_every'));
        Schema::table('workout_sessions', fn (Blueprint $t) => $t->dropColumn('deload'));
    }
};
