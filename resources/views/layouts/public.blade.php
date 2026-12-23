@php
    $publicContent = app(\App\Services\PublicContentService::class);
    $activeAnnouncements = $publicContent->activeAnnouncements(2);
    $footerPages = $publicContent->publishedFooterPages(6);
    $authUser = auth()->user();
    $showMentorLink = $authUser !== null && ($authUser->hasRole('mentor') || $authUser->mentorProfile()->exists());
    $showAdminLink = $authUser !== null && ! $authUser->isBlocked() && $authUser->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-zinc-50 text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        @if ($activeAnnouncements->isNotEmpty())
            <div class="space-y-px">
                @foreach ($activeAnnouncements as $announcement)
                    @php
                        $bannerClasses = match ($announcement->style) {
                            'promo' => 'bg-emerald-50 text-emerald-900 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-200 dark:border-emerald-500/30',
                            'warning' => 'bg-amber-50 text-amber-900 border-amber-200 dark:bg-amber-500/15 dark:text-amber-200 dark:border-amber-500/30',
                            default => 'bg-sky-50 text-sky-900 border-sky-200 dark:bg-sky-500/15 dark:text-sky-200 dark:border-sky-500/30',
                        };
                    @endphp
                    <div class="border-b px-4 py-2 text-center text-sm font-medium {{ $bannerClasses }}">
                        {{ $announcement->message }}
                    </div>
                @endforeach
            </div>
        @endif

        <header class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold tracking-tight text-zinc-900 dark:text-zinc-100" wire:navigate>
                    <x-app-logo-icon class="size-7 fill-current text-zinc-900 dark:text-white" />
                    <span>{{ config('app.name', 'Aqila Persada') }}</span>
                </a>

                <nav class="flex flex-wrap items-center gap-2 sm:gap-3" aria-label="Navigasi utama">
                    <flux:link :href="route('branches.index')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                        {{ __('Cabang') }}
                    </flux:link>
                    <flux:link :href="route('blog.index')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                        {{ __('Blog') }}
                    </flux:link>
                    <flux:link :href="route('faq.index')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                        {{ __('FAQ') }}
                    </flux:link>
                    <flux:link :href="route('booking.create')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                        {{ __('Pesan Kelas') }}
                    </flux:link>

                    @auth
                        <flux:link :href="route('student.dashboard')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                            {{ __('Area Siswa') }}
                        </flux:link>
                        @if ($showMentorLink)
                            <flux:link :href="route('mentor.dashboard')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                                {{ __('Portal Mentor') }}
                            </flux:link>
                        @endif
                        @if ($showAdminLink)
                            <flux:link :href="url('/admin')" class="px-2 py-1.5 text-sm font-medium">
                                {{ __('Panel Admin') }}
                            </flux:link>
                        @endif
                        <flux:link :href="route('dashboard')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:link>
                    @else
                        <flux:link :href="route('login')" class="px-2 py-1.5 text-sm font-medium" wire:navigate>
                            {{ __('Masuk') }}
                        </flux:link>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3 sm:px-6">
                <div class="space-y-3">
                    <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-zinc-100">
                        <x-app-logo-icon class="size-6 fill-current" />
                        <span>{{ config('app.name', 'Aqila Persada') }}</span>
                    </div>
                    <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Layanan bimbingan belajar reguler dan privat dengan pemantauan jadwal, kehadiran, serta rapor digital yang transparan.
                    </p>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Navigasi</p>
                    <ul class="space-y-1.5 text-sm text-zinc-600 dark:text-zinc-400">
                        <li><a href="{{ route('home') }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>Beranda</a></li>
                        <li><a href="{{ route('booking.create') }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>Pesan Kelas</a></li>
                        <li><a href="{{ route('branches.index') }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>Cabang &amp; Jadwal</a></li>
                        <li><a href="{{ route('blog.index') }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>Blog &amp; Artikel</a></li>
                        <li><a href="{{ route('faq.index') }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>FAQ &amp; Testimoni</a></li>
                    </ul>
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Informasi</p>
                    @if ($footerPages->isNotEmpty())
                        <ul class="space-y-1.5 text-sm text-zinc-600 dark:text-zinc-400">
                            @foreach ($footerPages as $footerPage)
                                <li>
                                    <a href="{{ route('page.show', $footerPage->slug) }}" class="hover:text-zinc-900 dark:hover:text-white" wire:navigate>
                                        {{ $footerPage->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">
                            Informasi resmi tambahan akan ditampilkan di sini setelah diterbitkan.
                        </p>
                    @endif
                </div>
            </div>
            <div class="border-t border-zinc-200 px-4 py-4 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                &copy; {{ now()->year }} {{ config('app.name', 'Aqila Persada') }}. Seluruh hak cipta dilindungi.
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
