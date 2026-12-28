{{-- Page without navigation or member data, for steps that come before an account is fully signed in. --}}
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Global Nikkah</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <meta name="robots" content="noindex, nofollow">
    <script>
        document.documentElement.classList.toggle('dark', (localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: var(--font-sans); }
        h1, h2 { font-family: var(--font-serif); }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full bg-[var(--bg-canvas)] text-[var(--text-primary)] antialiased">
    <header class="mx-auto flex max-w-xl items-center justify-between px-4 py-5 sm:px-0">
        <span class="inline-flex items-center gap-3 font-serif text-xl font-semibold">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-9 w-9 rounded-[var(--radius-sm)] object-cover">
            Global Nikkah
        </span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center text-sm font-semibold text-[var(--text-secondary)] underline-offset-4 hover:underline">Sign out</button>
        </form>
    </header>
    <main class="mx-auto max-w-xl px-4 pb-16 pt-6 sm:px-0">
        @foreach(['error' => 'danger', 'warning' => 'warning', 'success' => 'success'] as $key => $tone)
            @if(session($key))
                <p role="status" class="mb-6 rounded-[var(--radius-sm)] border border-[var(--color-{{ $tone }}-border)] bg-[var(--color-{{ $tone }}-bg)] p-3.5 text-sm text-[var(--color-{{ $tone }})]">{{ session($key) }}</p>
            @endif
        @endforeach
        @yield('content')
    </main>
</body>
</html>
