@props(['primary' => [], 'secondary' => [], 'bind' => null])
{{-- Peta otot depan/belakang. Statis (primary/secondary = kode otot) atau dinamis lewat Alpine (bind = ekspresi {primary, secondary}). --}}
@php
    // [kode, bentuk, atribut] — figur depan berpusat di x=50, belakang di x=150
    $regions = [
        ['neck', 'rect', 'x="46" y="21" width="8" height="6" rx="3"'],
        ['shoulders', 'ellipse', 'cx="29" cy="37" rx="7" ry="6"'], ['shoulders', 'ellipse', 'cx="71" cy="37" rx="7" ry="6"'],
        ['chest', 'path', 'd="M50 36c-5-2-13-2-16 3-2 4 0 10 4 12 5 2 10 1 12-2z"'], ['chest', 'path', 'd="M50 36c5-2 13-2 16 3 2 4 0 10-4 12-5 2-10 1-12-2z"'],
        ['biceps', 'ellipse', 'cx="25.5" cy="48" rx="4" ry="9"'], ['biceps', 'ellipse', 'cx="74.5" cy="48" rx="4" ry="9"'],
        ['forearms', 'ellipse', 'cx="22" cy="73" rx="3.6" ry="10"'], ['forearms', 'ellipse', 'cx="78" cy="73" rx="3.6" ry="10"'],
        ['abdominals', 'rect', 'x="43" y="54" width="14" height="30" rx="5"'],
        ['abductors', 'ellipse', 'cx="37.5" cy="92" rx="2.8" ry="7"'], ['abductors', 'ellipse', 'cx="62.5" cy="92" rx="2.8" ry="7"'],
        ['quadriceps', 'ellipse', 'cx="42.5" cy="111" rx="5.5" ry="18"'], ['quadriceps', 'ellipse', 'cx="57.5" cy="111" rx="5.5" ry="18"'],
        ['adductors', 'ellipse', 'cx="47.6" cy="102" rx="1.8" ry="9"'], ['adductors', 'ellipse', 'cx="52.4" cy="102" rx="1.8" ry="9"'],
        ['traps', 'path', 'd="M150 24l-13 11 13 9 13-9z"'],
        ['shoulders', 'ellipse', 'cx="129" cy="37" rx="7" ry="6"'], ['shoulders', 'ellipse', 'cx="171" cy="37" rx="7" ry="6"'],
        ['middle back', 'rect', 'x="145" y="38" width="10" height="20" rx="4"'],
        ['lats', 'path', 'd="M143 40c-7 4-9 14-6 24 2 5 6 5 7 1l1-23z"'], ['lats', 'path', 'd="M157 40c7 4 9 14 6 24-2 5-6 5-7 1l-1-23z"'],
        ['triceps', 'ellipse', 'cx="125.5" cy="48" rx="4" ry="9"'], ['triceps', 'ellipse', 'cx="174.5" cy="48" rx="4" ry="9"'],
        ['forearms', 'ellipse', 'cx="122" cy="73" rx="3.6" ry="10"'], ['forearms', 'ellipse', 'cx="178" cy="73" rx="3.6" ry="10"'],
        ['lower back', 'rect', 'x="143.5" y="70" width="13" height="13" rx="4"'],
        ['glutes', 'ellipse', 'cx="144" cy="93" rx="6.5" ry="7.5"'], ['glutes', 'ellipse', 'cx="156" cy="93" rx="6.5" ry="7.5"'],
        ['hamstrings', 'ellipse', 'cx="142.5" cy="115" rx="5.5" ry="15"'], ['hamstrings', 'ellipse', 'cx="157.5" cy="115" rx="5.5" ry="15"'],
        ['calves', 'ellipse', 'cx="142.5" cy="148" rx="4.5" ry="11"'], ['calves', 'ellipse', 'cx="157.5" cy="148" rx="4.5" ry="11"'],
    ];
    // Siluet tubuh dari bentuk sederhana (dipakai dua kali: depan dan belakang)
    $base = [
        ['circle', 'cx="50" cy="12" r="8"'], ['rect', 'x="46" y="18" width="8" height="10" rx="3"'],
        ['path', 'd="M34 30q16-4 32 0l4 14q-2 18-7 30l-1 14q-12 6-24 0l-1-14q-5-12-7-30z"'],
        ['rect', 'x="21" y="33" width="9" height="27" rx="4.5"'], ['rect', 'x="70" y="33" width="9" height="27" rx="4.5"'],
        ['rect', 'x="18" y="59" width="8" height="29" rx="4"'], ['rect', 'x="74" y="59" width="8" height="29" rx="4"'],
        ['circle', 'cx="22" cy="91" r="4"'], ['circle', 'cx="78" cy="91" r="4"'],
        ['rect', 'x="36" y="86" width="13" height="48" rx="6"'], ['rect', 'x="51" y="86" width="13" height="48" rx="6"'],
        ['rect', 'x="37.5" y="133" width="10" height="36" rx="5"'], ['rect', 'x="52.5" y="133" width="10" height="36" rx="5"'],
        ['ellipse', 'cx="42" cy="171" rx="6" ry="3"'], ['ellipse', 'cx="58" cy="171" rx="6" ry="3"'],
    ];
@endphp
<svg viewBox="0 0 200 188" {{ $attributes->merge(['class' => 'muscle-map']) }} role="img" aria-label="{{ __('session.muscles_title') }}">
    @foreach ([0, 100] as $dx)
        <g class="mm-base" transform="translate({{ $dx }} 0)">@foreach ($base as [$tag, $attrs])<{{ $tag }} {!! $attrs !!}/>@endforeach</g>
    @endforeach
    @foreach ($regions as [$code, $tag, $attrs])
        @php $state = in_array($code, $primary, true) ? 'mp' : (in_array($code, $secondary, true) ? 'ms' : ''); @endphp
        <{{ $tag }} {!! $attrs !!} class="mm {{ $state }}" @if ($bind) :class="{ mp: ({{ $bind }}?.primary || []).includes('{{ $code }}'), ms: !({{ $bind }}?.primary || []).includes('{{ $code }}') && ({{ $bind }}?.secondary || []).includes('{{ $code }}') }" @endif/>
    @endforeach
    <text x="50" y="186" text-anchor="middle" class="mm-label">{{ __('session.front') }}</text>
    <text x="150" y="186" text-anchor="middle" class="mm-label">{{ __('session.back_view') }}</text>
</svg>
