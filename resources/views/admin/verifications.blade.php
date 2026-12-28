@extends('layouts.app')

@section('title', 'KYC Verification Requests - Admin')
@section('page_title', 'KYC Verifications')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">

        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 dark:text-white font-heading">Identity & KYC Verification Queue</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Review national IDs, passports, and verify matrimonial candidates. Files are deleted {{ \App\Services\VerificationDocumentService::RETENTION_DAYS }} days after review.</p>
            </div>
        </div>

        @if($overdueDocuments > 0)
            <p role="alert" class="rounded-[var(--radius-lg)] border border-[var(--color-danger-border)] bg-[var(--color-danger-bg)] p-4 text-sm text-[var(--color-danger)]">{{ $overdueDocuments }} {{ $overdueDocuments === 1 ? 'review has' : 'reviews have' }} files that should already be deleted. The daily clean-up is not running. Ask your developer to check the server's scheduled tasks.</p>
        @endif

        <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 font-semibold text-xs border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="p-4">Candidate</th>
                        <th class="p-4">Document Type</th>
                        <th class="p-4">Submitted</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($verifications as $v)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                            <td class="p-4">
                                <strong class="text-slate-900 dark:text-white block font-semibold text-sm">{{ $v->user->name }}</strong>
                                <span class="text-slate-400 dark:text-slate-500">{{ $v->user->email }}</span>
                            </td>
                            <td class="p-4 capitalize font-semibold text-slate-800 dark:text-slate-200">
                                {{ str_replace('_', ' ', $v->document_type) }}
                                <div class="mt-1 flex gap-2 text-xs normal-case">
                                    @if($v->documents_deleted_at)
                                        <span class="text-slate-500 dark:text-slate-400">Files deleted {{ $v->documents_deleted_at->format('d/m/Y') }}</span>
                                    @else
                                        <a href="{{ route('admin.verifications.documents', [$v->id, 'document']) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Download ID</a>
                                        @if($v->selfie_path)
                                            <a href="{{ route('admin.verifications.documents', [$v->id, 'selfie']) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Download selfie</a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td class="p-4 text-slate-400 dark:text-slate-500">
                                {{ $v->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full font-semibold text-xs {{ $v->status === 'approved' ? 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : ($v->status === 'rejected' ? 'bg-rose-100 dark:bg-rose-950/70 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60' : 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60') }}">
                                    {{ ucfirst($v->status) }}
                                </span>
                            </td>
                            <td class="p-4 text-right space-x-2">
                                @if($v->status === 'pending')
                                    <form action="{{ route('admin.verifications.approve', $v->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold text-sm hover:bg-emerald-700">
                                            ✓ Approve & Badge
                                        </button>
                                    </form>
                                    <button type="button" onclick="openRejectModal({{ $v->id }})" class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-900/40 font-semibold text-sm hover:bg-rose-100 dark:hover:bg-rose-900/60">
                                        Reject
                                    </button>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 text-sm">Reviewed by {{ $v->reviewer?->name ?? 'Admin' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400 dark:text-slate-500">No verification requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                {{ $verifications->links() }}
            </div>
        </div>

    </div>


<!-- Reject Modal -->
<div id="rejectVerificationModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-[var(--radius-lg)] max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-2 font-heading">Reject Verification Request</h3>
        <form id="rejectForm" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Rejection Reason</label>
                <textarea name="rejection_reason" required rows="3" class="w-full p-3 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 text-sm focus:ring-2 focus:ring-rose-500 outline-none" placeholder="e.g. Image was blurry or mismatched name on legal ID..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('rejectVerificationModal').classList.add('hidden')" class="px-4 py-2 rounded-[var(--radius-sm)] text-sm font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-[var(--radius-sm)] text-sm font-semibold bg-rose-600 text-white hover:bg-rose-700">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(id) {
        document.getElementById('rejectForm').action = '/admin/verifications/' + id + '/reject';
        document.getElementById('rejectVerificationModal').classList.remove('hidden');
    }
</script>
@endsection
