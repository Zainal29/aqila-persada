<div class="flex flex-col gap-6 md:flex-row md:items-start">
    <nav
        aria-label="{{ __('Settings') }}"
        class="w-full shrink-0 rounded-2xl border border-muted-border bg-white p-2.5 shadow-xs md:w-[232px]"
    >
        <div class="flex flex-col gap-1">
            <a
                href="{{ route('profile.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('profile.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('profile.edit'),
                ])
            >
                {{ __('Profile') }}
            </a>
            <a
                href="{{ route('security.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('security.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('security.edit'),
                ])
            >
                {{ __('Security') }}
            </a>
            <a
                href="{{ route('appearance.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 items-center rounded-xl px-3.5 py-2 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => request()->routeIs('appearance.edit'),
                    'text-ink-slate/80 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! request()->routeIs('appearance.edit'),
                ])
            >
                {{ __('Appearance') }}
            </a>
        </div>
    </nav>

    <div class="min-w-0 flex-1 overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
        <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
        <div class="p-6 sm:p-7">
            <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $heading ?? '' }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">{{ $subheading ?? '' }}</p>

            <div class="mt-6 w-full max-w-xl border-t border-muted-border/80 pt-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
