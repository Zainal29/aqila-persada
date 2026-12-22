<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <header class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold tracking-tight text-zinc-900 dark:text-zinc-100" wire:navigate>
                    <x-app-logo-icon class="size-7 fill-current text-zinc-900 dark:text-white" />
                    <span>{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <nav class="flex items-center gap-2 sm:gap-3" aria-label="Navigasi utama">
                    <flux:link :href="route('booking.create')" class="px-2 py-2 text-sm font-medium" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:link>

                    @auth
                        <flux:link :href="route('student.dashboard')" class="px-2 py-2 text-sm font-medium" wire:navigate>
                            {{ __('Area Siswa') }}
                        </flux:link>
                        <flux:link :href="route('dashboard')" class="px-2 py-2 text-sm font-medium" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:link>
                    @else
                        <flux:link :href="route('login')" class="px-2 py-2 text-sm font-medium" wire:navigate>
                            {{ __('Masuk') }}
                        </flux:link>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
