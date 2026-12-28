@extends('layouts.secure')

@section('title', 'Two-step sign in')

@section('content')
@if($user->hasTwoFactorEnabled())
    <h1 class="text-3xl sm:text-4xl">Two-step sign in is on</h1>

    @if($recoveryCodes)
        <section class="mt-8" x-data="{ copied: false }">
            <h2 class="text-2xl">Save your recovery codes</h2>
            <p class="mt-2 text-[var(--text-secondary)]">These let you in if you lose your phone. Each one works once, and we cannot show them again.</p>
            <ul x-ref="codes" class="mt-5 grid grid-cols-2 gap-x-6 gap-y-2 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 font-mono text-base">
                @foreach($recoveryCodes as $recoveryCode)
                    <li>{{ $recoveryCode }}</li>
                @endforeach
            </ul>
            <div class="mt-5 flex flex-wrap gap-3">
                <button type="button" class="btn-secondary" @click="navigator.clipboard.writeText([...$refs.codes.children].map((code) => code.textContent.trim()).join('\n')).then(() => copied = true)" x-text="copied ? 'Copied' : 'Copy codes'">Copy codes</button>
                <a href="{{ route('dashboard') }}" class="btn-primary">I have saved them</a>
            </div>
        </section>
    @else
        <p class="mt-3 text-[var(--text-secondary)]">We ask for a code from your phone each time you sign in. You have {{ $recoveryCodesLeft }} recovery {{ $recoveryCodesLeft === 1 ? 'code' : 'codes' }} left.</p>
        <a href="{{ route('dashboard') }}" class="btn-primary mt-6">Go to the dashboard</a>

        <form method="POST" action="{{ route('two-factor.recovery-codes') }}" class="mt-12 space-y-5 border-t border-[var(--border-default)] pt-8">
            @csrf
            <h2 class="text-2xl">Change your setup</h2>
            <div>
                <label for="current_password" class="field-label">Your password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password" class="field-input"
                       @error('current_password') aria-invalid="true" @enderror aria-describedby="current_password-error">
                <p id="current_password-error" class="field-error">@error('current_password'){{ $message }}@enderror</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-secondary">Get new recovery codes</button>
                <button type="submit" formaction="{{ route('two-factor.disable') }}" class="btn-secondary">Move to a new phone</button>
            </div>
            <p class="text-sm text-[var(--text-muted)]">New recovery codes replace the old ones. Moving to a new phone turns the old phone off right away.</p>
        </form>
    @endif
@else
    <h1 class="text-3xl sm:text-4xl">Set up two-step sign in</h1>
    <p class="mt-3 text-[var(--text-secondary)]">Staff accounts can see identity documents and reported chats, so a password alone is not enough. This takes about a minute.</p>

    <ol class="mt-8 space-y-8">
        <li>
            <h2 class="text-xl">1. Get an authenticator app</h2>
            <p class="mt-1 text-[var(--text-secondary)]">Google Authenticator, Microsoft Authenticator and Authy all work, and all are free.</p>
        </li>
        <li>
            <h2 class="text-xl">2. Scan this code with the app</h2>
            <div class="mt-4 inline-block rounded-[var(--radius-md)] border border-[var(--border-default)] bg-white p-3" role="img" aria-label="QR code for your authenticator app">{!! $qrCode !!}</div>
            <p class="mt-3 text-sm text-[var(--text-secondary)]">Cannot scan it? Type this key into the app:</p>
            <p class="mt-1 break-all font-mono text-sm font-semibold" id="two-factor-key">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
        </li>
        <li>
            <h2 class="text-xl">3. Type the 6 digit code it shows</h2>
            <form action="{{ route('two-factor.enable') }}" method="POST" class="mt-4 space-y-5">
                @csrf
                <div>
                    <label for="code" class="field-label">6 digit code</label>
                    <input type="text" id="code" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="20"
                           @error('code') aria-invalid="true" @enderror aria-describedby="code-error" class="field-input text-lg tracking-widest">
                    <p id="code-error" class="field-error">@error('code'){{ $message }}@enderror</p>
                </div>
                <button type="submit" class="btn-primary w-full">Turn on two-step sign in</button>
            </form>
        </li>
    </ol>
@endif
@endsection
