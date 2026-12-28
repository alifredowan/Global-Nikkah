@extends('layouts.app')

@section('title', "Muslim Marriage in {$inName} - Global Nikkah")
@section('meta_description', $citySlug
    ? "Meet practising Muslims looking for marriage in {$name}, with private photos and your wali involved. Includes how to register a nikah in {$country['in']}."
    : "Meet practising Muslims looking for marriage in {$inName}, with private photos and your wali involved, and learn how to register your nikah there.")
@section('canonical_url', url()->current())
@section('robots', $isIndexable ? 'index, follow' : 'noindex, follow')

@section('content')
<section class="night-surface">
    <div class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 sm:pb-20 lg:px-8">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-x-2 text-white/75">
                <li><a href="{{ route('places.index') }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:text-white hover:underline">All countries</a></li>
                @if($citySlug)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('places.country', $countrySlug) }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:text-white hover:underline">{{ $country['name'] }}</a></li>
                @endif
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-white">{{ $name }}</li>
            </ol>
        </nav>

        <h1 class="mt-8 max-w-4xl text-4xl text-white sm:text-6xl">Muslim marriage in {{ $inName }}</h1>
        <p class="mt-5 max-w-2xl text-lg leading-relaxed text-white/80">
            @if($memberCount)
                At least {{ number_format($memberCount) }} members here are looking for a spouse. Their photos stay blurred until you both agree.
            @else
                Meet practising Muslims who are serious about nikah. Photos stay blurred until you both agree, and your wali can take part.
            @endif
        </p>

        <form action="{{ route('discovery.index') }}" method="GET" class="mt-9 flex flex-wrap items-end gap-4">
            <input type="hidden" name="country" value="{{ $country['name'] }}">
            @if($citySlug)
                <input type="hidden" name="city" value="{{ $name }}">
            @endif
            <div role="group" aria-labelledby="place-age">
                <span id="place-age" class="mb-1.5 block font-medium text-white">Age</span>
                <div class="flex gap-2">
                    <input type="number" name="age_min" min="18" max="100" inputmode="numeric" placeholder="From" aria-label="Youngest age" class="field-input w-28">
                    <input type="number" name="age_max" min="18" max="100" inputmode="numeric" placeholder="To" aria-label="Oldest age" class="field-input w-28">
                </div>
            </div>
            <button type="submit" class="btn-gold">Search in {{ $inName }}</button>
        </form>
        @guest
            <p class="mt-3 text-sm text-white/75">Profiles are only shown to members, so we will ask you to sign in or join first.</p>
        @endguest
    </div>
</section>

<div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24 lg:px-8">
    <section aria-labelledby="registration">
        <h2 id="registration" class="max-w-3xl text-3xl sm:text-4xl">Making your nikah official in {{ $country['in'] }}</h2>
        <ol class="mt-8 border-b border-[var(--border-default)]">
            @foreach($country['registration'] as [$step, $detail])
                <li class="grid grid-cols-[2.5rem_1fr] gap-x-4 border-t border-[var(--border-default)] py-6 sm:grid-cols-[4rem_1fr_1.5fr]">
                    <span class="font-serif text-3xl leading-none text-[var(--secondary-text)]" aria-hidden="true">{{ $loop->iteration }}</span>
                    <span class="font-serif text-xl text-[var(--text-primary)]">{{ $step }}</span>
                    <span class="col-start-2 mt-1 text-[var(--text-secondary)] sm:col-start-3 sm:mt-0">{{ $detail }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-5 text-[var(--text-secondary)]">Source: <a href="{{ $country['source'][1] }}" rel="noopener" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">{{ $country['source'][0] }}</a>, checked December 2026. This is general information, not legal advice, so confirm the current rules before you set a date.</p>
    </section>

    <section class="mt-20 grid gap-12 lg:grid-cols-2 lg:gap-16">
        <div>
            <h2 class="text-3xl">{{ $citySlug ? 'Elsewhere in '.$country['in'] : 'Search by city' }}</h2>
            <ul class="mt-5 grid grid-cols-2 gap-x-6">
                @foreach($country['cities'] as $slug => $city)
                    @continue($slug === $citySlug)
                    <li><a href="{{ route('places.city', [$countrySlug, $slug]) }}" class="inline-flex min-h-11 items-center text-lg text-[var(--accent-text)] underline-offset-4 hover:underline">{{ $city }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="text-3xl">Before you meet</h2>
            <p class="mt-5 text-[var(--text-secondary)]">Bring your wali or a family member, meet in a public place, and never send money to someone you met online.</p>
            <a href="{{ route('safety') }}" class="btn-secondary mt-6">Read the safety guide</a>
        </div>
    </section>
</div>
@endsection
