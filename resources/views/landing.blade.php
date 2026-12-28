@extends('layouts.app')

@section('title', 'Global Nikkah • International Muslim Matrimonial Platform')
@section('meta_description', 'Connect with practicing Muslims worldwide for serious marriage. Verified profiles, family guardian participation, and default photo privacy.')
@section('canonical_url', route('landing'))
@section('robots', 'index, follow')

@section('content')
{{-- Hero: the photo reveal shows the one rule the platform is built on --}}
<section class="night-surface">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pb-32 pt-14 sm:px-6 sm:pt-20 lg:grid-cols-12 lg:gap-8 lg:px-8 lg:pb-40">
        <div class="lg:col-span-7">
            <h1 class="max-w-2xl text-[2.75rem] leading-[1.05] text-white sm:text-6xl lg:text-7xl">Find your spouse, with your dignity intact.</h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/80">
                Meet practising Muslims who are serious about marriage. Photos stay blurred until you both agree, and your family can be there from the first message.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn-gold">Create a free profile</a>
                <a href="{{ route('how-it-works') }}" class="btn-dark-secondary">See how it works</a>
            </div>
        </div>

        <div class="lg:col-span-5" x-data="{ you: false, them: false, get open() { return this.you && this.them } }">
            <div class="mx-auto max-w-[21rem]">
                <div class="relative mx-auto w-60 sm:w-64">
                    <svg viewBox="0 0 300 380" class="w-full" role="img" :aria-label="open ? 'Example portrait, now visible' : 'Example portrait, blurred'">
                        <defs>
                            <clipPath id="reveal-arch"><path d="M12 368V160C12 92 78 66 150 12c72 54 138 80 138 148v208Z"/></clipPath>
                            <linearGradient id="reveal-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f3dcae"/><stop offset="1" stop-color="#c98f45"/></linearGradient>
                        </defs>
                        <g clip-path="url(#reveal-arch)">
                            <g :style="open ? 'filter: blur(0)' : 'filter: blur(17px)'" style="filter: blur(17px); transition: filter 900ms cubic-bezier(0.2, 0, 0, 1)">
                                <rect width="300" height="380" fill="url(#reveal-sky)"/>
                                <circle cx="222" cy="104" r="30" fill="#fff6e0"/>
                                <path d="M0 262c60-34 108-30 160-8s100 16 140-12v138H0Z" fill="#a86f2d"/>
                                <path d="M58 380c4-74 36-104 92-104s88 30 92 104Z" fill="#0f5a48"/>
                                <path d="M150 116c-46 0-68 34-66 84 2 46 14 78 22 92 28 16 60 16 88 0 8-14 20-46 22-92 2-50-20-84-66-84Z" fill="#146b56"/>
                                <path d="M150 146c-26 0-38 20-37 48 1 32 18 56 37 56s36-24 37-56c1-28-11-48-37-48Z" fill="#e9bd93"/>
                                <path d="M113 190c4-28 16-44 37-44s33 16 37 44c-8-18-20-26-37-26s-29 8-37 26Z" fill="#0f5a48"/>
                                <path d="M134 200h10M158 200h10" stroke="#5b3a22" stroke-width="3" stroke-linecap="round"/>
                                <path d="M141 226c6 5 12 5 18 0" fill="none" stroke="#a3593d" stroke-width="3" stroke-linecap="round"/>
                            </g>
                        </g>
                        <path d="M12 368V160C12 92 78 66 150 12c72 54 138 80 138 148v208Z" fill="none" stroke="#e2b96b" stroke-width="3"/>
                    </svg>
                </div>

                <p class="mt-5 text-center font-serif text-xl text-white" aria-live="polite" x-text="open ? 'You both agreed. The photo is shared.' : (you || them ? 'One yes is not enough.' : 'Try it: who has agreed?')">Try it: who has agreed?</p>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    @foreach(['you' => 'You agree', 'them' => 'They agree'] as $side => $label)
                        <button type="button" @click="{{ $side }} = ! {{ $side }}" :aria-pressed="{{ $side }}" aria-pressed="false"
                                class="flex h-12 cursor-pointer items-center justify-center gap-2.5 rounded-[var(--radius-sm)] border text-[0.95rem] font-semibold transition-colors"
                                :class="{{ $side }} ? 'border-[#e2b96b] bg-[#e2b96b] text-[#10231c]' : 'border-white/35 text-white hover:border-white/70'">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path x-show="! {{ $side }}" d="M7 11V8a5 5 0 0 1 10 0v3M5 11h14v10H5z"/><path x-show="{{ $side }}" x-cloak d="m5 12 5 5L20 7"/></svg>
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Finder --}}
<section class="relative z-10 mx-auto -mt-20 max-w-6xl px-4 sm:px-6 lg:px-8" aria-labelledby="finder-title">
    <form action="{{ route('discovery.index') }}" method="GET"
          class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 shadow-lg sm:p-7">
        <h2 id="finder-title" class="text-2xl">Who are you hoping to meet?</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.3fr_1.3fr_auto] lg:items-end">
            <div>
                <span class="field-label" id="finder-age">Age</span>
                <div class="flex items-center gap-2" role="group" aria-labelledby="finder-age">
                    <input type="number" name="age_min" min="18" max="100" inputmode="numeric" placeholder="From" aria-label="Youngest age" class="field-input">
                    <input type="number" name="age_max" min="18" max="100" inputmode="numeric" placeholder="To" aria-label="Oldest age" class="field-input">
                </div>
            </div>
            <div>
                <label for="finder-country" class="field-label">Country</label>
                <select id="finder-country" name="country" class="field-input">
                    <option value="">Anywhere</option>
                    @foreach(config('countries') as $country)
                        <option value="{{ $country['name'] }}">{{ $country['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="finder-prayer" class="field-label">Prayer</label>
                <select id="finder-prayer" name="prayer_frequency" class="field-input">
                    <option value="">Any</option>
                    <option value="5x_daily">Five times a day</option>
                    <option value="occasional">Most prayers, striving</option>
                </select>
            </div>
            <button type="submit" class="btn-primary w-full lg:w-auto">Search</button>
        </div>
        @guest
            <p class="field-hint">Profiles are only shown to members, so we will ask you to sign in or join first.</p>
        @endguest
    </form>
</section>

{{-- Live numbers, once there are enough members --}}
@if($showStats)
<section class="mx-auto max-w-6xl px-4 pt-14 sm:px-6 lg:px-8" aria-label="Community numbers">
    <dl class="grid grid-cols-3 divide-x divide-[var(--border-default)] text-center">
        @foreach([
            'Active Seekers' => number_format($stats['active_seekers'] ?? 0),
            'ID Verified' => ($stats['verified_percentage'] ?? 0).'%',
            'Free Wali Accounts' => number_format($stats['wali_accounts'] ?? 0),
        ] as $label => $value)
            <div class="flex flex-col-reverse justify-end px-2">
                <dt class="mt-1 text-sm text-[var(--text-muted)]">{{ $label }}</dt>
                <dd class="font-serif text-4xl text-[var(--text-primary)] sm:text-5xl">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>
@endif

{{-- Recently joined --}}
@if($recentProfiles->isNotEmpty())
    <section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="text-3xl sm:text-4xl">Recently joined</h2>
            <a href="{{ route('discovery.index') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Browse all profiles</a>
        </div>

        <div class="-mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-4 sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 lg:grid-cols-4">
            @foreach($recentProfiles->take(4) as $profile)
                <a href="{{ route('discovery.show', $profile->user_id) }}" class="candidate-card w-[72vw] max-w-72 shrink-0 snap-start sm:w-auto sm:max-w-none">
                    <div class="aspect-[4/5] overflow-hidden">
                        <x-candidate.portrait :profile="$profile" :name="$profile->user->first_name" class="portrait-zoom" />
                    </div>
                    <div class="p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="truncate text-xl">{{ $profile->user->first_name }}@if($profile->user->age), {{ $profile->user->age }}@endif</h3>
                            @if($profile->user->is_verified)
                                <span class="badge-verified shrink-0">Verified</span>
                            @endif
                        </div>
                        <p class="mt-1 truncate text-sm text-[var(--text-secondary)]">{{ $profile->locationLabel() }}</p>
                        <p class="truncate text-sm text-[var(--text-muted)]">{{ $profile->profession ?: 'Profession not specified' }}</p>
                        <p class="mt-3 border-t border-[var(--border-subtle)] pt-3 text-sm text-[var(--secondary-text)]">
                            {{ $profile->wali_required || $profile->user->isWaliDependent() ? 'Wali Chaperoned' : 'Self-guided' }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- How it works --}}
<section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6 lg:px-8">
    <div class="grid gap-10 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <h2 class="text-3xl sm:text-4xl">From first profile to nikah</h2>
            <p class="mt-4 text-[var(--text-secondary)]">Four steps, at the pace you and your family choose.</p>
            <a href="{{ route('how-it-works') }}" class="mt-5 inline-block font-semibold text-[var(--accent-text)] underline underline-offset-4">Read the full guide</a>
        </div>
        <ol class="lg:col-span-8">
            @foreach([
                ['Write your profile', 'Share your deen, education, family background and what you hope for in a spouse.'],
                ['Find someone suitable', 'Search by values and character first. Every match shows what you have in common.'],
                ['Bring in your family', 'Your wali can see who has shown interest and take part in the conversation.'],
                ['Meet for nikah', 'When both families are happy, take the next step together. Your pass ends here.'],
            ] as $index => [$heading, $text])
                <li class="grid grid-cols-[3.5rem_1fr] border-t border-[var(--border-default)] py-6 last:border-b">
                    <span class="font-serif text-3xl leading-none text-[var(--secondary-text)]" aria-hidden="true">{{ $index + 1 }}</span>
                    <div>
                        <h3 class="text-xl">{{ $heading }}</h3>
                        <p class="mt-1.5 text-[var(--text-secondary)]">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Who can see what --}}
