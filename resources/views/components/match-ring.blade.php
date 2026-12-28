@props(['score', 'size' => 'h-12 w-12', 'label' => 'match'])

<span {{ $attributes->merge(['class' => "relative inline-flex shrink-0 items-center justify-center rounded-full bg-[var(--bg-surface)] $size"]) }}
      role="img" aria-label="{{ $score }}% {{ $label }}">
    <svg viewBox="0 0 36 36" class="absolute inset-0 h-full w-full -rotate-90" aria-hidden="true">
        <circle cx="18" cy="18" r="16" fill="none" stroke="var(--border-default)" stroke-width="2.5"/>
        <circle cx="18" cy="18" r="16" fill="none" stroke="var(--secondary-primary)" stroke-width="2.5" stroke-linecap="round"
                pathLength="100" stroke-dasharray="{{ max(0, min(100, (int) $score)) }} 100"/>
    </svg>
    <span class="relative text-[0.8125rem] font-bold text-[var(--text-primary)]" aria-hidden="true">{{ $score }}%</span>
</span>
