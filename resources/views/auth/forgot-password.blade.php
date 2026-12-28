@extends('layouts.app')

@section('title', 'Forgot Password • Global Nikkah')

@section('content')
<x-auth.shell heading="Reset your password" intro="Enter your email address and we will send you a secure link to choose a new password.">
            <!-- Session Status Alert -->
            @if (session('status'))
                <div class="mb-4 p-3.5 rounded-[var(--radius-sm)] bg-[var(--color-success-bg)] border border-[var(--color-success-border)] text-sm text-[var(--color-success)] flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <!-- Developer Local Testing Quick Link when in log mode -->
            @if (session('dev_reset_url'))
                <div class="mb-4 p-3.5 rounded-[var(--radius-sm)] bg-[var(--secondary-subtle)] border border-[var(--secondary-border)] text-sm text-[var(--secondary-text)]">
                    <strong class="font-bold block mb-1">Local Testing Shortcut:</strong>
                    <p class="text-[11px] mb-2 leading-relaxed">
                        @if(config('mail.default') === 'log')
                            Your environment is currently set to log mail. You can use the link below to test immediately:
                        @else
                            Direct test link:
                        @endif
                    </p>
                    <a href="{{ session('dev_reset_url') }}" class="font-bold underline">
                        Proceed to reset password &rarr;
                    </a>
                </div>
            @endif

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="mb-4 p-3.5 rounded-[var(--radius-sm)] bg-[var(--color-danger-bg)] border border-[var(--color-danger-border)] text-sm text-[var(--color-danger)]">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="field-label">
                        Email address
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           class="field-input"
                           placeholder="your.email@example.com">
                </div>

                <button type="submit" class="btn-primary w-full">
                    Send password reset link
                </button>
            </form>

            <div class="mt-8 pt-6 text-[0.95rem] text-[var(--text-secondary)] border-t border-[var(--border-subtle)]">
                Remembered your password? <a href="{{ route('login') }}" class="font-bold text-[var(--accent-text)] hover:underline">Return to sign in</a>
            </div>
</x-auth.shell>
@endsection
