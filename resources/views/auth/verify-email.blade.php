@extends('layouts.app')

@section('title', 'Verify Your Email Address • Global Nikkah')

@section('content')
<x-auth.shell heading="Verify your email address" intro="Everyone confirms their email before they can search or contact others.">
    <div class="space-y-6" x-data x-init="sessionStorage.removeItem('nikah_registration_draft')">
            @php
                $targetEmail = session('registered_email') ?? session('unverified_email') ?? (Auth::check() ? Auth::user()->email : null);
                $devUser = Auth::user() ?? ($targetEmail ? \App\Models\User::where('email', $targetEmail)->first() : null);
                $devVerifyUrl = ($devUser && app()->environment('local')) ? URL::temporarySignedRoute(
                    'verification.verify',
                    now()->addMinutes(2880),
                    ['id' => $devUser->getKey(), 'hash' => sha1($devUser->getEmailForVerification())]
                ) : null;
            @endphp

            @if ($errors->any())
                <div role="alert" class="rounded-[var(--radius-sm)] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-sm font-medium text-[var(--color-danger)]">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if(session('status') === 'verification-link-sent')
                <div class="p-3.5 rounded-[var(--radius-sm)] bg-[var(--color-success-bg)] border border-[var(--color-success-border)] text-sm text-[var(--color-success)] flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
                    <span>A fresh verification link has been sent to your email inbox.</span>
                </div>
            @endif

            <div class="p-4 rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] border border-[var(--border-subtle)] text-sm text-[var(--text-secondary)] space-y-2">
                <p class="text-sm font-bold uppercase tracking-wider text-[var(--text-muted)]">Verification sent to</p>
                <p class="text-sm font-bold text-[var(--text-primary)] break-all">
                    {{ $targetEmail ?: 'your registered email address' }}
                </p>
                <p class="text-sm text-[var(--text-muted)] pt-1">
                    Open the link in that email to activate your account. If it has not arrived in a few minutes, check your spam folder.
                </p>
            </div>

            <!-- Resend Form -->
            <div class="pt-2 border-t border-[var(--border-subtle)] space-y-3">
                <p class="text-sm text-center text-[var(--text-secondary)]">
                    Did not receive the message?
                </p>

                <form action="{{ route('verification.send') }}" method="POST" class="space-y-3" x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    @if(! $targetEmail)
                        <div>
                            <label for="email" class="field-label">Email address</label>
                            <input type="email" id="email" name="email" required placeholder="Enter your registered email"
                                   class="field-input">
                        </div>
                    @else
                        <input type="hidden" name="email" value="{{ $targetEmail }}">
                    @endif

                    <button type="submit"
                            :disabled="submitting"
                            class="btn-secondary w-full">
                        <span x-show="!submitting">Resend verification email</span>
                        <span x-show="submitting" x-cloak>Sending link...</span>
                    </button>
                </form>

                @if($devVerifyUrl)
                    <div class="mt-4 p-3 rounded-[var(--radius-sm)] bg-[var(--secondary-subtle)] border border-[var(--secondary-border)] text-center space-y-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--secondary-text)] block">Local Development Link</span>
                        <a href="{{ $devVerifyUrl }}" class="text-sm font-bold text-[var(--accent-text)] underline block">
                            Click here to verify email directly &rarr;
                        </a>
                    </div>
                @endif
            </div>

            <div class="text-center pt-2 text-sm text-[var(--text-muted)]">
                @auth
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="text-[var(--text-secondary)] hover:text-[var(--color-danger)] underline cursor-pointer">
                        Sign out or use a different account
                    </button>
                </form>
                @else
                    <a href="{{ route('login') }}" class="underline underline-offset-4">Back to sign in</a>
                @endauth
            </div>
    </div>
</x-auth.shell>
@endsection
