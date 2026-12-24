<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <div class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden p-6 md:p-10">
            <div class="fixed top-4 right-4 z-30">
                <x-theme-toggle />
            </div>
            <div class="pointer-events-none absolute -top-32 -left-32 size-96 rounded-full bg-aqila-purple/12 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-28 -bottom-28 size-96 rounded-full bg-persada-green/15 blur-3xl"></div>

            <div class="relative flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 font-extrabold text-ink-slate transition hover:opacity-90" wire:navigate>
                    <span class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white p-1 shadow-md shadow-deep-violet/15 ring-1 ring-deep-violet/15">
                        <x-app-logo-icon class="size-full object-contain" />
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-lg tracking-tight text-deep-violet">{{ config('app.name', 'Aqila Persada') }}</span>
                        <span class="text-xs font-semibold text-ink-slate/60">Bimbingan Belajar TK, SD, SMP &amp; SMA</span>
                    </span>
                </a>

                <div class="overflow-hidden rounded-3xl border border-muted-border bg-white shadow-lg shadow-deep-violet/8 dark:shadow-black/40">
                    <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                    <div class="flex flex-col gap-6 p-7 sm:p-9">
                        {{ $slot }}
                    </div>
                </div>

                <div class="text-center">
                    <a href="{{ route('home') }}" class="text-xs font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                        &larr; Kembali ke Beranda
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
    </body>
</html>
