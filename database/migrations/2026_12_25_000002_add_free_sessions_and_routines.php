<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CUS-01..05 (docs/02 §3.12): sesi bebas dari rutinitas buatan pengguna, di luar urutan program.
        Schema::table('workout_sessions', function (Blueprint $t) {
            $t->string('kind', 10)->default('program')->after('program_id');
            $t->unsignedInteger('sequence_no')->nullable()->change(); // NULL untuk sesi bebas; unik hanya untuk sesi program
            $t->foreignId('routine_id')->nullable()->after('kind');
        });

        Schema::create('routines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->timestamps();
        });

        Schema::create('routine_exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('routine_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exercise_id')->constrained('exercises');
            $t->unsignedTinyInteger('position');
            $t->unsignedTinyInteger('sets');
            $t->unsignedSmallInteger('reps');
            $t->unsignedSmallInteger('rest_seconds');
        });

        Schema::table('workout_sessions', fn (Blueprint $t) => $t->foreign('routine_id')->references('id')->on('routines')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('workout_sessions', function (Blueprint $t) {
            $t->dropForeign(['routine_id']);
            $t->dropColumn(['kind', 'routine_id']);
        });
        Schema::dropIfExists('routine_exercises');
        Schema::dropIfExists('routines');
    }
};
