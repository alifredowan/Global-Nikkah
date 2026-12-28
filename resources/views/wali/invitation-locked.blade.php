@extends('layouts.app')

@section('title', 'Guardian (Wali) Invitation - Global Nikkah')

@section('content')
<div class="mx-auto max-w-xl px-4 py-16 sm:px-6 sm:py-24">
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-6 text-center sm:p-10">
        @guest
            <h1 class="text-3xl sm:text-4xl">You have a guardian invitation</h1>
            <p class="mt-4 text-[var(--text-secondary)]">A family member asked you to be their wali on Global Nikkah. Sign in with the email address that received the invitation to see who it is and answer.</p>
            <a href="{{ route('login') }}" class="btn-primary mt-8">Sign in to answer</a>
        @else
            <h1 class="text-3xl sm:text-4xl">This invitation is for another account</h1>
            <p class="mt-4 text-[var(--text-secondary)]">You are signed in as {{ Auth::user()->email }}. Sign out, then sign in with the email address that received the invitation.</p>
            <form action="{{ route('logout') }}" method="POST" class="mt-8">
                @csrf
                <button type="submit" class="btn-primary">Sign out</button>
            </form>
        @endguest
    </div>
</div>
@endsection
