<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baris dibuat saat disclaimer disetujui, jadi kolom isian onboarding nullable sampai onboarding selesai.
        Schema::create('user_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->enum('goal', ['fat_loss', 'muscle', 'strength', 'recomposition', 'general', 'endurance'])->nullable();
            $t->unsignedTinyInteger('days_per_week')->nullable();
            $t->unsignedTinyInteger('requested_days_per_week')->nullable();
            $t->unsignedSmallInteger('session_minutes')->nullable();
            $t->unsignedSmallInteger('birth_year')->nullable();
            $t->enum('sex', ['male', 'female'])->nullable();
            $t->unsignedSmallInteger('height_cm')->nullable();
            $t->decimal('weight_kg', 5, 1)->nullable();
            $t->string('timezone', 64)->default('Asia/Jakarta');
            $t->timestamp('disclaimer_accepted_at')->nullable();
            $t->timestamp('onboarded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('user_equipment', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $t->primary(['user_id', 'equipment_id']);
        });

        Schema::create('user_exercise_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $t->enum('status', ['avoid', 'uncomfortable']);
            $t->timestamps();
            $t->unique(['user_id', 'exercise_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_exercise_preferences');
        Schema::dropIfExists('user_equipment');
        Schema::dropIfExists('user_profiles');
    }
};
