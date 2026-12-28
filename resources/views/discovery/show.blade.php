@extends('layouts.app')

@section('title', $targetUser->name . ' • Candidate Biodata • Global Nikkah')

@section('content')
@php
    $partnerPreferences = $profile->partner_preferences ?? [];
    $preferredAge = match (true) {
        filled($partnerPreferences['age_min'] ?? null) && filled($partnerPreferences['age_max'] ?? null) => "{$partnerPreferences['age_min']} to {$partnerPreferences['age_max']} years",
        filled($partnerPreferences['age_min'] ?? null) => "{$partnerPreferences['age_min']} years or older",
        filled($partnerPreferences['age_max'] ?? null) => "Up to {$partnerPreferences['age_max']} years",
        default => 'No preference given',
    };
    $firstName = $targetUser->first_name ?: $targetUser->name;
    $openingLines = array_filter([
        "Assalamu alaikum {$firstName}. I read your profile and would like to get to know you for marriage, in sha Allah.",
        $profile->profession ? "Assalamu alaikum. How did you come to work as a ".Str::lower($profile->profession).", and what do you value most about it?" : null,
        'Assalamu alaikum. What does a peaceful home look like to you?',
        'Assalamu alaikum. How would you like our families to be involved?',
    ]);
@endphp
<div class="py-8 sm:py-12 bg-[var(--bg-canvas)] min-h-screen pb-28 sm:pb-12">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- Back Link & Breadcrumb -->
        <div>
            <a href="{{ route('discovery.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--text-muted)] hover:text-[var(--text-primary)] transition">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m15 18-6-6 6-6"/></svg>
                <span>Back to candidate directory</span>
            </a>
        </div>

        <!-- ========================================================= -->
        <!-- PROFILE HEADER LEDGER                                     -->
        <!-- ========================================================= -->
        <div class="card-ledger overflow-hidden bg-[var(--bg-surface)]">
            <div class="night-surface h-28 sm:h-32"></div>

            <div class="px-6 pb-6 pt-0 relative">
                <div class="mb-6 flex flex-col gap-5">
                    <!-- Signature Detail: Mihrab Arch Portrait -->
                    <div class="flex flex-col gap-4 sm:flex-row">
                        <div class="mihrab-arch relative -mt-20 h-44 w-36 shrink-0 overflow-hidden border-4 border-[var(--bg-surface)] sm:-mt-24 sm:h-52 sm:w-40">
                            <x-candidate.portrait :profile="$profile" :name="$targetUser->name" :blurred="! $isPhotoVisible" />

                            @if(! $isPhotoVisible && $profile->primaryPhoto)
                                <div class="absolute inset-x-0 bottom-0 bg-black/65 px-2 py-1.5 text-center text-xs font-medium text-white">
                                    <span>Photo blurred</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-wrap items-start justify-between gap-4 sm:pt-5">
                            <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h1 class="text-3xl sm:text-4xl">{{ $targetUser->name }}</h1>
                                @if($targetUser->is_verified)
                                    <span class="badge-verified">
                                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
                                        <span>ID verified</span>
                                    </span>
                                @endif
                                @if($targetUser->isPro())
                                    <span class="badge-gold">
                                        {{ $targetUser->isPremiumPlus() ? 'VIP member' : 'One-Time Pass' }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-2 text-[var(--text-secondary)]">
                                {{ $targetUser->age ? $targetUser->age.' years' : 'Age not specified' }} &middot; {{ $profile->locationLabel() }} &middot; {{ ucfirst(str_replace('_', ' ', $targetUser->marital_status ?? 'marital status not specified')) }}
                            </p>
                            </div>
                            @if($compatibilityScore)
                                <x-match-ring :score="$compatibilityScore" size="h-16 w-16" />
                            @endif
                        </div>
                    </div>

                    <!-- Header Secondary Actions: Shortlist, Biodata, Block -->
                    <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
                        @php $isBookmarked = $isBookmarked ?? false; @endphp
                        <form action="{{ route('bookmarks.toggle', $targetUser->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="btn-secondary text-xs h-10 py-0">
                                <svg class="w-3.5 h-3.5 {{ $isBookmarked ? 'text-[var(--secondary-primary)] fill-current' : 'text-[var(--text-muted)]' }}" viewBox="0 0 24 24" fill="{{ $isBookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                                <span>{{ $isBookmarked ? 'Shortlisted' : 'Shortlist' }}</span>
                            </button>
                        </form>

                        <a href="{{ route('profile.biodata.show', $targetUser->id) }}" target="_blank"
                           class="btn-secondary text-xs h-10 py-0" title="Printable Shariah Biodata">
                            <svg class="w-3.5 h-3.5 text-[var(--text-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                            <span>Print Biodata</span>
                        </a>

                        <form action="{{ route('blocked-users.store', $targetUser->id) }}" method="POST" onsubmit="return confirm('Block this profile? You will no longer see or contact this candidate.')" class="inline">
                            @csrf
                            <button type="submit" class="btn-secondary text-xs h-10 py-0 text-[var(--color-danger)] hover:bg-[var(--color-danger-bg)]" title="Block candidate">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="4.93" x2="19.07" y1="4.93" y2="19.07"/></svg>
                                <span>Block</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Desktop Primary Action Status Bar -->
                <div class="border-t border-[var(--border-subtle)] pt-4 hidden sm:flex items-center justify-between gap-3">
                    <div class="text-xs">
                        <span class="text-[var(--text-muted)]">Guardian Protocol:</span>
                        <span class="font-bold text-[var(--text-primary)] ml-1">
                            {{ $profile->wali_required || ($activeWaliLink ?? null) ? 'Guardian (Wali) Chaperone Required' : 'Self-guided candidate' }}
                        </span>
                    </div>

                    <div>
                        @if($conversation || ($existingInterest && $existingInterest->status === 'accepted'))
                            <div class="flex items-center gap-2">
                                <span class="badge-status text-[var(--color-success)] bg-[var(--color-success-bg)] border border-[var(--color-success-border)]">
                                    Interest Accepted
                                </span>
                                <a href="{{ $conversation ? route('chat.show', $conversation->id) : route('chat.user', $targetUser->id) }}" class="btn-primary text-xs font-bold h-10 py-0 px-4">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                    <span>Send Message</span>
                                </a>
                            </div>
                        @elseif($existingInterest && $existingInterest->status === 'pending')
                            @if($existingInterest->recipient_id === Auth::id())
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="accept">
                                        <button type="submit" class="btn-primary text-xs font-bold h-10 py-0 px-4">
                                            <span>Accept Interest</span>
                                        </button>
                                    </form>
                                    <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="action" value="decline">
                                        <button type="submit" class="btn-secondary text-xs font-semibold h-10 py-0 px-3">
                                            <span>Decline</span>
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="badge-status text-[var(--secondary-text)] bg-[var(--secondary-subtle)] border border-[var(--secondary-border)]">
                                    Interest Sent &bull; Awaiting Response
                                </span>
                            @endif
                        @elseif($existingInterest && $existingInterest->status === 'pending_wali')
                            <span class="badge-status text-[var(--color-info)] bg-[var(--color-info-bg)] border border-[var(--color-info-border)]">
                                Awaiting Guardian (Wali) Approval
                            </span>
                        @elseif($existingInterest)
                            <span class="badge-status text-[var(--text-muted)] bg-[var(--bg-subtle)] border border-[var(--border-default)] capitalize">
                                Status: {{ str_replace('_', ' ', $existingInterest->status) }}
                            </span>
                        @else
                            <button type="button" onclick="document.getElementById('sendInterestModal').classList.remove('hidden')" class="btn-primary text-xs font-bold h-12 py-0 px-6 inline-flex items-center gap-2">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                                <span>Express Halal Interest</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Modesty Reassurance Note -->
                @if(!$isPhotoVisible)
                    <div class="mt-4 p-3.5 rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] border border-[var(--border-default)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                        <div class="flex items-start gap-2.5 text-[var(--text-secondary)]">
                            <svg class="w-4 h-4 text-[var(--text-muted)] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <div>
                                <strong class="text-[var(--text-primary)]">Photo Modesty Active</strong>
                                <p class="text-[11px] text-[var(--text-secondary)] mt-0.5">Photos remain blurred until both candidates mutually accept an interest inquiry.</p>
                            </div>
                        </div>

                        @if(Auth::user()->profile && ! $hasGrantedPhotoAccess)
                            <form action="{{ route('profile.photos.grant', $targetUser->id) }}" method="POST" class="shrink-0">
                                @csrf
                                <button type="submit" class="btn-secondary text-xs h-9 py-0 font-semibold">
                                    <span>Grant photo permission</span>
                                </button>
                            </form>
                        @elseif($hasGrantedPhotoAccess)
                            <span class="badge-status text-[var(--color-success)] bg-[var(--color-success-bg)] border border-[var(--color-success-border)] shrink-0">
                                Photo access granted
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if($compatibilityHighlights)
            <section class="card-ledger p-6 sm:p-8" aria-labelledby="common-ground">
                <h2 id="common-ground" class="text-2xl">What you have in common</h2>
                <ul class="mt-5 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    @foreach($compatibilityHighlights as $highlight)
                        <li class="border-t border-[var(--border-default)] pt-4">
                            <strong class="block font-semibold text-[var(--accent-text)]">{{ $highlight['label'] }}</strong>
                            <span class="text-[0.95rem] text-[var(--text-secondary)]">{{ $highlight['detail'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <!-- Incoming Interest Notification -->
        @if($existingInterest && $existingInterest->status === 'pending' && $existingInterest->recipient_id === Auth::id())
            <div class="card-ledger p-5 bg-[var(--accent-subtle)] border-[var(--accent-border)] flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="badge-status text-[var(--accent-text)] bg-[var(--bg-surface)] border border-[var(--accent-border)] font-bold text-[10px] uppercase">
                        Pending Interest Received
                    </span>
                    <h2 class="text-base font-serif font-bold text-[var(--text-primary)]">
                        {{ $targetUser->name }} has expressed interest in your profile
                    </h2>
                    <p class="text-xs text-[var(--text-secondary)] max-w-xl">
                        Review their biodata and religious practice below. If you share compatible values, accept to unlock chaperoned messaging.
                    </p>
                    @if($existingInterest->message_note)
                        <p class="text-xs text-[var(--text-primary)] italic mt-2 bg-[var(--bg-surface)] p-2.5 rounded-[var(--radius-sm)] border border-[var(--border-subtle)]">
                            &ldquo;{{ $existingInterest->message_note }}&rdquo;
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-end">
                    <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="action" value="accept">
                        <button type="submit" class="btn-primary text-xs font-bold h-10 px-4">
                            <span>Accept Interest</span>
                        </button>
                    </form>
                    <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="action" value="decline">
                        <button type="submit" class="btn-secondary text-xs font-semibold h-10 px-3">
                            <span>Decline</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if($conversation || ($existingInterest && $existingInterest->status === 'accepted'))
            <div class="card-ledger p-4 bg-[var(--accent-subtle)] border-[var(--accent-border)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-[var(--text-primary)]">Mutual Interest Confirmed</h2>
                    <p class="text-xs text-[var(--text-secondary)] mt-0.5">You and {{ $targetUser->name }} have mutually accepted interest. Private communication is now open.</p>
                </div>
                <a href="{{ $conversation ? route('chat.show', $conversation->id) : route('chat.user', $targetUser->id) }}" class="btn-primary text-xs font-bold shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span>Open Conversation</span> &rarr;
                </a>
            </div>
        @endif

        <!-- ========================================================= -->
        <!-- EDITORIAL DEFINITION-LIST LEDGER                          -->
        <!-- ========================================================= -->
        <div class="card-ledger p-6 sm:p-8 bg-[var(--bg-surface)] space-y-6">

            <!-- Section 1: Demographics & Identity -->
            <section class="def-section">
                <h2 class="text-xl mb-3">
                    Identity &amp; Background
                </h2>
                <dl class="divide-y divide-[var(--border-subtle)]">
                    <div class="def-row">
                        <dt class="def-term">Name</dt>
                        <dd class="def-desc font-serif font-bold text-base">{{ $targetUser->name }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Age</dt>
                        <dd class="def-desc">{{ $targetUser->age }} years</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Marital Status</dt>
                        <dd class="def-desc capitalize">{{ str_replace('_', ' ', $targetUser->marital_status ?? 'Single') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Height</dt>
                        <dd class="def-desc">{{ $profile->height_cm ? sprintf('%d cm (%d ft %d in)', $profile->height_cm, intdiv((int) round($profile->height_cm / 2.54), 12), (int) round($profile->height_cm / 2.54) % 12) : 'Not specified' }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Location</dt>
                        <dd class="def-desc">{{ $profile->locationLabel() }}</dd>
                    </div>
                    @if($profile->bio)
                        <div class="def-row">
                            <dt class="def-term">Personal Bio</dt>
                            <dd class="def-desc leading-relaxed text-[var(--text-secondary)] whitespace-pre-line">{{ $profile->bio }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <!-- Section 2: Islamic Practice -->
            <section class="def-section">
                <h2 class="text-xl mb-3">
                    Islamic Practice &amp; Deen
                </h2>
                <dl class="divide-y divide-[var(--border-subtle)]">
                    <div class="def-row">
                        <dt class="def-term">Sect / Madhhab</dt>
                        <dd class="def-desc">{{ $profile->describe('sect_madhhab') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Daily Salah (Prayer)</dt>
                        <dd class="def-desc">{{ $profile->describe('prayer_frequency') }}</dd>
                    </div>
                    @if($targetUser->gender === 'female')
                        <div class="def-row">
                            <dt class="def-term">Hijab / Modesty</dt>
                            <dd class="def-desc">{{ $profile->describe('hijab_niqab_practice') }}</dd>
                        </div>
                    @else
                        <div class="def-row">
                            <dt class="def-term">Sunnah Beard</dt>
                            <dd class="def-desc">{{ $profile->describe('beard_practice') }}</dd>
                        </div>
                    @endif
                    <div class="def-row">
                        <dt class="def-term">Qur'an Knowledge</dt>
                        <dd class="def-desc">{{ $profile->describe('quran_knowledge') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Halal Diet</dt>
                        <dd class="def-desc">{{ $profile->describe('halal_dietary_adherence') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Mosque Attendance</dt>
                        <dd class="def-desc">{{ $profile->describe('mosque_attendance') }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Section 3: Education & Career -->
            <section class="def-section">
                <h2 class="text-xl mb-3">
                    Education &amp; Profession
                </h2>
                <dl class="divide-y divide-[var(--border-subtle)]">
                    <div class="def-row">
                        <dt class="def-term">Education</dt>
                        <dd class="def-desc">{{ $profile->describe('education_level') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Occupation</dt>
                        <dd class="def-desc">{{ $profile->describe('profession') }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Employment Status</dt>
                        <dd class="def-desc">{{ $profile->describe('employment_type') }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Section 4: Family Context -->
            <section class="def-section">
                <h2 class="text-xl mb-3">
                    Family Context &amp; Guardian
                </h2>
                <dl class="divide-y divide-[var(--border-subtle)]">
                    <div class="def-row">
                        <dt class="def-term">Guardian (Wali)</dt>
                        <dd class="def-desc">{{ $profile->wali_required ? 'Guardian Oversight Required' : 'Self-guided candidate' }}</dd>
                    </div>
                    @if($activeWaliLink ?? null)
                        <div class="def-row">
                            <dt class="def-term">Linked Guardian</dt>
                            <dd class="def-desc">{{ $activeWaliLink->wali_name }} ({{ ucfirst(str_replace('_', ' ', $activeWaliLink->relationship_type)) }})</dd>
                        </div>
                    @endif
                    <div class="def-row">
                        <dt class="def-term">Family Practice</dt>
                        <dd class="def-desc">{{ $profile->describe('family_religiosity') }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Section 5: Partner Expectations -->
            <section class="def-section">
                <h2 class="text-xl mb-3">
                    Partner Expectations
                </h2>
                <dl class="divide-y divide-[var(--border-subtle)]">
                    <div class="def-row">
                        <dt class="def-term">Preferred Age Range</dt>
                        <dd class="def-desc">{{ $preferredAge }}</dd>
                    </div>
                    <div class="def-row">
                        <dt class="def-term">Location Preference</dt>
                        <dd class="def-desc">{{ $partnerPreferences['preferred_location'] ?? 'No preference given' }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Report Inappropriate Profile Trigger -->
            <div class="pt-4 text-center">
                <button type="button" onclick="document.getElementById('reportModal').classList.remove('hidden')"
                        class="text-xs text-[var(--color-danger)] hover:underline font-medium inline-flex items-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/></svg>
                    <span>Report inappropriate profile or conduct</span>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- ========================================================= -->
<!-- MOBILE-FIRST STICKY BOTTOM ACTION BAR (48px TOUCH TARGET) -->
<!-- ========================================================= -->
<div class="fixed inset-x-0 bottom-14 z-30 sm:hidden bg-[var(--bg-surface)] border-t border-[var(--border-default)] p-3 shadow-lg flex items-center justify-between gap-3">
    @if($conversation || ($existingInterest && $existingInterest->status === 'accepted'))
        <a href="{{ $conversation ? route('chat.show', $conversation->id) : route('chat.user', $targetUser->id) }}" class="btn-primary flex-1 text-sm font-bold h-12 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span>Open Chat</span>
        </a>
    @elseif($existingInterest && $existingInterest->status === 'pending')
        @if($existingInterest->recipient_id === Auth::id())
            <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST" class="flex-1 flex gap-2">
                @csrf
                <input type="hidden" name="action" value="accept">
                <button type="submit" class="btn-primary flex-1 text-sm font-bold h-12">Accept</button>
            </form>
            <form action="{{ route('interests.respond', $existingInterest->id) }}" method="POST">
                @csrf
                <input type="hidden" name="action" value="decline">
                <button type="submit" class="btn-secondary h-12">Decline</button>
            </form>
        @else
            <span class="text-xs text-[var(--secondary-text)] font-semibold text-center flex-1 py-3">
                Interest Sent &bull; Awaiting Reply
            </span>
        @endif
    @elseif($existingInterest)
        <span class="flex-1 py-3 text-center text-sm font-semibold text-[var(--text-secondary)]">
            {{ $existingInterest->status === 'pending_wali' ? 'Awaiting guardian approval' : 'Interest '.str_replace('_', ' ', $existingInterest->status) }}
        </span>
    @else
        <button type="button" onclick="document.getElementById('sendInterestModal').classList.remove('hidden')" class="btn-primary flex-1 text-sm font-bold h-12 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            <span>Express Halal Interest</span>
        </button>
    @endif

    <form action="{{ route('bookmarks.toggle', $targetUser->id) }}" method="POST" class="shrink-0">
        @csrf
        <button type="submit" class="h-12 w-12 rounded-[var(--radius-sm)] border border-[var(--border-default)] {{ $isBookmarked ? 'bg-[var(--secondary-subtle)] text-[var(--secondary-text)]' : 'bg-[var(--bg-surface)] text-[var(--text-muted)]' }} flex items-center justify-center">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="{{ $isBookmarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
        </button>
    </form>
</div>

<!-- ========================================================= -->
<!-- SEND INTEREST MODAL                                       -->
<!-- ========================================================= -->
<div id="sendInterestModal" class="hidden fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="card-ledger max-h-[90vh] max-w-lg w-full overflow-y-auto p-6 sm:p-7 space-y-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--secondary-text)] block">Matrimonial Etiquette</span>
            <h3 class="text-xl font-serif font-bold text-[var(--text-primary)] mt-0.5">Express Halal Interest</h3>
            <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">
                @if($profile->wali_required)
                    Notice: This candidate has linked guardian oversight. Inquiries are reviewed under Shariah etiquette before messaging opens.
                @else
                    Express your interest respectfully. If accepted by both parties, private conversation will unlock.
                @endif
            </p>
        </div>

        <form action="{{ route('interests.send', $targetUser->id) }}" method="POST" class="space-y-4">
            @csrf
            <div x-data="{ note: '', lines: @js(array_values($openingLines)) }">
                <label for="interest_note" class="field-label">Your first message <span class="font-normal text-[var(--text-muted)]">(optional)</span></label>
                <textarea id="interest_note" name="note" rows="4" maxlength="1000" x-model="note"
                          class="field-input"></textarea>
                <p class="field-hint" id="opening-lines">Not sure how to begin? Pick a line and make it your own.</p>
                <div class="mt-2 space-y-2" role="group" aria-labelledby="opening-lines">
                    <template x-for="line in lines" :key="line">
                        <button type="button" @click="note = line; $nextTick(() => document.getElementById('interest_note').focus())"
                                class="block w-full cursor-pointer rounded-[var(--radius-sm)] border border-[var(--border-default)] px-3 py-2.5 text-left text-sm text-[var(--text-secondary)] hover:border-[var(--accent-primary)]"
                                :class="note === line && 'border-[var(--accent-primary)] bg-[var(--accent-subtle)]'" x-text="line"></button>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="document.getElementById('sendInterestModal').classList.add('hidden')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs font-bold px-5">Send Interest Inquiry</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- REPORT CANDIDATE MODAL                                    -->
<!-- ========================================================= -->
<div id="reportModal" class="hidden fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="card-ledger max-h-[90vh] max-w-lg w-full overflow-y-auto p-6 sm:p-7 space-y-4">
        <div>
            <h3 class="text-xl font-serif font-bold text-[var(--text-primary)]">Report Candidate Conduct</h3>
            <p class="text-xs text-[var(--text-secondary)] mt-1.5 leading-relaxed">Reports are reviewed confidentially by trained female and male moderation staff.</p>
        </div>

        <form action="{{ route('reports.store') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="reported_id" value="{{ $targetUser->id }}">

            <div>
                <label for="report_reason" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Reason for Report</label>
                <select id="report_reason" name="reason" required class="w-full h-11 px-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-primary)] text-xs outline-none">
                    <option value="">Select a reason</option>
                    <option value="inappropriate_language">Inappropriate or disrespectful language</option>
                    <option value="harassment">Harassment or undue pressure</option>
                    <option value="money_request">Asked for money or gifts</option>
                    <option value="fake_profile">Suspicious or misleading profile details</option>
                    <option value="external_solicitation">Commercial solicitation or spam</option>
                    <option value="contact_sharing_violation">Unauthorized phone number sharing</option>
                </select>
            </div>

            <div>
                <label for="report_details" class="block text-xs font-semibold text-[var(--text-secondary)] mb-1.5">Details for Staff Review</label>
                <textarea id="report_details" name="details" rows="3" class="w-full p-3 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-primary)] text-xs outline-none leading-relaxed" placeholder="Please describe what occurred..."></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="document.getElementById('reportModal').classList.add('hidden')" class="btn-secondary text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs font-bold bg-[#991b1b] text-white hover:bg-[#991b1b]">Submit Report</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            ['sendInterestModal', 'reportModal'].forEach((id) => document.getElementById(id).classList.add('hidden'));
        }
    });
</script>
@endsection
