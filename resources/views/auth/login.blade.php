@extends('layouts.app')

@section('title', 'Sign In • Global Nikkah')

@section('content')
@php $cameFromSearch = str_contains((string) session('url.intended'), '/discover'); @endphp

<x-auth.shell heading="Assalamu Alaikum"
              :intro="$cameFromSearch ? 'Sign in to see your matches. New here? Creating a profile is free.' : 'Sign in to continue your search or review guardian requests.'">

    @if ($errors->any())
        <div role="alert" class="mb-6 space-y-1 rounded-[var(--radius-sm)] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] px-4 py-3 text-sm font-medium text-[var(--color-danger)]">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="space-y-5"
          x-data="loginForm(@js(['email' => is_string(old('email')) ? old('email') : '']))" @submit="submit($event)">
        @csrf

        <x-form.field name="email" label="Email address">
            <input type="email" id="email" name="email" x-model="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   @input="delete errors.email" :aria-invalid="Boolean(errors.email)" aria-describedby="email-error"
                   class="field-input" placeholder="name@example.com">
        </x-form.field>

        <x-form.field name="password" label="Password">
            <x-slot:action>
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-[var(--accent-text)] underline-offset-4 hover:underline">Forgot password?</a>
            </x-slot:action>
            <x-form.password name="password" x-model="password" @input="delete errors.password"
                             ::aria-invalid="Boolean(errors.password)" aria-describedby="password-error" />
        </x-form.field>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--text-secondary)]">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-[var(--accent-primary)]">
            <span>Keep me signed in on this device</span>
        </label>

        <x-turnstile-captcha :enabled="$turnstileEnabled" :site-key="$turnstileSiteKey" action="login" />

        <button type="submit" class="btn-primary w-full" :disabled="submitting">
            <span x-text="submitting ? 'Signing in…' : 'Sign in'">Sign in</span>
        </button>
    </form>

    <p class="mt-8 border-t border-[var(--border-subtle)] pt-6 text-[0.95rem] text-[var(--text-secondary)]">
        New to Global Nikkah?
        <a href="{{ route('register') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Create a free profile</a>
    </p>
</x-auth.shell>

@if($turnstileEnabled)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
@endsection
