<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// VAR-01: jenis penawaran baru (accessory_rotate); enum diganti string supaya jenis berikutnya tidak perlu migrasi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', fn (Blueprint $t) => $t->string('type', 32)->change());
    }

    public function down(): void
    {
        Schema::table('offers', fn (Blueprint $t) => $t->enum('type', ['phase_upgrade', 'swap_after_reset', 'bodyweight_upgrade', 'frequency_down'])->change());
    }
};
