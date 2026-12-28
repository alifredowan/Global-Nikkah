@php
    $guestLinks = [
        'how-it-works' => 'How It Works',
        'subscription.pricing' => 'Pricing',
        'safety' => 'Safety',
        'about' => 'About',
        'contact' => 'Help',
    ];
@endphp

<header x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false"
        class="sticky top-0 z-40 border-b border-[var(--border-subtle)] bg-[var(--bg-surface)]">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('landing') }}" class="flex shrink-0 items-center gap-2.5">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-9 w-9 rounded-[var(--radius-sm)] object-cover">
            <span class="whitespace-nowrap font-serif text-xl font-semibold tracking-tight text-[var(--accent-text)] dark:text-[var(--text-primary)]">
                Global <span class="text-[var(--secondary-text)]">Nikkah</span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Main">
            @foreach($guestLinks as $routeName => $label)
                <a href="{{ route($routeName) }}" @if(request()->routeIs($routeName)) aria-current="page" @endif
                   class="rounded-[var(--radius-sm)] px-3 py-2 text-[0.95rem] hover:text-[var(--accent-text)] {{ request()->routeIs($routeName) ? 'font-semibold text-[var(--accent-text)]' : 'text-[var(--text-secondary)]' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 sm:gap-2">
            <button type="button" aria-label="Toggle dark / light mode"
                    onclick="window.setNikahMood(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                    class="hidden h-11 w-11 cursor-pointer items-center justify-center rounded-full text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)] sm:flex">
                <svg class="hidden h-5 w-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                <svg class="block h-5 w-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            </button>
            <a href="{{ route('login') }}" class="whitespace-nowrap px-3 py-2.5 text-[0.95rem] font-semibold text-[var(--text-primary)] hover:text-[var(--accent-text)]">Sign In</a>
            <span class="hidden sm:block">
                <a href="{{ route('register') }}" class="btn-primary whitespace-nowrap">Create Profile</a>
            </span>
            <button type="button" @click="menuOpen = ! menuOpen" :aria-expanded="menuOpen" aria-controls="guest-menu" aria-label="Menu"
                    class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-primary)] md:hidden">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path x-show="! menuOpen" d="M4 7h16M4 12h16M4 17h16"/><path x-show="menuOpen" x-cloak d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>
    </div>

    <nav id="guest-menu" x-show="menuOpen" x-cloak class="border-t border-[var(--border-subtle)] px-4 pb-5 pt-2 md:hidden" aria-label="Mobile menu">
        @foreach($guestLinks as $routeName => $label)
            <a href="{{ route($routeName) }}" class="block border-b border-[var(--border-subtle)] py-3.5 text-base text-[var(--text-primary)]">{{ $label }}</a>
        @endforeach
        <a href="{{ route('register') }}" class="btn-primary mt-5 w-full">Create a free profile</a>
        <button type="button" onclick="window.setNikahMood(document.documentElement.classList.contains('dark') ? 'light' : 'dark')" class="btn-secondary mt-3 w-full">Switch light / dark</button>
    </nav>
</header>
