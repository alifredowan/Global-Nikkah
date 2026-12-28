@props(['name', 'label', 'optional' => false, 'hint' => null])

{{-- Label, control and message for a field whose Alpine parent exposes an "errors" object. --}}
<div {{ $attributes }}>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $name }}" class="field-label">{{ $label }}</label>
        @if($optional)
            <span class="text-[13px] text-[var(--text-muted)]">Optional</span>
        @endif
        {{ $action ?? '' }}
    </div>
    {{ $slot }}
    <p id="{{ $name }}-error" class="field-error" x-show="errors['{{ $name }}']" x-text="errors['{{ $name }}']" x-cloak></p>
    @if($hint)
        <p class="field-hint" x-show="! errors['{{ $name }}']">{{ $hint }}</p>
    @endif
</div>
