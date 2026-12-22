<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// UI berbahasa Inggris: label kategori alat hasil impor diganti ke bahasa Inggris.
return new class extends Migration
{
    private const MAP = ['Tanpa alat' => 'Bodyweight', 'Mesin' => 'Machine', 'Kabel' => 'Cable', 'Lainnya' => 'Other'];

    public function up(): void
    {
        foreach (self::MAP as $from => $to) {
            DB::table('exercises')->where('equipment_category', $from)->update(['equipment_category' => $to]);
        }
    }

    public function down(): void
    {
        foreach (self::MAP as $from => $to) {
            DB::table('exercises')->where('equipment_category', $to)->update(['equipment_category' => $from]);
        }
    }
};
