<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_sessions', function (Blueprint $t) {
            $t->id();
            $t->char('uuid', 36)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('sequence_no');
            $t->enum('session_type', ['A', 'B']);
            $t->unsignedTinyInteger('phase');
            $t->enum('status', ['in_progress', 'finished', 'auto_finished'])->default('in_progress');
            $t->timestamp('started_at');
            $t->timestamp('finished_at')->nullable();
            $t->smallInteger('gap_days')->nullable();
            $t->enum('gap_policy', ['none', 'small', 'large'])->default('none');
            $t->unsignedInteger('estimated_seconds')->default(0);
            $t->unsignedSmallInteger('planned_working_sets')->default(0);
            $t->unsignedSmallInteger('completed_working_sets')->default(0);
            $t->boolean('counted')->default(false);
            $t->timestamp('evaluated_at')->nullable();
            $t->timestamps();
            $t->unique(['program_id', 'sequence_no']);
            $t->index(['user_id', 'started_at']);
            $t->index(['user_id', 'status']);
        });

        Schema::create('session_exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_exercise_id')->nullable()->constrained('program_exercises')->nullOnDelete();
            $t->foreignId('exercise_id')->constrained('exercises');
            $t->foreignId('movement_slot_id')->nullable()->constrained('movement_slots');
            $t->unsignedTinyInteger('position');
            $t->enum('measure_type', ['weight_reps', 'bodyweight_reps', 'time', 'cardio']);
            $t->unsignedTinyInteger('sets_planned');
            $t->unsignedSmallInteger('rep_min');
            $t->unsignedSmallInteger('rep_max');
            $t->decimal('target_weight_kg', 6, 2)->nullable();
            $t->json('target_reps');
            $t->unsignedSmallInteger('rest_seconds');
            $t->unsignedTinyInteger('warmup_sets')->default(0);
            $t->boolean('needs_calibration')->default(false);
            $t->decimal('calibrated_weight_kg', 6, 2)->nullable();
            $t->enum('status', ['pending', 'done', 'skipped', 'swapped'])->default('pending');
            $t->enum('skip_reason', ['user', 'pain'])->nullable();
            $t->foreignId('swapped_to_id')->nullable()->constrained('session_exercises')->nullOnDelete();
            $t->unsignedSmallInteger('cardio_minutes')->nullable();
            $t->decimal('performed_weight_kg', 6, 2)->nullable();
            $t->json('performed_reps')->nullable();
            $t->boolean('is_pr')->default(false);
            $t->timestamps();
            $t->index(['user_id', 'exercise_id', 'workout_session_id']);
        });

        Schema::create('set_logs', function (Blueprint $t) {
            $t->id();
            $t->char('uuid', 36)->unique();
            $t->foreignId('session_exercise_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('set_no');
            $t->enum('kind', ['calibration', 'warmup', 'working']);
            $t->decimal('weight_kg', 6, 2)->nullable();
            $t->unsignedSmallInteger('reps')->nullable();
            $t->enum('reserve', ['6_plus', '4_plus', '2_3', '0_1'])->nullable();
            $t->boolean('technique_flag')->default(false);
            $t->enum('discomfort', ['none', 'uncomfortable', 'pain'])->default('none');
            $t->timestamp('client_at');
            $t->timestamps();
            $t->index(['session_exercise_id', 'kind', 'set_no']);
        });

        Schema::create('session_sync_ops', function (Blueprint $t) {
            $t->char('op_id', 36)->primary();
            $t->foreignId('workout_session_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->enum('result', ['applied', 'skipped']);
            $t->timestamp('processed_at');
        });

        Schema::create('adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_exercise_id')->nullable()->constrained('program_exercises')->nullOnDelete();
            $t->foreignId('workout_session_id')->nullable()->constrained('workout_sessions')->nullOnDelete();
            $t->string('rule_id', 10);
            $t->string('reason_code', 40);
            $t->json('before');
            $t->json('after');
            $t->json('message_params');
            $t->timestamp('created_at')->nullable();
            $t->index(['program_exercise_id', 'created_at']);
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->enum('type', ['swap_after_reset', 'phase_upgrade', 'bodyweight_upgrade', 'frequency_down']);
            $t->foreignId('program_exercise_id')->nullable()->constrained('program_exercises')->nullOnDelete();
            $t->json('payload');
            $t->enum('status', ['open', 'accepted', 'declined', 'expired'])->default('open');
            $t->timestamp('responded_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['offers', 'adjustments', 'session_sync_ops', 'set_logs', 'session_exercises', 'workout_sessions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
