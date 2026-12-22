<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name_id');
            $t->enum('group', ['mesin', 'kabel', 'beban_bebas', 'cardio', 'lainnya']);
            $t->enum('load_type', ['machine_stack', 'cable', 'dumbbell', 'barbell'])->nullable();
            $t->boolean('default_common')->default(false);
            $t->smallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('muscles', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name_id');
            $t->string('group', 20);
            $t->timestamps();
        });

        Schema::create('exercise_sources', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('url');
            $t->string('license');
            $t->string('commit_sha', 40)->nullable();
            $t->timestamp('imported_at')->nullable();
            $t->unsignedInteger('exercise_count')->default(0);
            $t->timestamps();
        });

        Schema::create('exercises', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exercise_source_id')->nullable()->constrained('exercise_sources');
            $t->string('source_ref', 150)->nullable();
            $t->string('slug', 160)->unique();
            $t->string('name_en', 160);
            $t->string('name_id', 160)->nullable();
            $t->string('category', 30);
            $t->unsignedTinyInteger('level');
            $t->string('force', 10)->nullable();
            $t->string('mechanic', 15)->nullable();
            $t->string('equipment_category', 20);
            $t->json('instructions_en');
            $t->boolean('needs_supervision')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['exercise_source_id', 'source_ref']);
            $t->index('level');
            $t->index('equipment_category');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE exercises ADD FULLTEXT exercises_name_fulltext (name_en, name_id)');
        }

        Schema::create('exercise_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->string('path')->nullable();
            $t->string('source_path');
            $t->timestamps();
            $t->unique(['exercise_id', 'position']);
        });

        Schema::create('exercise_muscle', function (Blueprint $t) {
            $t->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $t->foreignId('muscle_id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['primary', 'secondary']);
            $t->primary(['exercise_id', 'muscle_id', 'role']);
        });

        Schema::create('exercise_equipment_requirements', function (Blueprint $t) {
            $t->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('group_no');
            $t->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $t->primary(['exercise_id', 'group_no', 'equipment_id']);
        });

        Schema::create('beginner_guides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exercise_id')->unique()->constrained()->cascadeOnDelete();
            $t->text('purpose');
            $t->json('setup');
            $t->json('steps');
            $t->text('feel');
            $t->json('mistakes');
            $t->json('stop');
            $t->text('breathing');
            $t->unsignedSmallInteger('version')->default(1);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('glossary_terms', function (Blueprint $t) {
            $t->id();
            $t->string('term', 80)->unique();
            $t->string('slug')->unique();
            $t->text('definition');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['glossary_terms', 'beginner_guides', 'exercise_equipment_requirements', 'exercise_muscle', 'exercise_images', 'exercises', 'exercise_sources', 'muscles', 'equipment'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
