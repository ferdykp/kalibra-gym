<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Library\GlossaryMarker;
use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\GlossaryTerm;
use App\Models\Muscle;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class LibraryController extends Controller
{
    /** Kategori bagian tubuh untuk penjelajahan Library (kode otot sumber). */
    public const REGIONS = [
        'upper' => ['chest', 'shoulders', 'triceps', 'biceps', 'forearms', 'lats', 'middle back', 'lower back', 'traps', 'neck'],
        'lower' => ['quadriceps', 'hamstrings', 'glutes', 'calves', 'adductors', 'abductors'],
        'core' => ['abdominals'],
    ];

    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:80', 'muscle' => 'nullable|string|max:30', 'equipment' => 'nullable|string|max:20',
            'level' => 'nullable|integer|between:1,3', 'guide' => 'nullable|boolean', 'mine' => 'nullable|boolean',
            'region' => 'nullable|in:upper,lower,core,cardio',
        ]);

        $exercises = Exercise::query()
            ->where('is_active', true)
            ->with(['images', 'muscles'])
            ->withExists('guide')
            ->search($f['q'] ?? null)
            ->when($f['muscle'] ?? null, fn ($q, $m) => $q->whereHas('muscles', fn ($w) => $w->where('code', $m)->where('role', 'primary')))
            ->when($f['region'] ?? null, fn ($q, $r) => $r === 'cardio'
                ? $q->where('category', 'cardio')
                : $q->where('category', '!=', 'cardio')->whereHas('muscles', fn ($w) => $w->whereIn('code', self::REGIONS[$r])->where('role', 'primary')))
            ->when($f['equipment'] ?? null, fn ($q, $e) => $q->where('equipment_category', $e))
            ->when($f['level'] ?? null, fn ($q, $l) => $q->where('level', $l))
            ->when($f['guide'] ?? null, fn ($q) => $q->whereHas('guide'))
            ->when($f['mine'] ?? null, fn ($q) => $q->whereIn('equipment_category', $this->myCategories($request->user())))
            ->orderByDesc('guide_exists')
            ->orderBy('name_en')
            ->paginate(30)
            ->withQueryString();

        return view('library.index', [
            'exercises' => $exercises,
            'filters' => $f,
            'muscles' => Muscle::orderBy('group')->orderBy('name_id')->get(),
            'equipmentOptions' => Exercise::where('is_active', true)->distinct()->orderBy('equipment_category')->pluck('equipment_category'),
        ]);
    }

    public function show(Exercise $exercise, GlossaryMarker $marker): View
    {
        abort_unless($exercise->is_active, 404);
        $exercise->load(['images', 'muscles', 'guide', 'source']);

        return view('library.show', ['exercise' => $exercise, 'marker' => $marker]);
    }

    public function glossary(): View
    {
        return view('library.glossary', ['terms' => GlossaryTerm::orderBy('term')->get()]);
    }

    /**
     * Kategori Library yang bisa dikerjakan dengan alat pengguna ("Bisa dengan alatku").
     *
     * @return list<string>
     */
    private function myCategories(User $user): array
    {
        $owned = $user->equipment()->get(['code', 'group']);
        $cats = ['Bodyweight'];
        $map = ['dumbbells' => 'Dumbbell', 'barbell' => 'Barbell', 'kettlebells' => 'Kettlebell', 'resistance_band' => 'Band', 'cable_station' => 'Cable'];
        foreach ($owned as $e) {
            if (isset($map[$e->code])) {
                $cats[] = $map[$e->code];
            }
            if ($e->group === 'mesin') {
                $cats[] = 'Machine';
            }
        }

        return array_values(array_unique($cats));
    }
}
