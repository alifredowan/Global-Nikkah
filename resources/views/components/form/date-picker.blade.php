@props(['label', 'minAge' => 18, 'maxAge' => 100, 'startAge' => 25])

{{-- Calendar for a dd/mm/yyyy text field. Bind the field with x-model on this component and pass the input as the slot. --}}
<div class="relative" x-data="datePicker({ minAge: {{ $minAge }}, maxAge: {{ $maxAge }}, startAge: {{ $startAge }} })" x-modelable="value" {{ $attributes }}
     @click.outside="hide()"
     @focusout="$event.relatedTarget && ! $root.contains($event.relatedTarget) && hide()"
     @keydown.escape="hide(true)">
    <div @click="show()" @keydown.down.prevent="show(); focusDay()">{{ $slot }}</div>
    <button type="button" @click="open ? hide() : (show(), focusDay())" :aria-expanded="open" aria-haspopup="dialog" aria-label="Open calendar"
            class="absolute right-1 top-1 flex h-10 w-10 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] hover:text-[var(--text-primary)]">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
    </button>

    <div x-show="open" x-cloak role="dialog" aria-label="{{ $label }}"
         class="absolute right-0 top-[calc(100%+6px)] z-30 w-full scroll-mb-4 min-w-[19rem] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3 shadow-lg">
        <div class="flex items-center gap-1.5">
            <button type="button" @click="moveMonth(-1)" :disabled="! canGoBack" aria-label="Previous month"
                    class="flex h-10 w-8 shrink-0 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)] disabled:cursor-not-allowed disabled:opacity-30">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
            </button>
            <select x-model.number="month" aria-label="Month" class="field-input min-w-0 flex-[1.4]" style="height: 40px; padding: 0 6px">
                <template x-for="(name, index) in months" :key="index">
                    <option :value="index" x-text="name" :selected="index === month" :disabled="! isMonthAllowed(index)"></option>
                </template>
            </select>
            <select x-model.number="year" aria-label="Year" class="field-input min-w-0 flex-1" style="height: 40px; padding: 0 6px">
                <template x-for="option in years" :key="option">
                    <option :value="option" x-text="option" :selected="option === year"></option>
                </template>
            </select>
            <button type="button" @click="moveMonth(1)" :disabled="! canGoForward" aria-label="Next month"
                    class="flex h-10 w-8 shrink-0 cursor-pointer items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)] disabled:cursor-not-allowed disabled:opacity-30">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </button>
        </div>

        <div class="mt-3 grid grid-cols-7 text-center text-xs font-semibold text-[var(--text-muted)]" aria-hidden="true">
            @foreach(['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $weekday)
                <span class="py-1">{{ $weekday }}</span>
            @endforeach
        </div>
        <div class="grid grid-cols-7">
            <template x-for="(day, index) in days" :key="`${year}-${month}-${index}`">
                <button type="button" :data-day="day" x-text="day" :disabled="! isAllowed(day)" :aria-label="dayLabel(day)" :aria-pressed="isSelected(day)"
                        :tabindex="day === tabDay ? 0 : -1"
                        @click="choose(day)"
                        @keydown.left.prevent.stop="moveDay(day, -1)" @keydown.right.prevent.stop="moveDay(day, 1)"
                        @keydown.up.prevent.stop="moveDay(day, -7)" @keydown.down.prevent.stop="moveDay(day, 7)"
                        class="h-10 rounded-[var(--radius-sm)] text-sm disabled:cursor-not-allowed"
                        :class="[day === null ? 'invisible' : '', isSelected(day) ? 'bg-[var(--brand-primary)] font-semibold text-white' : (isAllowed(day) ? 'cursor-pointer text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]' : 'text-[var(--text-muted)] opacity-40')]"></button>
            </template>
        </div>
    </div>
</div>
