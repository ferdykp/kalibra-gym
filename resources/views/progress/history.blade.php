<x-app-layout :title="__('progress.history')">
    <x-slot name="header"><x-page-header :title="__('progress.history')" :back="route('progress')" /></x-slot>
    <div class="max-w-3xl">@include('progress.partials.session-list', ['sessions' => $sessions])</div>
</x-app-layout>
