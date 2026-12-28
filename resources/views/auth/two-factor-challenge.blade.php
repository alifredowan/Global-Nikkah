@extends('layouts.secure')

@section('title', 'Enter your sign in code')

@section('content')
<div x-data="{ recovery: false }">
    <h1 class="text-3xl sm:text-4xl">Enter your sign in code</h1>
    <p class="mt-3 text-[var(--text-secondary)]" x-show="! recovery">Open the authenticator app on your phone and type the 6 digit code for Global Nikkah.</p>
    <p class="mt-3 text-[var(--text-secondary)]" x-show="recovery" x-cloak>Type one of the recovery codes you saved. Each one works once.</p>

    <form action="{{ route('two-factor.verify') }}" method="POST" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="code" class="field-label" x-text="recovery ? 'Recovery code' : '6 digit code'">6 digit code</label>
            <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code" maxlength="40"
                   inputmode="numeric" :inputmode="recovery ? 'text' : 'numeric'" x-ref="code"
                   @error('code') aria-invalid="true" @enderror aria-describedby="code-error" class="field-input text-lg tracking-widest">
            <p id="code-error" class="field-error">@error('code'){{ $message }}@enderror</p>
        </div>
        <button type="submit" class="btn-primary w-full">Continue</button>
    </form>

    <button type="button" @click="recovery = ! recovery; $refs.code.value = ''; $refs.code.focus()"
            class="mt-6 inline-flex min-h-11 cursor-pointer items-center font-semibold text-[var(--accent-text)] underline-offset-4 hover:underline"
            x-text="recovery ? 'Use the app instead' : 'I do not have my phone'">I do not have my phone</button>
</div>
@endsection
