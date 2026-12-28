@props(['userId', 'active' => false])

<form action="{{ route('bookmarks.toggle', $userId) }}" method="POST" class="shrink-0">
    @csrf
    <button type="submit" aria-label="{{ $active ? 'Remove from shortlist' : 'Add to shortlist' }}" title="{{ $active ? 'Remove from shortlist' : 'Add to shortlist' }}"
            {{ $attributes->merge(['class' => 'flex h-12 w-12 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] border transition-colors '.($active ? 'border-[var(--secondary-border)] bg-[var(--secondary-subtle)] text-[var(--secondary-text)]' : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-muted)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)]')]) }}>
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="{{ $active ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
    </button>
</form>
