@extends('layouts.app')

@section('title', 'Privacy Policy & Islamic Data Governance - Global Nikkah')
@section('meta_description', 'Read Global Nikkah’s privacy policy covering personal data, photo privacy, Wali transparency, account security, and GDPR-aligned data governance.')
@section('canonical_url', route('privacy'))
@section('robots', 'index, follow')

@section('content')
<div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-200 py-10 sm:py-16">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">

        <!-- Header Hero -->
        <div class="text-center space-y-4">
            <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/80 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider">
                <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>GDPR &amp; Shariah Data Protection</span>
            </div>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white font-heading tracking-tight">
                Privacy Policy &amp; Data Governance
            </h1>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 max-w-2xl mx-auto leading-relaxed">
                At Global Nikkah, protecting your personal data, modesty (Haya), and family honor is not just a regulatory obligation—it is a sacred trust (Amanah).
            </p>
            <div class="flex items-center justify-center gap-4 text-xs text-slate-500 dark:text-slate-400 pt-2 font-medium">
                <span>Effective: October 2026</span>
                <span>•</span>
                <span>Version 2.4</span>
                <span>•</span>
                <span class="text-emerald-700 dark:text-emerald-400 font-semibold">100% Halal Certified</span>
            </div>
        </div>

        <!-- 4 Core Privacy Guarantees Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-emerald-500/50 transition">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Default Photo Blur</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    Photos remain blurred across search and discovery until mutual consent is granted.
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-emerald-500/50 transition">
                <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-400 flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Guardian Transparency</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    Wali chaperones are kept informed of interactions to preserve family peace and honor.
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-emerald-500/50 transition">
                <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-950/80 text-blue-700 dark:text-blue-400 flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                </div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">Right to Erasure</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    Complete, irreversible account and photo deletion available anytime with one click.
                </p>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:border-emerald-500/50 transition">
                <div class="w-10 h-10 rounded-xl bg-purple-100 dark:bg-purple-950/80 text-purple-700 dark:text-purple-400 flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                </div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">PCI-DSS Encrypted</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                    All payment processing is handled through Stripe and PayPal tokens. No card numbers saved.
                </p>
            </div>
        </div>

        <!-- Privacy Sections Content -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-10 border border-slate-200/80 dark:border-slate-800 shadow-sm space-y-10">

            <!-- Section 1 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">01</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        Our Sacred Commitment to Privacy (Amanah)
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10">
                    In Islamic jurisprudence, privacy is a fundamental right. Global Nikkah operates under the principle that every candidate's matrimonial search must remain discreet, dignified, and secure from unsolicited voyeurism, commercial exploitation, or public disclosure. We do not sell your personal data, nor do we run third-party advertising trackers.
                </p>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 2 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">02</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        Modesty &amp; Default Photo Privacy (Haya Safeguards)
                    </h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10 space-y-2.5">
                    <p>
                        To uphold the Sunnah requirement of modesty (Haya), all profile photos uploaded by candidates are blurred by default across public search, candidate discovery, and profile listings.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-slate-500 dark:text-slate-400">
                        <li><strong>Checked before anyone sees it:</strong> A member of our moderation team looks at each new photo before it shows on your profile, even blurred. Until then only you and our moderators can see it.</li>
                        <li><strong>Unblurring requires mutual authorization:</strong> Photos are only unblurred when both candidates mutually accept an interest request, or when explicit photo access is granted by the account owner.</li>
                        <li><strong>Guardian (Wali) inspection:</strong> If a female profile has an active Wali chaperone, the Wali holds authorized oversight to inspect candidate photos and discussions to safeguard her dignity.</li>
                        <li><strong>Revocation:</strong> You can revoke photo access for any user at any moment from your privacy settings.</li>
                    </ul>
                </div>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 3 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">03</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        Information We Collect &amp; Why
                    </h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10 space-y-2.5">
                    <p>We only collect information strictly necessary to facilitate a blessed, Halal marriage matching process:</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <h4 class="font-bold text-slate-900 dark:text-white text-xs mb-1">Account &amp; Deen Details</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Name, verified email, prayer frequency, madhhab, Islamic values, age, and country of residence.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60">
                            <h4 class="font-bold text-slate-900 dark:text-white text-xs mb-1">Guardian (Wali) Details</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Wali's name, relationship (e.g. Father, Brother), email address, and chaperone permission levels.</p>
                        </div>
                    </div>
                </div>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 4 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">04</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        Identity Verification &amp; KYC Security
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10">
                    To eliminate fake accounts, scammers, and casual daters, our trained human compliance moderators review government-issued ID documents. Identity documents are stored with AES-256 encryption in secure non-public storage and are never revealed or shared with other seekers. We delete the document and any selfie {{ \App\Services\VerificationDocumentService::RETENTION_DAYS }} days after the review. We keep only the decision, who made it and when.
                </p>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 5 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">05</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        GDPR Compliance &amp; Right to Permanent Erasure
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10">
                    Under the European Union General Data Protection Regulation (GDPR Article 17) and international privacy laws, you possess the unabridged right to request complete data erasure. When you deactivate or delete your account, all photos, biodata, matches, and chat histories are permanently wiped from active databases.
                </p>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 6 -->
            <section id="cookies" class="scroll-mt-24 space-y-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 font-mono text-xs font-bold text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-400">06</span>
                    <h2 class="font-heading text-lg font-bold text-slate-900 dark:text-white sm:text-xl">Cookies &amp; Local Storage</h2>
                </div>
                <p class="pl-10 text-xs leading-relaxed text-slate-600 dark:text-slate-300 sm:text-sm">
                    Global Nikkah uses strictly necessary session and security cookies to authenticate users, protect requests, and maintain a secure experience. The website also uses browser local storage for preferences such as theme selection and cookie-consent status. We do not use advertising cookies or sell browsing activity. You can choose essential-only cookies from the consent banner at any time by clearing your browser preference and choosing again.
                </p>
            </section>

            <hr class="border-slate-100 dark:border-slate-800" />

            <!-- Section 7 -->
            <section class="space-y-3">
                <div class="flex items-center gap-3">
                    <span class="w-7 h-7 rounded-lg bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-xs font-bold font-mono">06</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white font-heading">
                        Payment Gateways &amp; Transaction Security
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed pl-10">
                    Payments for our Single Marriage Pass are processed strictly through Level 1 PCI-DSS certified payment processors—<strong>Stripe</strong> and <strong>PayPal</strong>. Global Nikkah never captures, processes, or stores your credit card numbers, CVV codes, or banking login credentials on our servers.
                </p>
            </section>
        </div>

        <!-- Contact Support Footer Callout -->
        <div class="section--dark p-8 rounded-3xl bg-emerald-950 text-white border border-emerald-800/80 flex flex-col sm:flex-row items-center justify-between gap-6 shadow-xl">
            <div class="space-y-1 text-center sm:text-left">
                <h3 class="text-lg font-bold font-heading">Questions Regarding Your Privacy?</h3>
                <p class="text-xs text-emerald-200/90">
                    Our Data Protection Officer and Shariah Ethics Committee are here to assist you at any time.
                </p>
            </div>
            <a href="mailto:privacy@globalnikah.com" class="px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-emerald-950 text-xs font-bold transition shrink-0 shadow-md">
                Contact Privacy Team &rarr;
            </a>
        </div>

    </div>
</div>
@endsection
