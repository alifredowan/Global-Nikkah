{{-- Search filters, shared by the desktop sidebar and the mobile drawer. $prefix keeps field ids unique. --}}
<form action="{{ route('discovery.index') }}" method="GET" class="space-y-5">
    <input type="hidden" name="sort" value="{{ $sort }}">

    <div>
        <span class="field-label" id="{{ $prefix }}-age">Age</span>
        <div class="grid grid-cols-2 gap-2" role="group" aria-labelledby="{{ $prefix }}-age">
            <input type="number" name="age_min" value="{{ request('age_min') }}" placeholder="From" aria-label="Youngest age" min="18" max="100" class="field-input">
            <input type="number" name="age_max" value="{{ request('age_max') }}" placeholder="To" aria-label="Oldest age" min="18" max="100" class="field-input">
        </div>
    </div>

    @foreach(['country' => ['Country', 'United Kingdom'], 'city' => ['City', 'London']] as $field => [$label, $example])
        <div>
            <label for="{{ $prefix }}-{{ $field }}" class="field-label">{{ $label }}</label>
            <input type="text" id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" value="{{ request($field) }}" placeholder="{{ $example }}" maxlength="255" class="field-input">
        </div>
    @endforeach

    @foreach([
        'marital_status' => ['Marital status', ['never_married' => 'Never married', 'divorced' => 'Divorced', 'widowed' => 'Widowed', 'annulled' => 'Annulled']],
        'sect' => ['Sect / madhhab', ['Sunni - Hanafi' => 'Sunni, Hanafi', "Sunni - Shafi'i" => "Sunni, Shafi'i", 'Sunni - Maliki' => 'Sunni, Maliki', 'Sunni - Hanbali' => 'Sunni, Hanbali', 'Shia - Jafari' => "Shia, Ja'fari", 'Muslim (Unspecified)' => 'Muslim, unspecified']],
        'prayer_frequency' => ['Prayer', ['5x_daily' => 'Five times a day', 'occasional' => 'Most prayers, striving', 'rarely' => 'Jummah and Eid']],
    ] as $field => [$label, $options])
        @continue(! $canUseAdvancedFilters && in_array($field, \App\Models\SavedSearch::ADVANCED_FILTERS, true))
        <div>
            <label for="{{ $prefix }}-{{ $field }}" class="field-label">{{ $label }}</label>
            <select id="{{ $prefix }}-{{ $field }}" name="{{ $field }}" class="field-input">
                <option value="">Any</option>
                @foreach($options as $value => $text)
                    <option value="{{ $value }}" @selected(request($field) === $value)>{{ $text }}</option>
                @endforeach
            </select>
        </div>
    @endforeach

    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--text-secondary)]">
        <input type="checkbox" name="wali_required" value="1" @checked(request('wali_required')) class="h-4 w-4 accent-[var(--accent-primary)]">
        <span>Only profiles with wali involvement</span>
    </label>

    @unless($canUseAdvancedFilters)
        <p class="rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] p-3 text-sm text-[var(--text-secondary)]">
            Searching by sect and prayer comes with a paid pass.
            <a href="{{ route('subscription.pricing') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-4">See passes</a>
        </p>
    @endunless

    <div class="flex gap-2 pt-1">
        <button type="submit" class="btn-primary flex-1">Show results</button>
        @if($activeFilters->isNotEmpty())
            <a href="{{ route('discovery.index') }}" class="btn-secondary">Reset</a>
        @endif
    </div>
</form>
