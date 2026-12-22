<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movement_slots', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->enum('session_type', ['A', 'B', '*']);
            $t->unsignedTinyInteger('position');
            $t->string('name_id');
            $t->string('pattern', 30);
            $t->unsignedTinyInteger('min_phase');
            $t->unsignedTinyInteger('trim_order')->nullable();
            $t->timestamps();
        });

        Schema::create('slot_candidates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('movement_slot_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('difficulty');
            $t->unsignedTinyInteger('priority');
            $t->enum('measure_type', ['weight_reps', 'bodyweight_reps', 'time', 'cardio']);
            $t->enum('load_type', ['machine_stack', 'cable', 'dumbbell', 'barbell'])->nullable();
            $t->decimal('default_step_kg', 5, 2)->nullable();
            $t->decimal('start_kg', 6, 2)->nullable();
            $t->decimal('min_kg', 6, 2)->nullable();
            $t->timestamps();
            $t->unique(['movement_slot_id', 'exercise_id']);
            $t->index(['movement_slot_id', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_candidates');
        Schema::dropIfExists('movement_slots');
    }
};
