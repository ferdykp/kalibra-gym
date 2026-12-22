<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// EXP-01..04: tingkat pengalaman menentukan fase awal dan jenis split (docs/02 §3.8).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', fn (Blueprint $t) => $t->string('experience', 16)->default('none')->after('goal'));
        Schema::table('programs', fn (Blueprint $t) => $t->string('split', 16)->default('full_body')->after('goal'));
        Schema::table('movement_slots', fn (Blueprint $t) => $t->string('split', 16)->default('full_body')->after('session_type'));
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $t) => $t->dropColumn('experience'));
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn('split'));
        Schema::table('movement_slots', fn (Blueprint $t) => $t->dropColumn('split'));
    }
};
