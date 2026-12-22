<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SPL-01 (docs/02 §3.13): split pilihan pengguna; NULL = default level.
        Schema::table('user_profiles', fn (Blueprint $t) => $t->string('split_preference', 12)->nullable()->after('experience'));
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $t) => $t->dropColumn('split_preference'));
    }
};
