<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// EXP-05: Push/Pull/Legs butuh jenis sesi ketiga (C); enum A/B diganti string 1 huruf.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workout_sessions', fn (Blueprint $t) => $t->string('session_type', 1)->change());
        Schema::table('movement_slots', fn (Blueprint $t) => $t->string('session_type', 1)->change());
    }

    public function down(): void
    {
        Schema::table('workout_sessions', fn (Blueprint $t) => $t->enum('session_type', ['A', 'B'])->change());
        Schema::table('movement_slots', fn (Blueprint $t) => $t->enum('session_type', ['A', 'B', '*'])->change());
    }
};