<section class="mt-24 border-y border-[var(--border-subtle)] bg-[var(--bg-band)]">
    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <h2 class="text-3xl sm:text-4xl">Who can see what</h2>
        <p class="mt-4 max-w-2xl text-lg text-[var(--text-secondary)]">You should never have to guess. This is the default for every member.</p>

        <div class="mt-8 overflow-x-auto rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
            <table class="w-full min-w-[36rem] text-left">
                <thead class="border-b border-[var(--border-default)] text-sm text-[var(--text-muted)]">
                    <tr>
                        <th scope="col" class="px-5 py-4 font-semibold"><span class="sr-only">Detail</span></th>
                        <th scope="col" class="px-5 py-4 font-semibold">Any member</th>
                        <th scope="col" class="px-5 py-4 font-semibold">After you both agree</th>
                        <th scope="col" class="px-5 py-4 font-semibold">Your linked wali</th>
                    </tr>
                </thead>
                <tbody class="text-[0.95rem]">
                    @foreach([
                        ['Your biodata', 'Visible', 'Visible', 'Visible'],
                        ['Your photos', 'Blurred', 'Visible', 'Visible'],
                        ['Your messages', 'Never', 'The two of you', 'Can take part'],
                        ['Your phone number', 'Never', 'Never', 'Never'],
                    ] as [$detail, $member, $matched, $wali])
                        <tr class="border-b border-[var(--border-subtle)] last:border-0">
                            <th scope="row" class="px-5 py-4 font-semibold text-[var(--text-primary)]">{{ $detail }}</th>
                            @foreach([$member, $matched, $wali] as $access)
                                <td class="px-5 py-4 {{ in_array($access, ['Never', 'Blurred'], true) ? 'text-[var(--text-muted)]' : 'font-medium text-[var(--accent-text)]' }}">{{ $access }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Pricing --}}
