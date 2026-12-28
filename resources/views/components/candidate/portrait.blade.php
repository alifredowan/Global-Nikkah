@props(['profile', 'name', 'blurred' => true, 'initialSize' => 'text-6xl'])

@if($profile?->primaryPhoto)
    <img src="{{ $profile->primaryPhoto->displayUrl() }}" alt="{{ $blurred ? 'Blurred photo of '.$name : $name }}"
         {{ $attributes->merge(['class' => 'h-full w-full object-cover'.($blurred ? ' photo-blur' : '')]) }} loading="lazy" decoding="async">
@else
    <div {{ $attributes->merge(['class' => "portrait-blank $initialSize"]) }} aria-hidden="true">{{ mb_substr($name, 0, 1) }}</div>
@endif
