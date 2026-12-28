@extends('layouts.app')

@section('title', 'User Reports Moderation - Admin')
@section('page_title', 'Safety & Reports')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">

        <div>
            <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 dark:text-white font-heading">User Reports & Moderation Queue</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Investigate reported conduct violations, modesty breaches, and apply account restrictions.</p>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 font-semibold text-xs border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="p-4">Reported Candidate</th>
                        <th class="p-4">Reporter</th>
                        <th class="p-4">Reason / Violation</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Moderation Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($reports as $r)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                            <td class="p-4">
                                @if($r->reported->isModerator())
                                    <strong class="text-slate-900 dark:text-white block font-semibold text-sm">{{ $r->reported->name }}</strong>
                                @else
                                    <a href="{{ route('admin.members.show', $r->reported_id) }}" class="block text-sm font-semibold text-slate-900 underline underline-offset-4 dark:text-white">{{ $r->reported->name }}</a>
                                @endif
                                <span class="text-slate-400 dark:text-slate-500">Account status: {{ $r->reported->is_active ? 'Active' : ($r->reported->isSuspended() ? 'Suspended' : 'Closed by member') }}</span>
                            </td>
                            <td class="p-4">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $r->reporter->name }}</span>
                            </td>
                            <td class="p-4">
                                <span class="font-semibold text-rose-700 dark:text-rose-400 block capitalize">{{ str_replace('_', ' ', $r->reason) }}</span>
                                <span class="text-slate-500 dark:text-slate-400 line-clamp-1 italic">{{ $r->details ?? 'No additional note' }}</span>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full font-semibold text-xs {{ $r->status === 'actioned' ? 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : ($r->status === 'dismissed' ? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' : 'bg-rose-100 dark:bg-rose-950/70 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60') }}">
                                    {{ ucfirst($r->status) }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                @if($r->status === 'pending')
                                    <div class="inline-flex gap-1.5">
                                        <form action="{{ route('admin.reports.action', $r->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="warn">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-100 dark:bg-amber-950/70 text-amber-900 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 font-semibold hover:bg-amber-200 dark:hover:bg-amber-900/60 text-xs transition">
                                                Warn
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.reports.action', $r->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="suspend">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-600 text-white font-semibold hover:bg-rose-700 text-xs transition">
                                                Suspend
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.reports.action', $r->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="dismiss">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 font-medium text-xs transition">
                                                Dismiss
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 text-xs">Action: {{ $r->action_taken }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400 dark:text-slate-500">No reported content in the queue.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                {{ $reports->links() }}
            </div>
        </div>

    </div>
@endsection
