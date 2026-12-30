<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    <!-- ap-scroll-guard-css -->
<style>
    html, body { overflow-anchor: none !important; }
</style>
</head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div class="relative grid min-h-dvh flex-col items-center justify-center lg:max-w-none lg:grid-cols-2">
            <div class="relative hidden h-full flex-col justify-between border-r border-white/10 bg-deep-ink p-12 text-white lg:flex">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-white transition hover:opacity-90" wire:navigate>
                    <span class="flex size-10 shrink-0 items-center justify-center">
                        <x-app-logo-icon variant="on-purple" class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <div class="max-w-md space-y-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-light-mint">Portal Belajar Resmi</p>
                    <p class="font-display text-3xl font-bold leading-[1.18] tracking-tight text-white">
                        Pendampingan belajar terarah untuk TK, SD, SMP, dan SMA bersama mentor terverifikasi.
                    </p>
                    <div class="h-px w-16 bg-white/25"></div>
                    <p class="text-sm leading-relaxed text-white/75">
                        Atur jadwal les privat atau kelas reguler, pantau sesi dan rapor digital dalam satu akun.
                    </p>
                </div>

                <p class="text-xs text-white/55">&copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }} &middot; Semarang</p>
            </div>

            <div class="w-full px-5 py-10 sm:px-8 lg:p-12">
                <div class="mx-auto flex w-full max-w-[420px] flex-col justify-center gap-6">
                    <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate lg:hidden" wire:navigate>
                        <span class="flex size-10 shrink-0 items-center justify-center">
                            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                        </span>
                        <span class="font-display text-lg font-bold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
                    </a>

                    <div class="overflow-hidden rounded-2xl border border-muted-border bg-white p-7 shadow-sm sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    @include('partials.scroll-guard')
</body>
</html>