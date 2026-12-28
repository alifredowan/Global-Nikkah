@extends('layouts.app')

@section('title', 'Set New Password • Global Nikkah')

@section('content')
<x-auth.shell heading="Set a new password" intro="Use 8 or more characters with upper and lower case letters, a number and a symbol.">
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

            <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="field-label">
                        Email address
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autofocus
                           class="field-input"
                           placeholder="your.email@example.com">
                </div>

                <div>
                    <label for="password" class="field-label">
                        New password
                    </label>
                    <div class="relative" x-data="{ showPass: false }">
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                               class="field-input pr-12"
                               placeholder="At least 8 characters">
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] hover:text-[var(--text-primary)] p-1 cursor-pointer"
                                aria-label="Toggle password visibility"
                                tabindex="-1">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="field-label">
                        Confirm new password
                    </label>
                    <div class="relative" x-data="{ showConfirm: false }">
                        <input :type="showConfirm ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password"
                               class="field-input pr-12"
                               placeholder="Re-enter password">
                        <button type="button" @click="showConfirm = !showConfirm"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] hover:text-[var(--text-primary)] p-1 cursor-pointer"
                                aria-label="Toggle password visibility"
                                tabindex="-1">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full mt-2">
                    Update password
                </button>
            </form>

            <div class="mt-8 pt-6 text-[0.95rem] text-[var(--text-secondary)] border-t border-[var(--border-subtle)]">
                Back to <a href="{{ route('login') }}" class="font-bold text-[var(--accent-text)] hover:underline">Sign in</a>
            </div>
</x-auth.shell>
@endsection
