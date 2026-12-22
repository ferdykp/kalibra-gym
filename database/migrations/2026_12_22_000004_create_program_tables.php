<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->enum('status', ['active', 'archived'])->default('active');
            $t->enum('goal', ['fat_loss', 'muscle', 'strength', 'recomposition', 'general', 'endurance']);
            $t->unsignedTinyInteger('days_per_week');
            $t->unsignedSmallInteger('session_minutes');
            $t->string('generator_version', 20);
            $t->json('phase_boundaries');
            $t->unsignedTinyInteger('current_phase')->default(1);
            $t->unsignedInteger('counted_sessions')->default(0);
            $t->unsignedInteger('next_sequence_no')->default(1);
            $t->timestamp('last_session_finished_at')->nullable();
            $t->timestamp('graduated_at')->nullable();
            $t->timestamp('started_at');
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });

        Schema::create('program_exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('movement_slot_id')->constrained('movement_slots');
            $t->foreignId('exercise_id')->constrained('exercises');
            $t->enum('status', ['active', 'replaced'])->default('active');
            $t->foreignId('replaced_by_id')->nullable()->constrained('program_exercises')->nullOnDelete();
            $t->unsignedTinyInteger('assigned_phase');
            $t->enum('measure_type', ['weight_reps', 'bodyweight_reps', 'time', 'cardio']);
            $t->enum('load_type', ['machine_stack', 'cable', 'dumbbell', 'barbell'])->nullable();
            $t->decimal('step_kg', 5, 2)->nullable();
            $t->decimal('min_kg', 6, 2)->nullable();
            $t->decimal('working_weight_kg', 6, 2)->nullable();
            $t->unsignedTinyInteger('sets');
            $t->unsignedSmallInteger('rep_min');
            $t->unsignedSmallInteger('rep_max');
            $t->unsignedSmallInteger('rest_seconds');
            $t->json('target_reps');
            $t->unsignedTinyInteger('fail_streak')->default(0);
            $t->unsignedTinyInteger('reset_count')->default(0);
            $t->unsignedTinyInteger('post_reset_sessions_left')->default(0);
            $t->unsignedTinyInteger('post_reset_fails')->default(0);
            $t->unsignedTinyInteger('heavy_first_set_streak')->default(0);
            $t->unsignedTinyInteger('top_streak')->default(0);
            $t->unsignedTinyInteger('hold_streak')->default(0);
            $t->unsignedTinyInteger('stall_streak')->default(0);
            $t->timestamp('calibrated_at')->nullable();
            $t->decimal('best_weight_kg', 6, 2)->nullable();
            $t->timestamps();
            $t->index(['program_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_exercises');
        Schema::dropIfExists('programs');
    }
};
