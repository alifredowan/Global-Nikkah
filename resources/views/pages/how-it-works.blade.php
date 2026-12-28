@extends('layouts.app')

@section('title', 'How It Works - Global Nikkah | Halal Matrimonial Journey')
@section('meta_description', 'See how Global Nikkah guides serious Muslim seekers from a private profile and compatible matches to wali involvement and a respectful path toward nikah.')
@section('canonical_url', route('how-it-works'))
@section('robots', 'index, follow')

@php
    $perspectives = [
        'seeker' => ['Seeker', 'For the seeker', [
            ['Write your profile', 'Your deen, education, family and what you hope for. Our team checks each photo first, and it stays blurred until you both agree.'],
            ['Find someone suitable', 'Search and filter, and see what you have in common on each profile.'],
            ['Send an interest', 'The other person can accept or decline. Nobody can message you out of nowhere.'],
            ['Talk, with your wali aware', 'Chat opens once the interest is accepted, and after your wali approves if you chose that.'],
        ]],
        'wali' => ['Wali', 'For the Wali', [
            ['Accept the invitation', 'Your son, daughter or ward links you by email. Your account is free.'],
            ['Agree on your role', 'Observe quietly, approve each conversation, or speak on their behalf.'],
            ['Review introductions', 'See who has shown interest and read their biodata before anything begins.'],
            ['Stay in the conversation', 'You are a visible participant in the chat, not a hidden one.'],
        ]],
        'family' => ['Family', 'For the family', [
            ['Read the biodata together', 'A printable biodata lets you talk it over at home.'],
            ['Check what matters to you', 'Speak to the other family and ask for references.'],
            ['Arrange a meeting', 'With family present, at a pace both sides are comfortable with.'],
            ['Confirm the nikah', 'When both partners confirm the marriage, their search ends and so does the pass.'],
        ]],
    ];
@endphp

@section('content')
<section class="night-surface">
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:px-8">
        <div>
            <h1 class="text-4xl text-white sm:text-6xl">Three hearts. One trusted circle.</h1>
            <p class="mt-6 max-w-lg text-lg leading-relaxed text-white/80">Two people looking for marriage, and a wali who can be there from the first introduction.</p>
        </div>
        <ol class="mx-auto grid w-full max-w-md grid-cols-3 grid-rows-[auto_auto] gap-x-3 text-center sm:gap-x-5" aria-label="The three people involved">
            @foreach([['Seeker A', 'Shows interest', 'h-36 sm:h-44'], ['Wali / Family', 'Guides and approves', 'h-48 sm:h-60'], ['Seeker B', 'Accepts or declines', 'h-36 sm:h-44']] as [$person, $part, $height])
                <li class="row-span-2 grid grid-rows-subgrid">
                    <div class="mihrab-arch self-end {{ $height }} flex items-end justify-center border border-[#e2b96b]/60 bg-white/5 pb-6" aria-hidden="true">
                        <svg class="w-12 text-[#e8d3a4] sm:w-14" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><circle cx="24" cy="15" r="8"/><path d="M8 42c0-9 7-15 16-15s16 6 16 15"/></svg>
                    </div>
                    <p class="mt-4 font-serif text-lg text-white">{{ $person }}<span class="mt-1 block font-sans text-sm text-white/75">{{ $part }}</span></p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24 lg:px-8" x-data="{ role: 'seeker' }">
    <h2 class="text-3xl sm:text-4xl">From first profile to family conversation</h2>
    <p class="mt-3 text-lg text-[var(--text-secondary)]" id="perspective-label">Choose your perspective</p>

    <div class="mt-6 flex flex-wrap gap-2" role="group" aria-labelledby="perspective-label">
        @foreach($perspectives as $key => [$tab])
            <button type="button" @click="role = '{{ $key }}'" :aria-pressed="role === '{{ $key }}'" class="chip cursor-pointer px-5 py-2.5 text-base" :class="role === '{{ $key }}' && 'chip-active'">{{ $tab }}</button>
        @endforeach
    </div>

    @foreach($perspectives as $key => [$tab, $heading, $steps])
        <div x-show="role === '{{ $key }}'" @if(! $loop->first) x-cloak @endif class="mt-10">
            <h3 class="text-2xl">{{ $heading }}</h3>
            <ol class="mt-5 border-b border-[var(--border-default)]">
                @foreach($steps as [$step, $detail])
                    <li class="grid grid-cols-[2.5rem_1fr] gap-x-4 border-t border-[var(--border-default)] py-6 sm:grid-cols-[4rem_1fr_1.5fr]">
                        <span class="font-serif text-3xl leading-none text-[var(--secondary-text)]" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span class="font-serif text-xl text-[var(--text-primary)]">{{ $step }}</span>
                        <span class="col-start-2 mt-1 text-[var(--text-secondary)] sm:col-start-3 sm:mt-0">{{ $detail }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endforeach

    <p class="mt-10 text-[var(--text-secondary)]">Before you meet anyone, please read <a href="{{ route('safety') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Staying safe</a>.</p>
</section>
@endsection
