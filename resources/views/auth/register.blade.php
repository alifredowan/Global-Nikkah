@extends('layouts.app')

@section('title', 'Register - Global Nikkah')

@section('content')
@php
    $oldText = fn (string $key, string $default = ''): string => is_string(old($key)) ? old($key) : $default;
    $registerState = [
        'values' => [
            'role' => $oldText('role', request('role') === 'wali' ? 'wali' : 'seeker'),
            'name' => $oldText('name'),
            'email' => $oldText('email'),
            'phone' => $oldText('phone'),
            'phone_country' => $oldText('phone_country'),
            'gender' => $oldText('gender'),
            'dob' => $oldText('dob'),
            'marital_status' => $oldText('marital_status'),
            'relationship_type' => $oldText('relationship_type'),
        ],
        'errors' => (object) collect($errors->getMessages())->map(fn (array $messages): string => $messages[0])->all(),
    ];
@endphp

<x-auth.shell heading="Create your free profile" wide>
    <form action="{{ route('register') }}" method="POST"
          x-data="registerForm(@js($registerState))" @submit="submit($event)">
        @csrf
        <input type="hidden" name="role" value="{{ $registerState['values']['role'] }}" :value="role">

        {{-- Progress --}}
        <ol class="mb-8 grid grid-cols-3 gap-2" aria-label="Registration progress">
            @foreach([1 => 'Account', 2 => 'About you', 3 => 'Password'] as $number => $title)
                <li>
                    <button type="button" @click="goTo({{ $number }})" :aria-current="step === {{ $number }} ? 'step' : null"
                            class="w-full cursor-pointer border-t-[3px] pt-2 text-left text-sm transition-colors"
                            :class="step >= {{ $number }} ? 'border-[var(--accent-primary)] font-semibold text-[var(--text-primary)]' : 'border-[var(--border-default)] text-[var(--text-muted)]'">
                        {{ $number }}. {{ $title }}
                    </button>
                </li>
            @endforeach
        </ol>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-[var(--radius-sm)] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-sm text-[var(--color-danger)]">
                <p class="font-semibold">Your account was not created yet. Please correct:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-show="draftRestored" x-cloak class="mb-6 flex flex-wrap items-center justify-between gap-2 rounded-[var(--radius-sm)] bg-[var(--accent-subtle)] px-4 py-3 text-sm text-[var(--accent-text)]">
            <span>We kept what you typed earlier in this tab.</span>
            <button type="button" @click="clearDraft()" class="cursor-pointer font-semibold underline underline-offset-4">Start over</button>
        </div>

        {{-- Step 1: account type --}}
        <fieldset x-show="step === 1">
            <legend class="mb-4 font-serif text-xl font-medium text-[var(--text-primary)]">Who is this account for?</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach([
                    'seeker' => ['I am looking to marry', 'Create your own profile and meet people who share your values.'],
                    'wali' => ['I am a guardian (wali)', 'Support your daughter, sister or ward. Guardian accounts are always free.'],
                ] as $value => [$title, $text])
                    <button type="button" @click="role = '{{ $value }}'" :aria-pressed="role === '{{ $value }}'"
                            class="cursor-pointer rounded-[var(--radius-md)] border p-5 text-left transition-colors"
                            :class="role === '{{ $value }}' ? 'border-[var(--accent-primary)] bg-[var(--accent-subtle)] ring-1 ring-[var(--accent-primary)]' : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'">
                        <span class="block font-semibold text-[var(--text-primary)]">{{ $title }}</span>
                        <span class="mt-1.5 block text-sm leading-relaxed text-[var(--text-secondary)]">{{ $text }}</span>
                    </button>
                @endforeach
            </div>
            <button type="button" @click="goTo(2)" class="btn-primary mt-8 w-full">Continue</button>
        </fieldset>

        {{-- Step 2: personal details --}}
        <div x-show="step === 2" class="space-y-5">
            <h2 x-ref="heading" tabindex="-1" class="text-xl font-medium outline-none focus-visible:shadow-none"
                x-text="isWali ? 'About you, the guardian' : 'About you'">About you</h2>

            <x-form.field name="name" label="Full name">
                <input type="text" id="name" name="name" x-model="name" value="{{ $oldText('name') }}" required minlength="2" maxlength="255" autocomplete="name"
                       @blur="name && check('name')" :aria-invalid="Boolean(errors.name)" aria-describedby="name-error" class="field-input">
            </x-form.field>

            <x-form.field name="email" label="Email address" hint="We send a link here to confirm it is you.">
                <input type="email" id="email" name="email" x-model="email" value="{{ $oldText('email') }}" required maxlength="255" autocomplete="email"
                       @blur="email && check('email')" :aria-invalid="Boolean(errors.email)" aria-describedby="email-error" class="field-input" placeholder="name@example.com">
            </x-form.field>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.field name="gender" label="Gender">
                    <select id="gender" name="gender" x-model="gender" required :aria-invalid="Boolean(errors.gender)" aria-describedby="gender-error" class="field-input">
                        <option value="">Select</option>
                        <option value="male">Male (brother)</option>
                        <option value="female">Female (sister)</option>
                    </select>
                </x-form.field>

                <x-form.field name="dob" label="Date of birth" hint="You must be 18 or older.">
                    <x-form.date-picker label="Choose your date of birth" x-model="dob">
                        <input type="text" id="dob" name="dob" x-model="dob" value="{{ $oldText('dob') }}" required inputmode="numeric" :inputmode="touch ? 'none' : 'numeric'" maxlength="10" autocomplete="off"
                               @input="formatBirthDate($event)" @blur="dob && ! open && check('dob')" :aria-invalid="Boolean(errors.dob)" aria-describedby="dob-error"
                               class="field-input pr-12" placeholder="dd/mm/yyyy">
                    </x-form.date-picker>
                </x-form.field>
            </div>

            <x-form.field name="marital_status" label="Marital status" x-show="! isWali">
                <select id="marital_status" name="marital_status" x-model="marital_status" :required="! isWali" :disabled="isWali"
                        :aria-invalid="Boolean(errors.marital_status)" aria-describedby="marital_status-error" class="field-input">
                    <option value="">Select</option>
                    <option value="never_married">Never married</option>
                    <option value="divorced">Divorced</option>
                    <option value="widowed">Widowed</option>
                    <option value="annulled">Annulled</option>
                </select>
            </x-form.field>

            <x-form.field name="relationship_type" label="Your relationship to the candidate" x-show="isWali" x-cloak>
                <select id="relationship_type" name="relationship_type" x-model="relationship_type" :required="isWali" :disabled="! isWali"
                        :aria-invalid="Boolean(errors.relationship_type)" aria-describedby="relationship_type-error" class="field-input">
                    <option value="">Select</option>
                    <option value="father">Father</option>
                    <option value="brother">Brother</option>
                    <option value="uncle">Uncle</option>
                    <option value="grandfather">Grandfather</option>
                    <option value="other_mahram">Other mahram or legal guardian</option>
                </select>
            </x-form.field>

            <x-form.field name="phone" label="Phone number" optional hint="Never shown on your profile.">
                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-2">
                    <select name="phone_country" x-model="phone_country" aria-label="Country code"
                            :aria-invalid="Boolean(errors.phone_country)" aria-describedby="phone_country-error" class="field-input">
                        <option value="">Country code</option>
                        @foreach($countries as $code => $country)
                            <option value="{{ $code }}">{{ $country['name'] }} (+{{ $country['dial_code'] }})</option>
                        @endforeach
                    </select>
                    <input type="tel" id="phone" name="phone" x-model="phone" value="{{ $oldText('phone') }}" autocomplete="tel-national"
                           :aria-invalid="Boolean(errors.phone)" aria-describedby="phone-error" class="field-input">
                </div>
                <p id="phone_country-error" class="field-error" x-show="errors.phone_country" x-text="errors.phone_country" x-cloak></p>
            </x-form.field>

            <div class="flex gap-3 pt-3">
                <button type="button" @click="step = 1" class="btn-secondary">Back</button>
                <button type="button" @click="goTo(3)" class="btn-primary flex-1">Continue</button>
            </div>
        </div>

        {{-- Step 3: password and agreement --}}
        <div x-show="step === 3" class="space-y-5">
            <h2 class="text-xl font-medium">Secure your account</h2>

            <x-form.field name="password" label="Password">
                <x-form.password name="password" toggle="showPass" autocomplete="new-password" maxlength="72" x-model="password"
                                 ::aria-invalid="Boolean(errors.password)" aria-describedby="password-error password-rules" />
            </x-form.field>

            <ul id="password-rules" class="grid gap-x-4 gap-y-1.5 text-sm sm:grid-cols-2">
                <template x-for="rule in passwordRules" :key="rule.label">
                    <li class="flex items-center gap-2" :class="rule.met ? 'text-[var(--color-success)]' : 'text-[var(--text-muted)]'">
                        <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-current" aria-hidden="true">
                            <svg x-show="rule.met" class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        <span x-text="rule.label"></span>
                        <span class="sr-only" x-text="rule.met ? '(met)' : '(not met)'"></span>
                    </li>
                </template>
            </ul>

            <x-form.field name="password_confirmation" label="Repeat password">
                <x-form.password name="password_confirmation" toggle="showConfirm" autocomplete="new-password" maxlength="72" x-model="password_confirmation"
                                 @blur="password_confirmation && check('password_confirmation')"
                                 ::aria-invalid="Boolean(errors.password_confirmation)" aria-describedby="password_confirmation-error" />
            </x-form.field>

            <x-turnstile-captcha :enabled="$turnstileEnabled" :site-key="$turnstileSiteKey" action="register" />

            <div>
                <label class="flex cursor-pointer items-start gap-3 text-sm leading-relaxed text-[var(--text-secondary)]">
                    <input type="checkbox" name="terms" value="1" x-model="terms" required :aria-invalid="Boolean(errors.terms)" aria-describedby="terms-error"
                           class="mt-1 h-4 w-4 shrink-0 accent-[var(--accent-primary)]">
                    <span>
                        I am here only for marriage, I will communicate with Islamic etiquette, and I accept the
                        <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-[var(--accent-text)] underline">Terms of Service</a> and
                        <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-[var(--accent-text)] underline">Privacy Policy</a>.
                    </span>
                </label>
                <p id="terms-error" class="field-error" x-show="errors.terms" x-text="errors.terms" x-cloak></p>
            </div>

            <div class="flex gap-3 pt-3">
                <button type="button" @click="step = 2" class="btn-secondary">Back</button>
                <button type="submit" class="btn-primary flex-1" :disabled="submitting">
                    <span x-text="submitting ? 'Creating your account…' : (isWali ? 'Create guardian account' : 'Create my profile')">Create my profile</span>
                </button>
            </div>
        </div>
    </form>

    <p class="mt-8 border-t border-[var(--border-subtle)] pt-6 text-[0.95rem] text-[var(--text-secondary)]">
        Already registered?
        <a href="{{ route('login') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Sign in</a>
    </p>
</x-auth.shell>

@if($turnstileEnabled)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endsection
