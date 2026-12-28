@php
    $member = auth()->user();

    $footerColumns = $member?->isWali()
        ? [
            'Guardian' => [
                'Requests to review' => route('wali.dashboard'),
                'Connect a ward' => route('wali.link'),
                'Notifications' => route('notifications.index'),
                'Settings' => route('settings.index'),
            ],
        ]
        : [
            'Explore' => [
                'Search profiles' => route('discovery.index'),
                'By country and city' => route('places.index'),
                'How it works' => route('how-it-works'),
                'Pricing' => route('subscription.pricing'),
            ],
        ];

    $footerColumns['Help'] = array_filter([
        'Staying safe' => route('safety'),
        'Contact support' => route('contact'),
        'For guardians' => $member ? null : route('register', ['role' => 'wali']),
        'About us' => route('about'),
    ]);

    $showInvitation = ! $member && ! request()->routeIs('login', 'register', 'password.*', 'verification.*', 'wali.*');
    $footerLink = 'inline-flex min-h-11 items-center text-[0.95rem] text-[#d8e6df] underline-offset-4 transition-colors hover:text-[#e2b96b] hover:underline sm:min-h-9';
@endphp

<footer class="site-footer {{ $member ? 'pb-16 lg:pb-0' : '' }}">
    <div class="footer-arcade" aria-hidden="true"></div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @if($showInvitation)
            <div class="flex flex-col items-start justify-between gap-7 border-b border-[#e2b96b]/25 pb-12 pt-10 sm:pb-14 sm:pt-12 lg:flex-row lg:items-center">
                <div>
                    <h2 class="text-4xl text-white sm:text-5xl">Begin with bismillah.</h2>
                    <p class="mt-3 max-w-xl text-lg text-[#d8e6df]">Your profile is free, and your photos are private from the start.</p>
                </div>
                <a href="{{ route('register') }}" class="btn-gold shrink-0">Create a free profile</a>
            </div>
        @endif

        <div class="grid gap-x-8 gap-y-6 py-8 md:grid-cols-2 lg:gap-x-16">
            <div class="max-w-sm">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3" aria-label="Global Nikkah home">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-11 w-11 rounded-[var(--radius-sm)] object-cover">
                    <span class="font-serif text-2xl font-semibold text-white">Global Nikkah</span>
                </a>
                <p class="mt-3 leading-relaxed text-[#d8e6df]">Marriage introductions for practising Muslims, with family involved and photos kept private.</p>
                <a href="mailto:support@globalnikah.com" class="mt-1 inline-flex min-h-11 items-center gap-2.5 font-medium text-[#e2b96b] underline-offset-4 hover:underline">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
                    support@globalnikah.com
                </a>
            </div>

            <nav class="grid grid-cols-2 gap-x-6" aria-label="Footer">
                @foreach($footerColumns as $heading => $links)
                    <div>
                        <h2 class="font-serif text-lg font-semibold text-white">{{ $heading }}</h2>
                        <ul class="mt-1">
                            @foreach($links as $label => $url)
                                <li><a href="{{ $url }}" class="{{ $footerLink }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>

        <div class="flex flex-col-reverse gap-x-8 gap-y-2 border-t border-[#e2b96b]/25 py-3 text-sm text-[#a9bdb3] sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Global Nikkah. All rights reserved.</p>
            <div class="flex flex-wrap gap-x-6">
                @foreach(['Privacy' => route('privacy'), 'Terms' => route('terms'), 'Cookie Policy' => route('cookie-policy')] as $label => $url)
                    <a href="{{ $url }}" class="inline-flex min-h-11 items-center underline-offset-4 transition-colors hover:text-white hover:underline">{{ $label }}</a>
                @endforeach
                @guest
                    <button type="button" id="footer-cookie-settings" data-open-cookie-settings class="inline-flex min-h-11 cursor-pointer items-center underline-offset-4 transition-colors hover:text-white hover:underline">Cookie settings</button>
                @endguest
            </div>
        </div>
    </div>
</footer>
