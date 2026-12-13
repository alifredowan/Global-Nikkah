@extends('layouts.app')

@section('title', 'Global Nikkah • International Muslim Matrimonial Platform')
@section('meta_description', 'Connect with practicing Muslims worldwide for serious marriage. Verified profiles, family guardian participation, and default photo privacy.')
@section('canonical_url', route('landing'))
@section('robots', 'index, follow')

@section('content')
<div class="space-y-20 sm:space-y-28 pb-20">

    {{-- Hero --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">

            <div class="lg:col-span-7 space-y-7">
                <p class="text-sm font-medium text-[var(--secondary-text)]">
                    For Muslims in the UK, North America, the Gulf and beyond
                </p>

                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] text-[var(--text-primary)] leading-[1.08]">
                    A respectful way to find your spouse.
                </h1>

                <p class="text-lg text-[var(--text-secondary)] leading-relaxed max-w-xl">
                    Meet practising Muslims who are serious about marriage. Photos stay private,
                    your family can be part of it from the first message, and you pay once until your nikah.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('register') }}" class="btn-primary h-12 px-7 text-base">
                        Create a free profile
                    </a>
                    <a href="{{ route('how-it-works') }}" class="btn-secondary h-12 px-6 text-base">
                        How it works
                    </a>
                </div>

                <dl class="grid grid-cols-3 gap-6 pt-8 border-t border-[var(--border-subtle)] max-w-lg">
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">Active Seekers</dt>
                        <dd class="font-serif text-3xl text-[var(--text-primary)] mt-1">
                            {{ number_format($stats['active_seekers'] ?? 0) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">ID Verified</dt>
                        <dd class="font-serif text-3xl text-[var(--text-primary)] mt-1">
                            {{ $stats['verified_percentage'] ?? 0 }}%
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">Free Wali Accounts</dt>
                        <dd class="font-serif text-3xl text-[var(--text-primary)] mt-1">
                            {{ number_format($stats['wali_accounts'] ?? 0) }}
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-5">
                <div class="mx-auto max-w-sm space-y-3">
                    @if($recentProfiles->isNotEmpty())
                        @foreach($recentProfiles->take(3) as $profile)
                            <div class="card-ledger p-4 flex items-center gap-4">
                                <div class="w-14 h-[4.5rem] mihrab-arch overflow-hidden shrink-0 border border-[var(--border-default)] bg-[var(--neutral-800)]">
                                    @if($profile->primaryPhoto)
                                        <img src="{{ $profile->primaryPhoto->displayUrl() }}" alt="{{ $profile->user->first_name }}" class="w-full h-full object-cover photo-blur" loading="lazy">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-[var(--accent-primary)] text-white font-serif text-xl">
                                            {{ substr($profile->user->first_name, 0, 1) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <h3 class="font-serif text-lg text-[var(--text-primary)] truncate">{{ $profile->user->first_name }}, {{ $profile->user->age }}</h3>
                                        @if($profile->user->is_verified)
                                            <span class="badge-verified text-[10px]">Verified</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-[var(--text-secondary)] truncate">{{ $profile->profession ?: 'Seeker' }} &middot; {{ $profile->city ?: 'Worldwide' }}, {{ $profile->country }}</p>
                                    <p class="text-xs mt-1 {{ $profile->wali_required || $profile->user->isWaliDependent() ? 'text-[var(--secondary-text)]' : 'text-[var(--accent-text)]' }}">
                                        {{ $profile->wali_required || $profile->user->isWaliDependent() ? 'Wali Chaperoned' : 'Deen Verified' }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                        <p class="text-xs text-[var(--text-muted)] text-center pt-1">Photos are blurred until both sides agree.</p>
                    @else
                        @foreach([['M', 'Mariam, 26', 'Architect · London', 'Deen Verified'], ['Y', 'Yusuf, 29', 'Physician · Toronto', 'Wali Chaperoned'], ['A', 'Amira, 25', 'Teacher · Dubai', 'Deen Verified']] as [$initial, $name, $detail, $note])
                            <div class="card-ledger p-4 flex items-center gap-4">
                                <div class="w-14 h-[4.5rem] mihrab-arch shrink-0 flex items-center justify-center bg-[var(--accent-primary)] text-white font-serif text-xl">
                                    {{ $initial }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-serif text-lg text-[var(--text-primary)]">{{ $name }}</h3>
                                    <p class="text-sm text-[var(--text-secondary)]">{{ $detail }}</p>
                                    <p class="text-xs mt-1 text-[var(--accent-text)]">{{ $note }}</p>
                                </div>
                            </div>
                        @endforeach
                        <p class="text-xs text-[var(--text-muted)] text-center pt-1">Example profiles, for illustration only.</p>
                    @endif
                </div>
            </div>

        </div>
    </section>

    {{-- How it works --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-3 mb-10">
            <h2 class="text-3xl sm:text-4xl text-[var(--text-primary)]">How it works</h2>
            <a href="{{ route('how-it-works') }}" class="text-sm font-medium text-[var(--accent-text)] hover:underline underline-offset-4">
                Read the full guide
            </a>
        </div>

        <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-8 gap-y-10">
            @foreach([
                ['Write your profile', 'Share your deen, education, family background and what you hope for in a spouse.'],
                ['Find someone suitable', 'Browse by values and character first. Photos stay blurred while you get to know each other.'],
                ['Bring in your family', 'Your wali can see who has shown interest and take part in the conversation.'],
                ['Meet for nikah', 'When both families are happy, take the next step together. Your pass ends here.'],
            ] as $index => [$heading, $text])
                <li class="border-t border-[var(--border-strong)] pt-5">
                    <span class="font-serif text-lg text-[var(--secondary-text)]">{{ $index + 1 }}</span>
                    <h3 class="text-xl text-[var(--text-primary)] mt-2">{{ $heading }}</h3>
                    <p class="text-[0.95rem] text-[var(--text-secondary)] mt-2 leading-relaxed">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Privacy and family --}}
    <section class="bg-[var(--bg-band)] border-y border-[var(--border-subtle)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
            <div class="max-w-2xl">
                <h2 class="text-3xl sm:text-4xl text-[var(--text-primary)]">Built around modesty and family</h2>
                <p class="text-lg text-[var(--text-secondary)] mt-4 leading-relaxed">
                    Looking for a spouse online shouldn't mean giving up your privacy or leaving your family out.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 mt-12">
                <div>
                    <svg class="w-6 h-6 text-[var(--accent-primary)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <h3 class="text-xl text-[var(--text-primary)] mt-4">Your photos stay private</h3>
                    <p class="text-[0.95rem] text-[var(--text-secondary)] mt-2 leading-relaxed">
                        Every photo is blurred by default. You decide who sees it, and only after you have both agreed.
                    </p>
                </div>
                <div>
                    <svg class="w-6 h-6 text-[var(--accent-primary)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <h3 class="text-xl text-[var(--text-primary)] mt-4">Your wali can be involved</h3>
                    <p class="text-[0.95rem] text-[var(--text-secondary)] mt-2 leading-relaxed">
                        Invite a father, brother or guardian. Their account is free, and they can follow every introduction.
                    </p>
                </div>
                <div>
                    <svg class="w-6 h-6 text-[var(--accent-primary)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    <h3 class="text-xl text-[var(--text-primary)] mt-4">Your number stays yours</h3>
                    <p class="text-[0.95rem] text-[var(--text-secondary)] mt-2 leading-relaxed">
                        Talk inside Global Nikkah first. Phone numbers and social accounts are never shown on your profile.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Recently joined --}}
    @if($recentProfiles->isNotEmpty())
        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-3 mb-10">
                <h2 class="text-3xl sm:text-4xl text-[var(--text-primary)]">Recently joined</h2>
                <a href="{{ route('discovery.index') }}" class="text-sm font-medium text-[var(--accent-text)] hover:underline underline-offset-4">
                    Browse all profiles
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($recentProfiles->take(4) as $profile)
                    <a href="{{ route('discovery.show', $profile->user_id) }}" class="group block">
                        <div class="aspect-[4/5] mihrab-arch-lg overflow-hidden border border-[var(--border-subtle)] bg-[var(--neutral-800)]">
                            @if($profile->primaryPhoto)
                                <img src="{{ $profile->primaryPhoto->displayUrl() }}" alt="{{ $profile->user->first_name }}" class="w-full h-full object-cover photo-blur" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-[var(--neutral-300)] font-serif text-4xl">
                                    {{ substr($profile->user->first_name, 0, 1) }}
                                </div>
                            @endif
                        </div>
                        <div class="mt-4">
                            <div class="flex items-center gap-2">
                                <h3 class="font-serif text-lg text-[var(--text-primary)] truncate group-hover:text-[var(--accent-text)] transition-colors">{{ $profile->user->first_name }}</h3>
                                @if($profile->user->is_verified)
                                    <span class="badge-verified text-[10px]">Verified</span>
                                @endif
                            </div>
                            <p class="text-sm text-[var(--text-secondary)]">{{ $profile->user->age }} &middot; {{ $profile->city ?: 'Flexible' }}, {{ $profile->country ?: 'Worldwide' }}</p>
                            @if($profile->profession)
                                <p class="text-sm text-[var(--text-muted)] truncate">{{ $profile->profession }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Pricing --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-3 mb-3">
            <h2 class="text-3xl sm:text-4xl text-[var(--text-primary)]">Pay Once Until Nikah</h2>
            <a href="{{ route('subscription.pricing') }}" class="text-sm font-medium text-[var(--accent-text)] hover:underline underline-offset-4">
                Compare plans
            </a>
        </div>
        <p class="text-lg text-[var(--text-secondary)] max-w-2xl mb-10">
            No monthly subscription. Pay once, and your membership lasts until you marry.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($plans as $plan)
                <div class="card-ledger p-6 flex flex-col {{ $plan->monthly_price > 0 ? 'border-[var(--secondary-border)]' : '' }}">
                    <div class="flex items-center justify-between">
                        <h3 class="font-serif text-xl text-[var(--text-primary)]">{{ $plan->name }}</h3>
                        <span class="text-xs text-[var(--text-muted)]">{{ $plan->monthly_price > 0 ? 'One-time' : 'Free' }}</span>
                    </div>
                    <p class="font-serif text-4xl text-[var(--text-primary)] mt-4">
                        ${{ number_format($plan->monthly_price, 0) }}
                    </p>
                    <p class="text-[0.95rem] text-[var(--text-secondary)] mt-3 leading-relaxed flex-1">
                        {{ $plan->description ?: 'Respectful matchmaking with verified introductions.' }}
                    </p>
                    <a href="{{ route('register') }}" class="{{ $plan->monthly_price > 0 ? 'btn-primary' : 'btn-secondary' }} w-full h-11 text-sm mt-6">
                        {{ $plan->monthly_price > 0 ? 'Choose this pass' : 'Start for free' }}
                    </a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Closing call to action --}}
    <section class="section--dark py-16 sm:py-20">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl sm:text-4xl lg:text-5xl text-white leading-tight">
                Ready to begin?
            </h2>
            <p class="text-lg mt-4 max-w-xl mx-auto leading-relaxed">
                Creating a profile takes about five minutes. Your photos stay private, and accounts for guardians are always free.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('register') }}" class="btn-gold">
                    Create a free profile
                </a>
                <a href="{{ route('how-it-works') }}" class="btn-dark-secondary">
                    How it works
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
