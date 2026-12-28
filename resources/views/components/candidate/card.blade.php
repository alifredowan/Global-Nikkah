@props(['profile', 'bookmarked' => false, 'showShortlist' => true])

@php
    $candidate = $profile->user;
    $highlights = array_slice($profile->compatibility_highlights ?? [], 0, 2);
@endphp

<article class="candidate-card h-full">
    <a href="{{ route('discovery.show', $profile->user_id) }}" class="relative block overflow-hidden {{ $profile->primaryPhoto ? 'aspect-[4/5]' : 'aspect-[16/9] sm:aspect-[4/5]' }}" tabindex="-1" aria-hidden="true">
        <x-candidate.portrait :profile="$profile" :name="$candidate->name" class="portrait-zoom" />
        @if($profile->primaryPhoto)
            <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-black/65 px-3 py-1 text-xs font-medium text-white">
                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Private until you both agree
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-xl">
                    <a href="{{ route('discovery.show', $profile->user_id) }}" class="flex min-w-0"><span class="truncate">{{ $candidate->name }}</span>@if($candidate->age)<span class="shrink-0">, {{ $candidate->age }}</span>@endif</a>
                </h3>
                <p class="mt-1 truncate text-sm text-[var(--text-secondary)]">{{ $profile->locationLabel() }}</p>
                <p class="truncate text-sm text-[var(--text-muted)]">{{ $profile->profession ?: 'Profession not specified' }}</p>
            </div>
            @if($profile->compatibility_score)
                <x-match-ring :score="$profile->compatibility_score" />
            @endif
        </div>

        <p class="mt-3 flex flex-wrap gap-x-2 text-sm text-[var(--text-secondary)]">
            <span>{{ ucfirst(str_replace('_', ' ', $candidate->marital_status ?? 'status not specified')) }}</span>
            <span aria-hidden="true">&middot;</span>
            <span>{{ $profile->wali_required ? 'Wali involved' : 'Self-guided' }}</span>
            @if($profile->is_boosted)
                <span class="badge-gold">VIP member</span>
            @endif
            @if($candidate->is_verified)
                <span class="badge-verified">ID verified</span>
            @endif
        </p>

        @if($highlights)
            <ul class="mt-3 space-y-1 border-t border-[var(--border-subtle)] pt-3 text-sm text-[var(--accent-text)]" aria-label="What you have in common">
                @foreach($highlights as $highlight)
                    <li class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        {{ $highlight['label'] }}
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-auto flex gap-2 pt-5">
            <a href="{{ route('discovery.show', $profile->user_id) }}" class="btn-primary flex-1">View profile<span class="sr-only"> of {{ $candidate->name }}</span></a>
            @if($showShortlist)
                <x-candidate.shortlist-button :user-id="$profile->user_id" :active="$bookmarked" />
            @endif
        </div>
    </div>
</article>
