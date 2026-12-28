@extends('layouts.app')

@section('title', 'Discover • Global Nikkah')

@section('content')
@php
    $activeFilters = collect(request()->except(['page', 'sort']))->filter(fn ($value) => filled($value));

    $toggleUrl = function (array $filters): array {
        $isActive = collect($filters)->every(fn ($value, $key) => (string) request($key) === (string) $value);
        $query = $isActive
            ? request()->except([...array_keys($filters), 'page'])
            : array_merge(request()->except('page'), $filters);

        return [route('discovery.index', array_filter($query, filled(...))), $isActive];
    };

    $canUseAdvancedFilters = $quotaStats['can_use_advanced_filters'];
    $viewerAge = Auth::user()->age;
    $quickFilters = array_filter([
        'Prays five times' => $canUseAdvancedFilters ? ['prayer_frequency' => '5x_daily'] : null,
        'Close to my age' => $viewerAge ? ['age_min' => max(18, $viewerAge - 5), 'age_max' => $viewerAge + 5] : null,
        'In my country' => $userProfile?->country ? ['country' => $userProfile->country] : null,
        'My madhhab' => $canUseAdvancedFilters && $userProfile?->sect_madhhab ? ['sect' => $userProfile->sect_madhhab] : null,
        'Wali involved' => ['wali_required' => '1'],
        'Never married' => ['marital_status' => 'never_married'],
    ]);
