@php
    $flashStyles = [
        'success' => 'bg-[var(--color-success-bg)] border-[var(--color-success-border)] text-[var(--color-success)]',
        'error' => 'bg-[var(--color-danger-bg)] border-[var(--color-danger-border)] text-[var(--color-danger)]',
        'warning' => 'bg-[var(--color-warning-bg)] border-[var(--color-warning-border)] text-[var(--color-warning)]',
        'info' => 'bg-[var(--color-info-bg)] border-[var(--color-info-border)] text-[var(--color-info)]',
    ];
@endphp

@foreach($flashStyles as $type => $style)
    @if(session($type))
        <div x-data="{ show: true }" x-show="show" role="{{ $type === 'error' ? 'alert' : 'status' }}"
             class="mb-4 flex items-start justify-between gap-3 rounded-[var(--radius-sm)] border px-4 py-3 text-sm font-medium {{ $style }}">
            <span>{{ session($type) }}</span>
            <button type="button" @click="show = false" aria-label="Dismiss message" class="-my-1 -mr-2 flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center text-lg leading-none">&times;</button>
        </div>
    @endif
@endforeach
