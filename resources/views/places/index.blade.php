@extends('layouts.app')

@section('title', 'Muslim Marriage by Country and City - Global Nikkah')
@section('meta_description', 'Find practising Muslims looking for marriage near you, and see how to register a nikah in Bangladesh, Pakistan, the UK, the US, Canada, Australia and the UAE.')
@section('canonical_url', route('places.index'))
@section('robots', 'index, follow')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <header class="max-w-3xl">
        <h1 class="text-4xl sm:text-6xl">Look for marriage close to home</h1>
        <p class="mt-5 text-lg leading-relaxed text-[var(--text-secondary)]">Choose a country to search there and read how a nikah is made official. Members’ names and photos are never shown on these pages.</p>
    </header>

    <div class="mt-12 border-b border-[var(--border-default)]">
        @foreach($countries as $slug => $country)
            <section class="grid gap-x-12 gap-y-3 border-t border-[var(--border-default)] py-7 md:grid-cols-[1fr_2fr] md:items-baseline">
                <h2 class="text-2xl"><a href="{{ route('places.country', $slug) }}" class="text-[var(--accent-text)] underline-offset-4 hover:underline">{{ $country['name'] }}</a></h2>
                <ul class="flex flex-wrap gap-x-6">
                    @foreach($country['cities'] as $citySlug => $city)
                        <li><a href="{{ route('places.city', [$slug, $citySlug]) }}" class="inline-flex min-h-11 items-center text-[var(--text-secondary)] underline-offset-4 hover:text-[var(--accent-text)] hover:underline">{{ $city }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <p class="mt-8 text-[var(--text-secondary)]">Somewhere else? Members can join from any country. <a href="{{ route('discovery.index') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Search all profiles</a></p>
</div>
@endsection
