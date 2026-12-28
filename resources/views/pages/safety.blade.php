@extends('layouts.app')

@section('title', 'Staying Safe - Global Nikkah')
@section('meta_description', 'How to spot scams, protect your privacy, meet safely with family present, and block or report someone on Global Nikkah.')
@section('canonical_url', route('safety'))
@section('robots', 'index, follow')

@php
    $warnings = [
        ['Asks for money, gifts or gift cards', 'Never send any, whatever the reason: a visa, a hospital bill, a flight to meet you. Report them the first time they ask.'],
        ['Wants to leave the site straight away', 'Stay here. Outside this site your wali cannot see the conversation and we cannot review it.'],
        ['Asks you to hide it from your family', 'Someone serious about nikah welcomes your family. Tell your wali or someone you trust.'],
        ['Always has a reason not to be seen', 'Before any plans are made, ask for a video call with your wali present. If they keep avoiding it, stop.'],
        ['Rushes you towards marriage or an engagement', 'Take your time. Your family should be able to check their work, home, family and marital history first.'],
        ['Asks for private photos or threatens to share them', 'Do not reply, do not pay, and keep the messages. Block them, report them, and contact the police.'],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
    <header class="max-w-3xl">
        <h1 class="text-4xl sm:text-6xl">Stay safe while you search</h1>
        <p class="mt-5 text-lg leading-relaxed text-[var(--text-secondary)]">Most people here are sincere. This page helps you and your family recognise the few who are not, and shows you what to do about it.</p>
    </header>

    <section class="mt-12 rounded-[var(--radius-lg)] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] p-6 sm:p-8" aria-labelledby="act-now">
        <h2 id="act-now" class="text-2xl sm:text-3xl">Is something wrong right now?</h2>
        <p class="mt-2 font-semibold text-[var(--color-danger)]">If you are in danger, call your local emergency number first. We are not an emergency service.</p>
        <dl class="mt-6 grid gap-x-10 gap-y-6 text-[var(--text-secondary)] md:grid-cols-3">
            <div>
                <dt class="font-serif text-xl text-[var(--text-primary)]">Block them</dt>
                <dd class="mt-1">Open their profile and choose Block. They can no longer contact you, and any photo access between you ends.</dd>
            </div>
            <div>
                <dt class="font-serif text-xl text-[var(--text-primary)]">Report them</dt>
                <dd class="mt-1">Use Report on their profile or in the chat. A moderator reviews it and can suspend the account.</dd>
            </div>
            <div>
                <dt class="font-serif text-xl text-[var(--text-primary)]">Write to us</dt>
                <dd class="mt-1">Not a member, or need to explain more? Email <a href="mailto:safety@globalnikah.com" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">safety@globalnikah.com</a>.</dd>
            </div>
        </dl>
    </section>

    <section class="mt-20" aria-labelledby="warnings">
        <h2 id="warnings" class="text-3xl sm:text-4xl">Warning signs</h2>
        <p class="mt-3 max-w-2xl text-[var(--text-secondary)]">One of these is reason enough to pause and talk to your family.</p>
        <dl class="mt-8 border-b border-[var(--border-default)]">
            @foreach($warnings as [$sign, $advice])
                <div class="grid gap-x-12 gap-y-1 border-t border-[var(--border-default)] py-5 md:grid-cols-[2fr_3fr]">
                    <dt class="font-serif text-xl text-[var(--text-primary)]">{{ $sign }}</dt>
                    <dd class="text-[var(--text-secondary)]">{{ $advice }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="mt-20 grid gap-12 lg:grid-cols-2 lg:gap-16">
        <div>
            <h2 class="text-3xl sm:text-4xl">Meeting for the first time</h2>
            <ol class="mt-6 list-decimal space-y-4 pl-6 text-[var(--text-secondary)] marker:font-serif marker:text-lg marker:text-[var(--secondary-text)]">
                <li class="pl-2">Have your wali or a family member there with you.</li>
                <li class="pl-2">Choose a public place, or a family home where relatives from both sides are present.</li>
                <li class="pl-2">Tell someone who is not coming where you will be and when you expect to be back.</li>
                <li class="pl-2">Arrange your own way there and back.</li>
                <li class="pl-2">Leave if you feel uneasy. You do not owe anyone an explanation.</li>
            </ol>
        </div>
        <div>
            <h2 class="text-3xl sm:text-4xl">For parents and guardians</h2>
            <ul class="mt-6 list-disc space-y-4 pl-6 text-[var(--text-secondary)] marker:text-[var(--secondary-text)]">
                <li class="pl-2">Create a free wali account and link it, so you can see introductions as they happen.</li>
                <li class="pl-2">Choose “Approval required” if no conversation should open until you agree.</li>
                <li class="pl-2">Speak to the other family yourself, and ask for references from people who know them.</li>
                <li class="pl-2">Confirm identity, marital status and employment before anything is agreed.</li>
            </ul>
            <a href="{{ auth()->user()?->isSeeker() ? route('wali.link') : (auth()->check() ? route('contact') : route('register', ['role' => 'wali'])) }}" class="btn-secondary mt-7">{{ auth()->user()?->isSeeker() ? 'Connect your wali' : (auth()->check() ? 'Contact support' : 'Create a wali account') }}</a>
        </div>
    </section>

    <section class="mt-20" aria-labelledby="what-we-do">
        <h2 id="what-we-do" class="text-3xl sm:text-4xl">What we do, and what we cannot</h2>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-7">
                <h3 class="text-2xl">What we do</h3>
                <ul class="mt-4 list-disc space-y-3 pl-5 text-[var(--text-secondary)] marker:text-[var(--accent-text)]">
                    <li>Blur photos until you both agree, or you choose to share.</li>
                    <li>Keep chat closed until an interest is accepted.</li>
                    <li>Hide phone numbers, emails and social handles that we detect in messages.</li>
                    <li>Give the “ID verified” badge only after a moderator has approved an identity document.</li>
                    <li>Delete your identity document {{ \App\Services\VerificationDocumentService::RETENTION_DAYS }} days after it is reviewed.</li>
                </ul>
            </div>
            <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-7">
                <h3 class="text-2xl">What we cannot</h3>
                <ul class="mt-4 list-disc space-y-3 pl-5 text-[var(--text-secondary)] marker:text-[var(--color-danger)]">
                    <li>ID checks are optional, so not every member has the badge.</li>
                    <li>The badge confirms identity. It says nothing about character, income or marital history.</li>
                    <li>We do not run criminal record checks.</li>
                    <li>No filter catches everything, so your own judgement still matters.</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="mt-20 max-w-3xl">
        <h2 class="text-3xl sm:text-4xl">Your agreement matters</h2>
        <p class="mt-4 text-lg leading-relaxed text-[var(--text-secondary)]">A marriage needs the free consent of both people. If you are being pressured or forced, tell someone you trust outside the situation, and contact the police or a forced marriage helpline in your country. You can write to us in confidence as well.</p>
    </section>
</div>
@endsection
