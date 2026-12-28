@extends('layouts.app')

@section('title', 'About Us - Global Nikkah | Ethical Islamic Matrimonial Platform')
@section('meta_description', 'Learn how Global Nikkah supports ethical Muslim matchmaking through family involvement, photo privacy, and a marriage-first experience.')
@section('canonical_url', route('about'))
@section('robots', 'index, follow')

@section('content')
<header class="mx-auto max-w-6xl px-4 pb-14 pt-14 sm:px-6 sm:pb-20 sm:pt-20 lg:px-8">
    <h1 class="max-w-4xl text-4xl sm:text-6xl">Built for nikah, with your family beside you</h1>
    <p class="mt-6 max-w-2xl text-lg leading-relaxed text-[var(--text-secondary)]">Global Nikkah is for practising Muslims who want to marry. It is not a dating app, and it was never meant to keep you scrolling.</p>
</header>

<section class="night-surface">
    <figure class="mx-auto max-w-4xl px-4 py-16 text-center sm:px-6 sm:py-20">
        <p class="font-arabic text-4xl leading-[1.8] text-[#e8d3a4] sm:text-5xl sm:leading-[1.8]" lang="ar" dir="rtl">وَجَعَلَ بَيْنَكُم مَّوَدَّةً وَرَحْمَةً</p>
        <blockquote class="mt-5 font-serif text-2xl leading-snug text-white sm:text-3xl">And He placed between you affection and mercy.</blockquote>
        <figcaption class="mt-4 text-white/75">Surah Ar-Rum, 30:21</figcaption>
    </figure>
</section>

<div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24 lg:px-8">
    <section class="grid gap-x-16 gap-y-5 lg:grid-cols-[1fr_2fr]">
        <h2 class="text-3xl sm:text-4xl">Our Sacred Mission</h2>
        <div class="space-y-5 text-lg leading-relaxed text-[var(--text-secondary)]">
            <p>Looking for a spouse online often means strangers seeing your photos, private chats your family knows nothing about, and a monthly bill that rewards the company when you stay single.</p>
            <p>We wanted something our own families could trust: modest by default, open to a wali from the start, and finished when you marry.</p>
        </div>
    </section>

    <section class="mt-24">
        <h2 class="text-3xl sm:text-4xl">What we do differently</h2>
        <div class="mt-8 overflow-x-auto rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
            <table class="w-full min-w-[36rem] text-left">
                <thead class="border-b border-[var(--border-default)] font-serif text-lg text-[var(--text-primary)]">
                    <tr><td class="p-5"></td><th scope="col" class="p-5 font-semibold">A typical dating app</th><th scope="col" class="bg-[var(--accent-subtle)] p-5 font-semibold text-[var(--accent-text)]">Global Nikkah</th></tr>
                </thead>
                <tbody class="divide-y divide-[var(--border-subtle)] text-[var(--text-secondary)]">
                    @foreach([
                        ['Your photos', 'Shown to everyone', 'Blurred until you both agree'],
                        ['Your family', 'Not part of it', 'Your wali can watch, approve or take part'],
                        ['First contact', 'Anyone can message a match', 'Chat opens after an interest is accepted'],
                        ['Paying', 'Renews every month', 'One payment that lasts until nikah'],
                    ] as [$topic, $typical, $ours])
                        <tr><th scope="row" class="p-5 font-semibold text-[var(--text-primary)]">{{ $topic }}</th><td class="p-5">{{ $typical }}</td><td class="bg-[var(--accent-subtle)] p-5 text-[var(--text-primary)]">{{ $ours }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-24">
        <h2 class="text-3xl sm:text-4xl">What you can expect from us</h2>
        <dl class="mt-8 grid gap-x-16 sm:grid-cols-2">
            @foreach([
                ['Wali Chaperoning', 'You and your guardian choose the role: observe quietly, approve each conversation, or speak on your behalf.'],
                ['Modesty first', 'People read about your deen, character and family before they ever see a clear photo.'],
                ['Matching on deen', 'Prayer, madhhab, lifestyle and family hopes count towards every match, and you can see why you matched.'],
                ['Honest badges', 'Members can send an ID document for review. Only those a moderator approves carry the ID verified badge.'],
            ] as [$promise, $detail])
                <div class="border-t border-[var(--border-default)] py-6">
                    <dt class="font-serif text-2xl text-[var(--text-primary)]">{{ $promise }}</dt>
                    <dd class="mt-2 text-[var(--text-secondary)]">{{ $detail }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-6 text-[var(--text-secondary)]">Read how to protect yourself and your family in <a href="{{ route('safety') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">Staying safe</a>.</p>
    </section>
</div>
@endsection
