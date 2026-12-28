@props(['name', 'toggle' => 'showPassword', 'autocomplete' => 'current-password'])

<div class="relative" x-data="{ {{ $toggle }}: false }">
    <input :type="{{ $toggle }} ? 'text' : 'password'" type="password" id="{{ $name }}" name="{{ $name }}" required
           autocomplete="{{ $autocomplete }}" {{ $attributes->merge(['class' => 'field-input pr-12']) }}>
    <button type="button" @click="{{ $toggle }} = ! {{ $toggle }}" :aria-pressed="{{ $toggle }}"
            aria-label="Toggle password visibility"
            class="absolute right-1 top-1 flex h-10 w-10 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
            <path x-show="{{ $toggle }}" x-cloak d="M4 4l16 16"/>
        </svg>
    </button>
</div>
