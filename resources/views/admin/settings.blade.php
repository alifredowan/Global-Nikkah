@extends('layouts.app')

@section('title', 'Platform Policy Parameters - Admin')
@section('page_title', 'Platform Policies')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-8">

        <div>
            <h1 class="text-3xl sm:text-4xl font-semibold text-slate-900 dark:text-white font-heading">Platform Policy Parameters</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Configure global moderation rules, subscription quotas, and promotional discounts without redeploying code.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Platform Policy Parameters Form -->
            <div class="self-start md:col-span-2 bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 p-6">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white font-heading mb-4">Core Platform Policies</h2>
                <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-4">
                    @csrf

                    @foreach($settings as $setting)
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1" for="setting-{{ $setting->key }}">
                                {{ Str::headline($setting->key) }}
                            </label>
                            @if($setting->type === 'boolean')
                                <select id="setting-{{ $setting->key }}" name="{{ $setting->key }}" class="w-full px-3 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                                    <option value="1" {{ $setting->value == '1' ? 'selected' : '' }}>Enabled (True)</option>
                                    <option value="0" {{ $setting->value == '0' ? 'selected' : '' }}>Disabled (False)</option>
                                </select>
                            @else
                                <input type="text" id="setting-{{ $setting->key }}" name="{{ $setting->key }}" value="{{ $setting->value }}"
                                       class="w-full px-3 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            @endif
                            <span class="text-xs text-slate-400 dark:text-slate-500 block mt-0.5">{{ preg_replace('/\s*\(FR-[^)]*\)/', '', (string) $setting->description) }}</span>
                        </div>
                    @endforeach

                    <button type="submit" class="w-full py-3 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition mt-4">
                        Save Policy Parameters
                    </button>
                </form>
            </div>

            <!-- Quick Links & Promo Codes Section -->
            <div class="space-y-6">
                <!-- Cloudflare Turnstile CAPTCHA -->
                <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 p-6 space-y-4" x-data="{ showSecret: false }">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-heading">CAPTCHA (Cloudflare Turnstile)</h2>
                        @if($captchaSettings['is_configured'])
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $captchaSettings['enabled'] ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                                {{ $captchaSettings['enabled'] ? 'Active' : 'Configured' }}
                            </span>
                        @else
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">Not Configured</span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                        Get your Site Key and Secret Key from the <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener" class="text-emerald-700 dark:text-emerald-400 underline font-medium">Cloudflare Turnstile dashboard</a>, then paste them below to protect Registration and Login from bots.
                    </p>
                    <form action="{{ route('admin.settings.captcha.update') }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Site Key</label>
                            <input type="text" name="turnstile_site_key" value="{{ $captchaSettings['site_key'] }}" autocomplete="off"
                                   placeholder="0x4AAAAAAA..."
                                   class="w-full px-3 py-2.5 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Secret Key</label>
                            <div class="relative">
                                <input :type="showSecret ? 'text' : 'password'" name="turnstile_secret_key" value="{{ $captchaSettings['secret_key'] }}" autocomplete="off"
                                       placeholder="0x4AAAAAAA..."
                                       class="w-full px-3 py-2.5 pr-11 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm font-mono focus:ring-2 focus:ring-emerald-500 outline-none">
                                <button type="button" @click="showSecret = !showSecret" tabindex="-1"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs font-semibold uppercase">
                                    <span x-show="!showSecret">Show</span>
                                    <span x-show="showSecret" style="display:none;">Hide</span>
                                </button>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input type="checkbox" name="turnstile_enabled" value="1" {{ $captchaSettings['enabled'] ? 'checked' : '' }}
                                   class="rounded text-emerald-600 focus:ring-emerald-500 dark:bg-slate-800 dark:border-slate-700">
                            Enable CAPTCHA on Registration & Login
                        </label>
                        <button type="submit" class="w-full py-2.5 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition">
                            Save CAPTCHA Settings
                        </button>
                    </form>
                </div>

                <!-- Related settings -->
                <div class="divide-y divide-[var(--border-subtle)] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-6">
                    @foreach([
                        ['Payment gateways', 'Turn Stripe and PayPal on or off, and manage keys, webhooks and currency.', 'admin.payment-settings'],
                        ['Packages', 'Edit prices, quotas, features and which packages are shown.', 'admin.packages.index'],
                    ] as [$title, $description, $routeName])
                        <a href="{{ route($routeName) }}" class="group block py-5">
                            <span class="font-serif text-lg font-semibold text-[var(--accent-text)] underline-offset-4 group-hover:underline">{{ $title }}</span>
                            <span class="mt-1 block text-sm text-[var(--text-secondary)]">{{ $description }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white font-heading">Quick Promo Generator</h2>
                        <a href="{{ route('admin.promo-codes.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">Full Manager &rarr;</a>
                    </div>
                    <form action="{{ route('admin.promo-codes.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Coupon Code</label>
                            <input type="text" name="code" required placeholder="e.g. BARAKAH30"
                                   class="w-full px-3 py-2 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-500 text-sm uppercase font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Discount %</label>
                            <input type="number" name="discount_percentage" required min="1" max="100" placeholder="e.g. 30"
                                   class="w-full px-3 py-2 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Max Redemptions</label>
                            <input type="number" name="max_uses" value="100" required
                                   class="w-full px-3 py-2 rounded-[var(--radius-sm)] border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-[var(--radius-sm)] bg-emerald-900 hover:bg-emerald-800 text-white dark:bg-emerald-700 dark:hover:bg-emerald-600 font-semibold text-sm transition">
                            Create Promo Code
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-slate-900 rounded-[var(--radius-lg)] border border-slate-200 dark:border-slate-800 p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-300 ">Active Promo Codes</h3>
                        <a href="{{ route('admin.promo-codes.index') }}" class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">View All &rarr;</a>
                    </div>
                    <div class="space-y-2">
                        @foreach($discountCodes as $code)
                            <div class="p-2.5 rounded-[var(--radius-sm)] bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 text-sm flex items-center justify-between">
                                <div>
                                    <span class="font-mono font-semibold text-emerald-800 dark:text-emerald-400">{{ $code->code }}</span>
                                    @if($code->isRestrictedToUsers())
                                        <span class="text-xs px-1.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 font-semibold ml-1">Special</span>
                                    @endif
                                </div>
                                <span class="text-slate-600 dark:text-slate-300 font-semibold">{{ $code->discount_percentage }}% off ({{ $code->times_used }}/{{ $code->max_uses }})</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
