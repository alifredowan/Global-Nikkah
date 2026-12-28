@extends('layouts.app')

@section('title', 'Photo Checks - Admin')
@section('page_title', 'Photo Checks')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <header>
        <h1 class="text-3xl sm:text-4xl">Photo checks</h1>
        <p class="mt-2 text-[var(--text-secondary)]">New photos stay hidden from other members until you approve them.</p>
    </header>

    <nav class="flex flex-wrap gap-2" aria-label="Photo lists">
        @foreach(['waiting' => 'Waiting', 'unchecked' => 'Older, never checked', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
            <a href="{{ route('admin.photos', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif
               class="{{ $tab === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}@isset($counts[$key]) ({{ $counts[$key] }})@endisset</a>
        @endforeach
    </nav>

    @if($tab === 'unchecked' && $photos->isNotEmpty())
        <p class="text-[var(--text-secondary)]">These were added before photo checks began, so members can already see them. Reject any that break the rules.</p>
    @endif

    @if($photos->isEmpty())
        <p class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-10 text-center text-[var(--text-secondary)]">
            {{ $tab === 'waiting' ? 'No photos are waiting.' : 'No photos here.' }}
        </p>
    @else
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($photos as $photo)
                @php($member = $photo->profile->user)
                <li class="flex flex-col overflow-hidden rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                    <a href="{{ $photo->displayUrl() }}" target="_blank" rel="noopener" class="relative block aspect-square bg-[var(--neutral-900)]">
                        <img src="{{ $photo->displayUrl() }}" alt="Photo of {{ $member->name }}, open full size" class="absolute inset-0 h-full w-full object-contain" loading="lazy" decoding="async">
                    </a>
                    <div class="flex flex-1 flex-col gap-4 p-4">
                        <div>
                            <h2 class="break-words text-lg">{{ $member->name }}</h2>
                            <p class="text-sm text-[var(--text-secondary)]">{{ collect([ucfirst((string) $member->gender), $member->age, $photo->profile->city])->filter()->implode(', ') }}</p>
                            <p class="text-sm text-[var(--text-muted)]">Added {{ $photo->created_at->diffForHumans() }}</p>
                            @if($photo->reviewed_at)
                                <p class="text-sm text-[var(--text-muted)]">Checked by {{ $photo->reviewer?->name ?? 'a former moderator' }}</p>
                            @endif
                            @if($photo->isRejected())
                                <p class="mt-2 text-sm text-[var(--text-primary)]">{{ \App\Models\Photo::REJECTION_REASONS[$photo->rejection_reason] ?? \App\Models\Photo::REJECTION_REASONS['other'] }}</p>
                            @endif
                        </div>

                        <div class="mt-auto space-y-3">
                            @if($tab !== 'approved')
                                <form action="{{ route('admin.photos.approve', $photo) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-primary w-full">Approve</button>
                                </form>
                            @endif
                            @if($tab !== 'rejected')
                                <form action="{{ route('admin.photos.reject', $photo) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <label for="reason-{{ $photo->id }}" class="sr-only">Reason for rejecting</label>
                                    <select id="reason-{{ $photo->id }}" name="reason" required class="field-input w-full">
                                        <option value="">Reason to reject</option>
                                        @foreach(['not_the_member' => 'Not a photo of the member', 'unclear' => 'Face not clear', 'group' => 'Other people in it', 'immodest' => 'Not modest', 'contact_details' => 'Phone number or username', 'other' => 'Another reason'] as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn-secondary w-full">Reject</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $photos->links() }}
    @endif
</div>
@endsection
