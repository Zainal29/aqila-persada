<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-lavender-gray font-sans text-ink-slate antialiased">
        <div class="relative grid min-h-dvh flex-col items-center justify-center px-6 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div class="fixed top-4 right-4 z-30">
                <x-theme-toggle />
            </div>
            <div class="hero-showcase-gradient relative hidden h-full flex-col overflow-hidden p-10 text-white lg:flex">
                <div class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-white/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -left-24 size-72 rounded-full bg-light-mint/15 blur-3xl"></div>

                <a href="{{ route('home') }}" class="relative z-20 flex items-center gap-3 text-lg font-extrabold text-white" wire:navigate>
                    <span class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-0.5 shadow-sm ring-1 ring-white/40">
                        <x-app-logo-icon class="size-full object-contain" />
                    </span>
                    {{ config('app.name', 'Aqila Persada') }}
                </a>

                <div class="relative z-20 mt-auto max-w-md space-y-3">
                    <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                        Portal Belajar Resmi
                    </span>
                    <blockquote class="space-y-2">
                        <p class="text-2xl font-extrabold leading-snug text-white">
                            Pendampingan belajar terarah untuk TK, SD, SMP, dan SMA bersama mentor terverifikasi.
                        </p>
                        <footer class="text-sm font-medium text-white/85">Aqila Persada</footer>
                    </blockquote>
                </div>
            </div>

            <div class="w-full py-8 lg:p-10">
                <div class="mx-auto flex w-full max-w-md flex-col justify-center gap-6">
                    <a href="{{ route('home') }}" class="mx-auto inline-flex items-center gap-3 font-extrabold text-deep-violet lg:hidden" wire:navigate>
                        <span class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-0.5 shadow-sm ring-1 ring-deep-violet/15">
                            <x-app-logo-icon class="size-full object-contain" />
                        </span>
                        <span>{{ config('app.name', 'Aqila Persada') }}</span>
                    </a>

                    <div class="overflow-hidden rounded-3xl border border-muted-border bg-white p-7 shadow-lg shadow-deep-violet/8 sm:p-9 dark:shadow-black/40">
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
    </body>
</html>
