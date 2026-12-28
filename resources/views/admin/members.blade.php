@extends('layouts.app')

@section('title', 'Members - Admin')
@section('page_title', 'Members')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <header>
        <h1 class="text-3xl sm:text-4xl">Members</h1>
        <p class="mt-2 text-[var(--text-secondary)]">Find a member, see reports about them, and suspend or reopen their account.</p>
    </header>

    <form action="{{ route('admin.members') }}" method="GET" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="min-w-56 flex-1 sm:max-w-md">
            <label for="member-search" class="field-label">Name or email</label>
            <input type="search" id="member-search" name="search" value="{{ $search }}" maxlength="255" class="field-input">
        </div>
        <button type="submit" class="btn-primary">Search</button>
    </form>

    <nav class="flex flex-wrap gap-2" aria-label="Member lists">
        @foreach(['all' => 'All', 'active' => 'Active', 'suspended' => 'Suspended', 'paused' => 'Closed by member'] as $key => $label)
            <a href="{{ route('admin.members', array_filter(['status' => $key, 'search' => $search])) }}" @if($status === $key) aria-current="page" @endif
               class="{{ $status === $key ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if($members->isEmpty())
        <p class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-10 text-center text-[var(--text-secondary)]">No members found.</p>
    @else
        <ul class="divide-y divide-[var(--border-subtle)] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
            @foreach($members as $member)
                <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 p-4 sm:px-6">
                    <div class="min-w-0 flex-1 basis-64">
                        <a href="{{ route('admin.members.show', $member) }}" class="break-words font-semibold text-[var(--text-primary)] underline underline-offset-4">{{ $member->name }}</a>
                        <p class="break-all text-sm text-[var(--text-secondary)]">{{ $member->email }}</p>
                        <p class="text-sm text-[var(--text-muted)]">{{ collect([$member->isWali() ? 'Guardian' : ucfirst((string) $member->gender), $member->isWali() ? null : $member->age, $member->profile?->city, 'joined '.$member->created_at->format('d/m/Y')])->filter()->implode(', ') }}</p>
                    </div>
                    <div class="text-sm sm:text-right">
                        <p class="font-semibold {{ $member->isSuspended() ? 'text-[var(--color-danger)]' : 'text-[var(--text-primary)]' }}">{{ $member->is_active ? 'Active' : ($member->isSuspended() ? 'Suspended' : 'Closed by member') }}</p>
                        <p class="text-[var(--text-muted)]">{{ trans_choice('{0} No reports|{1} :count report|[2,*] :count reports', $member->reports_received_count, ['count' => $member->reports_received_count]) }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $members->links() }}
    @endif
</div>
@endsection
