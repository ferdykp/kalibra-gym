<?php

declare(strict_types=1);

namespace App\Domain\Library;

use App\Models\GlossaryTerm;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/** Menandai istilah kamus di teks panduan supaya bisa diketuk (US-16). */
final class GlossaryMarker
{
    /** @var Collection<string, GlossaryTerm>|null */
    private ?Collection $terms = null;

    /** @return Collection<string, GlossaryTerm> kunci: alias huruf kecil */
    private function aliases(): Collection
    {
        return $this->terms ??= GlossaryTerm::all()->flatMap(function (GlossaryTerm $t) {
            // "Repetisi (rep)" → alias "repetisi" dan "rep"
            $names = preg_split('/\s*[()]\s*/', $t->term, -1, PREG_SPLIT_NO_EMPTY) ?: [$t->term];
            $names[] = $t->term;

            return collect($names)->mapWithKeys(fn (string $n) => [mb_strtolower(trim($n)) => $t]);
        })->sortByDesc(fn ($t, string $k) => mb_strlen($k));
    }

    public function mark(string $text): HtmlString
    {
        $escaped = e($text);
        $aliases = $this->aliases();
        if ($aliases->isEmpty()) {
            return new HtmlString($escaped);
        }
        $pattern = '/(?<![\p{L}\p{N}])('.$aliases->keys()->map(fn (string $k) => preg_quote(e($k), '/'))->implode('|').')(?![\p{L}\p{N}])/iu';
        $used = [];
        $html = preg_replace_callback($pattern, function (array $m) use ($aliases, &$used) {
            $term = $aliases[mb_strtolower($m[1])] ?? null;
            if ($term === null || isset($used[$term->id])) { // tandai kemunculan pertama saja per teks
                return $m[1];
            }
            $used[$term->id] = true;

            return '<button type="button" class="term" @click="$dispatch(\'term\', '.e(json_encode(['term' => $term->term, 'definition' => $term->definition], JSON_UNESCAPED_UNICODE)).')">'.$m[1].'</button>';
        }, $escaped);

        return new HtmlString($html ?? $escaped);
    }
}
