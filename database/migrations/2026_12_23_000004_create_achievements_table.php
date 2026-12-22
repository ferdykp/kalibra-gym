<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pencapaian yang tidak bisa hilang (bukan streak; docs/05 §1).
        Schema::create('achievements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('code', 40);
            $t->foreignId('workout_session_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
