@extends('layouts.app')

@section('title', 'Contact & Safety - Global Nikkah')
@section('meta_description', 'Contact Global Nikkah for account support, privacy requests, safety concerns, verification questions, and matrimonial platform assistance.')
@section('canonical_url', route('contact'))
@section('robots', 'index, follow')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <header class="max-w-3xl">
        <h1 class="text-4xl sm:text-6xl">How can we help?</h1>
        <p class="mt-5 text-lg leading-relaxed text-[var(--text-secondary)]">Write to the right team below. We aim to acknowledge support and safety requests within one business day.</p>
    </header>

    <div class="mt-12 border-b border-[var(--border-default)]">
        @foreach([
            ['Account and general support', 'Registration, profiles, payments or using the site.', 'support@globalnikah.com'],
            ['Privacy requests', 'See, correct or delete your data, or ask about photo privacy.', 'privacy@globalnikah.com'],
            ['Safety concerns', 'Harassment, a fake profile, a request for money or anything that worries you.', 'safety@globalnikah.com'],
        ] as [$topic, $detail, $email])
            <div class="grid items-center gap-x-10 gap-y-2 border-t border-[var(--border-default)] py-6 md:grid-cols-[1fr_auto]">
                <div>
                    <h2 class="text-2xl">{{ $topic }}</h2>
                    <p class="mt-1 text-[var(--text-secondary)]">{{ $detail }}</p>
                </div>
                <a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center break-all text-lg font-semibold text-[var(--accent-text)] underline underline-offset-4">{{ $email }}</a>
            </div>
        @endforeach
    </div>

    <div class="mt-16 grid gap-12 lg:grid-cols-2 lg:gap-16">
        <section>
            <h2 class="text-3xl">What to include</h2>
            <ul class="mt-5 list-disc space-y-3 pl-5 text-[var(--text-secondary)] marker:text-[var(--secondary-text)]">
                <li>The email address on your account</li>
                <li>What happened, in a few sentences</li>
                <li>A link to the profile or conversation, if there is one</li>
            </ul>
            <p class="mt-5 font-semibold text-[var(--text-primary)]">Never email us passwords, card details or identity documents.</p>
        </section>
        <section>
            <h2 class="text-3xl">Is someone bothering you?</h2>
            <p class="mt-5 text-[var(--text-secondary)]">You don't have to wait for our reply. Block them from their profile now, then use Report so a moderator can look into it. In an emergency, call your local emergency number first.</p>
            <a href="{{ route('safety') }}" class="btn-secondary mt-6">Read the safety guide</a>
        </section>
    </div>
</div>
@endsection
