<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    <!-- ap-scroll-guard-css -->
<style>
    html, body { overflow-anchor: none !important; }
</style>
</head>
    <body class="min-h-screen bg-[#f6f4f8] font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">
        <div
            class="relative flex min-h-svh flex-col items-center justify-center px-5 py-10 sm:px-8"
            style="background-image: linear-gradient(to right, rgba(107,35,128,0.04) 1px, transparent 1px), linear-gradient(to bottom, rgba(107,35,128,0.04) 1px, transparent 1px); background-size: 36px 36px;"
        >
            <div class="relative flex w-full max-w-[440px] flex-col gap-6">
                <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 text-ink-slate transition hover:opacity-85" wire:navigate>
                    <span class="flex size-11 shrink-0 items-center justify-center">
                        <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="font-display text-lg font-bold tracking-tight text-ink-slate">{{ config('app.name', 'Aqila Persada') }}</span>
                        <span class="text-xs font-medium text-ink-slate/60">Bimbingan Belajar TK, SD, SMP &amp; SMA</span>
                    </span>
                </a>

                <div class="overflow-hidden rounded-2xl border border-muted-border border-t-2 border-t-deep-violet bg-white shadow-[0_1px_2px_rgba(30,27,36,0.04),0_14px_34px_-14px_rgba(43,19,53,0.14)]">
                    <div class="flex flex-col gap-6 p-7 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>

                <div class="text-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-slate/65 transition hover:text-deep-violet" wire:navigate>
                        <span aria-hidden="true">&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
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