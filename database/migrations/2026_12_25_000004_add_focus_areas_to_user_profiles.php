<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // FOC-01 (docs/02 §3.14): area fokus pilihan pengguna (json list), NULL/kosong = seimbang.
        Schema::table('user_profiles', fn (Blueprint $t) => $t->json('focus_areas')->nullable()->after('split_preference'));
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $t) => $t->dropColumn('focus_areas'));
    }
};