@endphp

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8"
     x-data="{ viewMode: localStorage.getItem('discovery_view') === 'list' ? 'list' : 'grid', filtersOpen: false }"
     x-init="$watch('viewMode', value => localStorage.setItem('discovery_view', value))"
     @keydown.escape.window="filtersOpen = false">

    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl">People you could meet</h1>
            <p class="mt-2 text-[var(--text-secondary)]">
                {{ trans_choice('{0} No profiles match this search|{1} :count profile matches|[2,*] :count profiles match', $profiles->total(), ['count' => $profiles->total()]) }}{{ $activeFilters->isNotEmpty() ? ' your filters' : '' }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="filtersOpen = true" class="btn-secondary lg:hidden">
                Filters
                @if($activeFilters->isNotEmpty())
                    <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[var(--accent-primary)] px-1 text-xs text-[var(--accent-contrast)]">{{ $activeFilters->count() }}</span>
                @endif
            </button>

            <form action="{{ route('discovery.index') }}" method="GET">
                @foreach($activeFilters as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <select name="sort" onchange="this.form.submit()" aria-label="Sort profiles" class="field-input h-11 w-auto">
                    <option value="suggested" @selected($sort === 'suggested')>Suggested</option>
                    <option value="newest" @selected($sort === 'newest')>Newest first</option>
                    <option value="verified" @selected($sort === 'verified')>ID verified first</option>
                    <option value="complete" @selected($sort === 'complete')>Most complete first</option>
                </select>
            </form>

            <div class="hidden rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-0.5 sm:inline-flex" role="group" aria-label="Layout">
                @foreach(['grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z', 'list' => 'M4 6h16M4 12h16M4 18h16'] as $mode => $path)
                    <button type="button" @click="viewMode = '{{ $mode }}'" :aria-pressed="viewMode === '{{ $mode }}'" aria-label="{{ ucfirst($mode) }} view"
                            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-[6px]"
                            :class="viewMode === '{{ $mode }}' ? 'bg-[var(--accent-subtle)] text-[var(--accent-text)]' : 'text-[var(--text-muted)]'">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="{{ $path }}"/></svg>
                    </button>
                @endforeach
            </div>
        </div>
    </header>

    {{-- One-tap filters --}}
    <nav class="-mx-4 mt-6 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Quick filters">
        @foreach($quickFilters as $label => $filters)
            @php [$url, $isActive] = $toggleUrl($filters); @endphp
            <a href="{{ $url }}" class="chip {{ $isActive ? 'chip-active' : '' }}" @if($isActive) aria-current="true" @endif>
                @if($isActive)
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                @endif
                {{ $label }}
            </a>
        @endforeach
        @if($activeFilters->isNotEmpty())
            <a href="{{ route('discovery.index') }}" class="flex min-h-10 items-center whitespace-nowrap px-3 text-sm font-semibold text-[var(--accent-text)] underline underline-offset-4">Clear all</a>
        @endif
    </nav>

    <div class="mt-6 grid items-start gap-8 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="hidden rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-6 lg:block" aria-label="Search filters">
            @include('discovery.partials.filters', ['prefix' => 'side'])
        </aside>

        {{-- Mobile drawer: above the tab bar --}}
        <div x-show="filtersOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Search filters">
            <div class="absolute inset-0 bg-black/55" @click="filtersOpen = false"></div>
            <div class="absolute inset-x-0 bottom-0 max-h-[88vh] overflow-y-auto rounded-t-[var(--radius-lg)] bg-[var(--bg-surface)] p-5 pb-8">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-2xl">Filters</h2>
                    <button type="button" @click="filtersOpen = false" aria-label="Close filters" class="-mr-2 flex h-11 w-11 items-center justify-center text-2xl leading-none text-[var(--text-muted)]">&times;</button>
                </div>
                @include('discovery.partials.filters', ['prefix' => 'drawer'])
            </div>
        </div>

        <div>
            @if($profiles->isEmpty())
                <div class="rounded-[var(--radius-lg)] border border-dashed border-[var(--border-strong)] px-6 py-16 text-center">
                    <h2 class="text-2xl">No one matches all of these yet</h2>
                    <p class="mx-auto mt-3 max-w-md text-[var(--text-secondary)]">Remove a filter or widen the age range. You can also save this search and we will tell you when someone suitable joins.</p>
                    <a href="{{ route('discovery.index') }}" class="btn-secondary mt-6">Show everyone</a>
                </div>
            @else
                <div x-show="viewMode === 'grid'" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($profiles as $p)
                        <x-candidate.card :profile="$p" :bookmarked="in_array($p->user_id, $bookmarkedUserIds ?? [], true)" />
                    @endforeach
                </div>

                <div x-show="viewMode === 'list'" x-cloak class="overflow-hidden rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                    @foreach($profiles as $p)
                        <article class="flex flex-wrap items-center gap-4 border-b border-[var(--border-subtle)] p-4 last:border-0 sm:flex-nowrap sm:p-5">
                            <div class="mihrab-arch h-20 w-16 shrink-0">
                                <x-candidate.portrait :profile="$p" :name="$p->user->name" initial-size="text-2xl" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-xl">{{ $p->user->name }}@if($p->user->age), {{ $p->user->age }}@endif</h3>
                                <p class="truncate text-sm text-[var(--text-secondary)]">{{ $p->locationLabel() }}</p>
                                <p class="truncate text-sm text-[var(--text-muted)]">{{ $p->profession ?: 'Profession not specified' }} &middot; {{ $p->sect_madhhab ?: 'Madhhab not specified' }}</p>
                            </div>
                            @if($p->compatibility_score)
                                <x-match-ring :score="$p->compatibility_score" />
                            @endif
                            <div class="flex w-full gap-2 sm:w-auto">
                                <a href="{{ route('discovery.show', $p->user_id) }}" class="btn-primary flex-1">View profile</a>
                                <x-candidate.shortlist-button :user-id="$p->user_id" :active="in_array($p->user_id, $bookmarkedUserIds ?? [], true)" />
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if($activeFilters->isNotEmpty())
                <form action="{{ route('discovery.save-search') }}" method="POST" class="mt-8 flex flex-wrap items-end gap-3 rounded-[var(--radius-lg)] bg-[var(--bg-band)] p-5">
                    @csrf
                    @foreach($activeFilters as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <div class="min-w-56 flex-1">
                        <label for="search-title" class="field-label">Save this search and hear about new matches</label>
                        <input type="text" id="search-title" name="title" required maxlength="100" placeholder="Name this search" class="field-input">
                    </div>
                    <button type="submit" class="btn-primary">Save search</button>
                </form>
            @endif

            <div class="mt-8">{{ $profiles->links() }}</div>
        </div>
    </div>
</div>
@endsection
