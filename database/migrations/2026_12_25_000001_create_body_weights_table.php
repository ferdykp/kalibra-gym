<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Log berat badan (docs/07 §2.x, US-32): satu angka per hari per pengguna.
        Schema::create('body_weights', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('measured_on');
            $t->decimal('weight_kg', 5, 1);
            $t->timestamps();
            $t->unique(['user_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_weights');
    }
};
