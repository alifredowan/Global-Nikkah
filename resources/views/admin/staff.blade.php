@extends('layouts.app')

@section('title', 'Staff & Access Control - Global Nikkah Admin')
@section('page_title', 'Staff & Permissions')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8" x-data="{
    showCreateModal: false,
    showEditModal: false,
    editUser: { id: null, name: '', role: 'moderator', permissions: [] }
}">

        <!-- Top Header & Breadcrumb -->
        <div class="bg-white dark:bg-slate-900 p-6 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 dark:text-white font-heading flex items-center gap-2">
                    Staff & Access Control
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create Super Admins, assign Moderators, and configure granular permission access.</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="showCreateModal = true"
                        class="px-4 py-2.5 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition flex items-center gap-1.5">
                    Add New Staff Member
                </button>
            </div>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-[var(--radius-lg)] bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Staff Table Card -->
        <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white font-heading">Staff Directory</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">All registered system administrators and moderators.</p>
                </div>
                <span class="text-sm font-semibold text-slate-400 bg-slate-50 dark:bg-slate-800 px-3 py-1 rounded-full border border-slate-200 dark:border-slate-700">
                    Total: {{ $staffUsers->count() }} staff members
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                    <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-3 px-6">Staff Member</th>
                            <th class="py-3 px-6">Role</th>
                            <th class="py-3 px-6">Assigned Permissions</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($staffUsers as $staff)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-slate-900 dark:text-white text-sm">{{ $staff->name }}</div>
                                    <div class="text-slate-500 dark:text-slate-400 text-xs">{{ $staff->email }}</div>
                                    @if($staff->phone)
                                        <div class="text-slate-400 dark:text-slate-500 text-xs">{{ $staff->phone }}</div>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($staff->isSuperAdmin())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                            Super Admin
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                            Moderator
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($staff->isSuperAdmin())
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            Full Platform Access (Unrestricted)
                                        </span>
                                    @else
                                        <div class="flex flex-wrap gap-1.5 max-w-md">
                                            @php
                                                $userPerms = $staff->permissions ?? [];
                                            @endphp
                                            @if(empty($userPerms))
                                                <span class="text-slate-400 dark:text-slate-500 italic text-xs">No active permissions assigned</span>
                                            @else
                                                @foreach($userPerms as $perm)
                                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                        {{ $availablePermissions[$perm] ?? $perm }}
                                                    </span>
                                                @endforeach
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-6">
                                    @if($staff->is_active)
                                        <span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400 font-semibold text-xs">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-slate-400 dark:text-slate-500 font-semibold text-xs">
                                            <span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600"></span> Suspended
                                        </span>
                                    @endif
                                    <span class="mt-1 block whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">2-step {{ $staff->hasTwoFactorEnabled() ? 'on' : 'not set up' }}</span>
                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    <div class="flex flex-wrap justify-end gap-2">
                                    @if(!$staff->isSuperAdmin() || Auth::id() === $staff->id)
                                        <button type="button"
                                                @click="editUser = {
                                                    id: {{ $staff->id }},
                                                    name: '{{ addslashes($staff->name) }}',
                                                    role: '{{ $staff->role }}',
                                                    permissions: {{ json_encode($staff->permissions ?? []) }}
                                                }; showEditModal = true;"
                                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-xs transition">
                                            Permissions
                                        </button>
                                    @endif

                                    @if($staff->id !== Auth::id() && $staff->hasTwoFactorEnabled())
                                        <form action="{{ route('admin.staff.reset-two-factor', $staff->id) }}" method="POST" class="inline-block"
                                              onsubmit="return confirm('Reset two-step sign in for this staff member? Only do this after you have confirmed it is really them asking.');">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-xs transition">
                                                Reset 2-step
                                            </button>
                                        </form>
                                    @endif

                                    @if($staff->id !== Auth::id())
                                        <form action="{{ route('admin.staff.toggle-status', $staff->id) }}" method="POST" class="inline-block"
                                              onsubmit="return confirm('Are you sure you want to {{ $staff->is_active ? 'deactivate' : 'activate' }} this staff member?');">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg font-semibold text-xs transition {{ $staff->is_active ? 'bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' : 'bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' }}">
                                                {{ $staff->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    <!-- Create Staff Modal -->
    <div x-show="showCreateModal" style="display: none;"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCreateModal = false"
             class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white font-heading">Add New Staff Member</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Create a new Super Admin or Moderator with specific access privileges.</p>
                </div>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl font-semibold">✕</button>
            </div>

            <form action="{{ route('admin.staff.store') }}" method="POST" class="space-y-4" x-data="{ createRole: 'moderator' }">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Staff Role</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label :class="createRole === 'moderator' ? 'border-blue-600 bg-blue-50/50 dark:bg-blue-950/40 text-blue-900 dark:text-blue-200 ring-2 ring-blue-500' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                               class="p-3 rounded-[var(--radius-sm)] border text-sm font-semibold cursor-pointer flex items-center gap-2 transition">
                            <input type="radio" name="role" value="moderator" x-model="createRole" class="sr-only">
                            <span>Moderator</span>
                        </label>
                        <label :class="createRole === 'super_admin' ? 'border-rose-600 bg-rose-50/50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 ring-2 ring-rose-500' : 'border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                               class="p-3 rounded-[var(--radius-sm)] border text-sm font-semibold cursor-pointer flex items-center gap-2 transition">
                            <input type="radio" name="role" value="super_admin" x-model="createRole" class="sr-only">
                            <span>Super Admin</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. Ahmad Tariq"
                           class="w-full px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Email Address</label>
                        <input type="email" name="email" required placeholder="staff@globalnikah.com"
                               class="w-full px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Phone Number</label>
                        <input type="tel" name="phone" placeholder="+1 555 000 9999"
                               class="w-full px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Password</label>
                    <div class="relative" x-data="{ showStaffPass: false }">
                        <input :type="showStaffPass ? 'text' : 'password'" name="password" required minlength="8" placeholder="Minimum 8 characters"
                               class="w-full px-4 py-2.5 pr-11 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <button type="button" @click="showStaffPass = !showStaffPass"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 focus:outline-none cursor-pointer p-1"
                                :title="showStaffPass ? 'Hide password' : 'View password'"
                                tabindex="-1">
                            <svg x-show="!showStaffPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showStaffPass" style="display: none;" class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Moderator Permissions Checkboxes -->
                <div x-show="createRole === 'moderator'" class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-700 space-y-3">
                    <span class="block text-sm font-semibold text-slate-800 dark:text-slate-200 ">
                        Moderator Permissions (Access Control)
                    </span>
                    <div class="space-y-2">
                        @foreach($availablePermissions as $key => $label)
                            <label class="flex items-start gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}"
                                       {{ in_array($key, ['manage_verifications', 'manage_reports']) ? 'checked' : '' }}
                                       class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block">{{ $label }}</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">Key: <code>{{ $key }}</code></span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="createRole === 'super_admin'" style="display: none;"
                     class="p-4 bg-rose-50 dark:bg-rose-950/60 rounded-[var(--radius-lg)] border border-rose-200 dark:border-rose-800 text-sm text-rose-900 dark:text-rose-200">
                    <span class="font-semibold block mb-1">Full Super Admin Privileges</span>
                    Super Admins automatically receive unrestricted access to all settings, user management, policy updates, and platform controls.
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-sm hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition">
                        Create Staff Member
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Staff Permissions Modal -->
    <div x-show="showEditModal" style="display: none;"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showEditModal = false"
             class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200 dark:border-slate-800 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white font-heading">
                        Edit Access for <span x-text="editUser.name" class="text-emerald-700 dark:text-emerald-400"></span>
                    </h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Update role or assigned moderation privileges.</p>
                </div>
                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xl font-semibold">✕</button>
            </div>

            <form :action="'{{ url('/admin/staff') }}/' + editUser.id + '/permissions'" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Role</label>
                    <select name="role" x-model="editUser.role"
                            class="w-full px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                        <option value="moderator">Moderator</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>

                <!-- Moderator Permissions Checkboxes -->
                <div x-show="editUser.role === 'moderator'" class="p-4 bg-slate-50 dark:bg-slate-800/60 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-700 space-y-3">
                    <span class="block text-sm font-semibold text-slate-800 dark:text-slate-200 ">
                        Moderator Permissions
                    </span>
                    <div class="space-y-2">
                        @foreach($availablePermissions as $key => $label)
                            <label class="flex items-start gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}"
                                       :checked="editUser.permissions && editUser.permissions.includes('{{ $key }}')"
                                       class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 block">{{ $label }}</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">Key: <code>{{ $key }}</code></span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="editUser.role === 'super_admin'" style="display: none;"
                     class="p-4 bg-rose-50 dark:bg-rose-950/60 rounded-[var(--radius-lg)] border border-rose-200 dark:border-rose-800 text-sm text-rose-900 dark:text-rose-200">
                    <span class="font-semibold block mb-1">Full Super Admin Access</span>
                    Super Admins automatically receive unrestricted access to all areas.
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="showEditModal = false"
                            class="px-4 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-semibold text-sm hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
