@props(['heading', 'intro' => null, 'wide' => false])

<div class="grid min-h-[calc(100vh-4rem)] lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
    <aside class="night-surface hidden overflow-hidden lg:block">
        <div class="sticky top-16 flex h-[calc(100vh-4rem)] flex-col justify-between gap-8 p-10 xl:p-14">
            <figure>
                <blockquote>
                    <p lang="ar" dir="rtl" class="font-arabic text-[2.5rem] leading-[1.7] text-[#e8d3a4] xl:text-5xl xl:leading-[1.7]">وَجَعَلَ بَيْنَكُم مَّوَدَّةً وَرَحْمَةً</p>
                    <p class="mt-5 max-w-sm font-serif text-2xl leading-snug text-white">And He placed between you affection and mercy.</p>
                </blockquote>
                <figcaption class="mt-3 text-sm text-white/70">Qur'an 30:21</figcaption>
            </figure>

            <ul class="max-w-sm space-y-4 text-[0.95rem] leading-relaxed text-white/85">
                <li class="border-t border-white/15 pt-4"><strong class="block font-semibold text-white">Photos stay blurred</strong> until you both agree to share them.</li>
                <li class="border-t border-white/15 pt-4"><strong class="block font-semibold text-white">Your wali can take part</strong> with a free guardian account.</li>
                <li class="border-t border-white/15 pt-4"><strong class="block font-semibold text-white">Your number is never shown</strong> on your profile.</li>
            </ul>
        </div>
    </aside>

    <div class="flex items-start justify-center px-4 py-10 sm:px-8 sm:py-14 lg:items-center">
        <div class="w-full {{ $wide ? 'max-w-xl' : 'max-w-md' }}">
            <h1 class="text-3xl sm:text-4xl">{{ $heading }}</h1>
            @if($intro)
                <p class="mt-3 text-[var(--text-secondary)]">{{ $intro }}</p>
            @endif
            <div class="mt-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
