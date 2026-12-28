@extends('layouts.app')

@section('title', $member->name.' - Members - Admin')
@section('page_title', 'Members')

@section('content')
@php
    $actionLabels = [
        'member_suspended' => 'Suspended',
        'member_reinstated' => 'Reopened',
        'member_gender_corrected' => 'Gender corrected',
        'account_deactivated' => 'Closed by the member',
    ];
    $facts = array_filter([
        'Email' => $member->email.($member->email_verified_at ? '' : ' (not confirmed)'),
        'Phone' => $member->phone,
        'Account type' => $member->isWali() ? 'Guardian' : 'Seeker',
        'Gender' => $member->isSeeker() ? ucfirst((string) $member->gender) : null,
        'Age' => $member->isSeeker() ? $member->age : null,
        'Place' => collect([$member->profile?->city, $member->profile?->country])->filter()->implode(', '),
        'ID verified' => $member->isSeeker() ? ($member->is_verified ? 'Yes' : 'No') : null,
        'Plan' => $member->isSeeker() ? ucfirst(str_replace('_', ' ', $member->plan)) : null,
        'Joined' => $member->created_at->format('d/m/Y'),
    ], filled(...));
@endphp
<div class="mx-auto max-w-5xl space-y-8 px-4 py-6 sm:px-6 lg:px-8">
    <header>
        <a href="{{ route('admin.members') }}" class="text-sm font-semibold text-[var(--accent-text)] underline underline-offset-4">All members</a>
        <h1 class="mt-3 break-words text-3xl sm:text-4xl">{{ $member->name }}</h1>
        <p class="mt-2 font-semibold {{ $member->isSuspended() ? 'text-[var(--color-danger)]' : 'text-[var(--text-secondary)]' }}">
            {{ $member->is_active ? 'Active' : ($member->isSuspended() ? 'Suspended' : 'Closed by the member: '.$member->deactivation_reason) }}
        </p>
    </header>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <dl class="divide-y divide-[var(--border-subtle)] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-5">
            @foreach($facts as $label => $value)
                <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-3 text-sm">
                    <dt class="text-[var(--text-muted)]">{{ $label }}</dt>
                    <dd class="break-all text-[var(--text-primary)]">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="space-y-6 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-5">
            @if(! $member->is_active)
                <form action="{{ route('admin.members.reinstate', $member) }}" method="POST" class="space-y-3">
                    @csrf
                    <p class="text-sm text-[var(--text-secondary)]">The member can sign in again, and we email them.</p>
                    <button type="submit" class="btn-primary w-full">Reopen account</button>
                </form>
            @endif
            @unless($member->isSuspended())
                <form action="{{ route('admin.members.suspend', $member) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="suspend-reason" class="field-label">Reason for suspending</label>
                        <textarea id="suspend-reason" name="reason" rows="3" required maxlength="500" class="field-input h-auto py-2.5">{{ old('reason') }}</textarea>
                        @error('reason')<p class="mt-1.5 text-sm text-[var(--color-danger)]">{{ $message }}</p>@enderror
                        <p class="mt-1.5 text-sm text-[var(--text-muted)]">Only staff can see this.</p>
                    </div>
                    <button type="submit" class="btn-secondary w-full text-[var(--color-danger)]">Suspend account</button>
                </form>
            @endunless
            @if($member->isSeeker())
                @php($otherGender = $member->gender === 'male' ? 'female' : 'male')
                <form action="{{ route('admin.members.gender', $member) }}" method="POST" class="space-y-3 border-t border-[var(--border-subtle)] pt-5"
                      onsubmit="return confirm('Change this member\'s gender to {{ $otherGender }}? Their verified badge will be removed.')">
                    @csrf
                    <input type="hidden" name="gender" value="{{ $otherGender }}">
                    <p class="text-sm text-[var(--text-secondary)]">Only if the member chose the wrong gender when they joined.</p>
                    <button type="submit" class="btn-secondary w-full">Change gender to {{ $otherGender }}</button>
                </form>
            @endif
        </div>
    </div>

    <section aria-labelledby="member-reports">
        <h2 id="member-reports" class="text-2xl">Reports about this member</h2>
        @forelse($reports as $report)
            <div class="border-b border-[var(--border-subtle)] py-4 text-sm">
                <p class="font-semibold text-[var(--text-primary)]">{{ ucfirst(str_replace('_', ' ', $report->reason)) }}</p>
                @if($report->details)<p class="mt-1 break-words text-[var(--text-secondary)]">{{ $report->details }}</p>@endif
                <p class="mt-1 text-[var(--text-muted)]">From {{ $report->reporter?->name ?? 'a former member' }}, {{ $report->created_at->format('d/m/Y') }}. {{ $report->status === 'pending' ? 'Waiting for review.' : 'Result: '.$report->action_taken.' by '.($report->moderator?->name ?? 'a former moderator').'.' }}</p>
            </div>
        @empty
            <p class="mt-3 text-[var(--text-secondary)]">No reports.</p>
        @endforelse
    </section>

    @if($history->isNotEmpty())
        <section aria-labelledby="member-history">
            <h2 id="member-history" class="text-2xl">Account history</h2>
            @foreach($history as $entry)
                <div class="border-b border-[var(--border-subtle)] py-4 text-sm">
                    <p class="font-semibold text-[var(--text-primary)]">{{ $actionLabels[$entry->action] }}</p>
                    @if(! empty($entry->details['reason']))<p class="mt-1 break-words text-[var(--text-secondary)]">{{ $entry->details['reason'] }}</p>@endif
                    @if(isset($entry->details['to']))<p class="mt-1 text-[var(--text-secondary)]">From {{ $entry->details['from'] ?? 'not set' }} to {{ $entry->details['to'] }}</p>@endif
                    <p class="mt-1 text-[var(--text-muted)]">{{ $entry->user?->name ?? 'A former moderator' }}, {{ $entry->created_at->format('d/m/Y H:i') }}</p>
                </div>
            @endforeach
        </section>
    @endif
</div>
@endsection