<section class="mx-auto max-w-6xl px-4 pt-24 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-baseline justify-between gap-3">
        <h2 class="text-3xl sm:text-4xl">Pay Once Until Nikah</h2>
        <a href="{{ route('subscription.pricing') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Compare plans</a>
    </div>
    <p class="mt-4 max-w-2xl text-lg text-[var(--text-secondary)]">No monthly subscription. One payment lasts until you marry.</p>

    <div class="mt-10 grid gap-6 md:grid-cols-3">
        @foreach($plans as $plan)
            <div class="flex flex-col rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-7">
                <h3 class="text-xl">{{ $plan->name }}</h3>
                <p class="mt-4 font-serif text-5xl text-[var(--text-primary)]">${{ number_format($plan->monthly_price, 0) }}</p>
                <p class="mt-1 text-sm text-[var(--text-muted)]">{{ $plan->monthly_price > 0 ? 'One-time payment' : 'Free' }}</p>
                <p class="mt-5 flex-1 text-[0.95rem] leading-relaxed text-[var(--text-secondary)]">{{ $plan->description ?: 'Respectful matchmaking with verified introductions.' }}</p>
                <a href="{{ route('register') }}" class="{{ $plan->monthly_price > 0 ? 'btn-primary' : 'btn-secondary' }} mt-7 w-full">{{ $plan->monthly_price > 0 ? 'Choose this pass' : 'Start for free' }}</a>
            </div>
        @endforeach
    </div>
</section>

{{-- Questions --}}
<section class="mx-auto max-w-3xl px-4 py-24 sm:px-6 lg:px-8">
    <h2 class="text-3xl sm:text-4xl">Questions families ask</h2>
    <div class="mt-8 border-b border-[var(--border-default)]">
        @foreach([
            ['Can someone save my photo before I agree?', 'They only ever receive a blurred copy. The clear photo is not sent to their device until you both accept, or you grant access yourself.'],
            ['What does the Verified badge mean?', 'The member sent an identity document and a moderator approved it. Confirming an email address does not earn the badge.'],
            ['Does my wali need to pay?', 'No. Guardian accounts are free. You choose how involved your wali is, from viewing to approving each introduction.'],
            ['Can I leave whenever I want?', 'Yes. You can pause your account or permanently delete it and your personal data from your settings.'],
        ] as [$question, $answer])
            <details class="group border-t border-[var(--border-default)]">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-serif text-xl text-[var(--text-primary)] [&::-webkit-details-marker]:hidden">
                    {{ $question }}
                    <svg class="h-5 w-5 shrink-0 text-[var(--secondary-text)] transition-transform group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </summary>
                <p class="pb-6 pr-10 text-[var(--text-secondary)]">{{ $answer }}</p>
            </details>
        @endforeach
    </div>
</section>
@endsection
