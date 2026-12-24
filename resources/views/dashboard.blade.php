@php
    $user = auth()->user();
    $mentorProfile = $user->mentorProfile;
    $affiliate = $user->affiliate;
    $isAdmin = ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $isMentor = $user->hasRole('mentor') || $mentorProfile !== null;
    $isAffiliate = $user->hasRole('afiliator') || $affiliate !== null;
    $orderCount = $user->studentOrders()->count();
    $invoiceCount = $user->invoices()->count();
    $mentorStatusLabel = match ($mentorProfile?->status) {
        'approved' => 'Disetujui',
        'pending' => 'Menunggu Verifikasi',
        'rejected' => 'Ditolak',
        default => 'Belum Mengajukan',
    };
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-6">
        <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-9">
            <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

            <div class="relative flex flex-wrap items-center justify-between gap-5">
                <div class="max-w-xl space-y-2">
                    <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                        Portal Aqila Persada
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="text-sm leading-relaxed text-white/90">
                        Pilih area kerja yang kamu butuhkan untuk mengelola kelas, jadwal, tagihan, atau operasional.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <a
                        href="{{ route('booking.create') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-bold text-deep-violet shadow-sm transition hover:bg-light-mint hover:text-[#2f6e1f]"
                    >
                        {{ __('Pesan Kelas') }}
                    </a>
                    <a
                        href="{{ route('student.dashboard') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/30 bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/25"
                    >
                        {{ __('Area Siswa') }}
                    </a>
                    @if ($isMentor)
                        <a
                            href="{{ route('mentor.dashboard') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/30 bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/25"
                        >
                            {{ __('Portal Mentor') }}
                        </a>
                    @endif
                    @if ($isAdmin)
                        <a
                            href="{{ url('/admin') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-light-mint/50 bg-light-mint/20 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-light-mint/30"
                        >
                            {{ __('Panel Admin') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($user->isBlocked())
            <div class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-sm text-rose-900 shadow-xs">
                <p class="font-bold">Akun ini sedang diblokir.</p>
                @if (filled($user->blocked_reason))
                    <p class="mt-1 text-rose-800">Alasan: {{ $user->blocked_reason }}</p>
                @endif
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Total Pesanan
                </span>
                <p class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $orderCount }}</p>
                <a href="{{ route('student.sessions') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Lihat jadwal &amp; sesi &rarr;
                </a>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    Total Tagihan
                </span>
                <p class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $invoiceCount }}</p>
                <a href="{{ route('student.invoices') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Kelola tagihan &rarr;
                </a>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
                <span class="inline-flex items-center rounded-full bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    Status Tambahan
                </span>
                <div class="mt-3 space-y-1.5 text-sm text-ink-slate/80">
                    @if ($isAdmin)
                        <p class="font-bold text-[#2f6e1f]">Akses Admin Pusat Aktif</p>
                    @endif
                    @if ($isMentor)
                        <p>Mentor: <span class="font-bold text-ink-slate">{{ $mentorStatusLabel }}</span></p>
                    @endif
                    @if ($isAffiliate)
                        <p>Program Afiliator: <span class="font-bold text-ink-slate">Terdaftar</span></p>
                    @endif
                    @if (! $isAdmin && ! $isMentor && ! $isAffiliate)
                        <p class="font-bold text-ink-slate">Akun Siswa</p>
                    @endif
                </div>
                <a href="{{ route('student.affiliate') }}" class="mt-3 inline-flex text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                    Buka program afiliator &rarr;
                </a>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                <div class="p-6">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Area Siswa</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                        Akses cepat untuk memantau sesi belajar, tagihan, materi, rapor QR, dan bantuan.
                    </p>
                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                        <a href="{{ route('student.dashboard') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Ringkasan Siswa</a>
                        <a href="{{ route('student.sessions') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Jadwal &amp; Sesi</a>
                        <a href="{{ route('student.invoices') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Tagihan Saya</a>
                        <a href="{{ route('student.materials') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Materi &amp; Rapor QR</a>
                        <a href="{{ route('student.tracking') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Lacak Mentor</a>
                        <a href="{{ route('student.complaints') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Keluhan &amp; Bantuan</a>
                    </div>
                </div>
            </section>

            @if ($isMentor)
                <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                    <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
                    <div class="p-6">
                        <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Portal Mentor</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                            Kelola dokumen profil, jadwal mengajar, cabang mandiri, rapor QR, dan pencairan honor.
                        </p>
                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            <a href="{{ route('mentor.dashboard') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Ringkasan Mentor</a>
                            <a href="{{ route('mentor.profile') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Profil &amp; Dokumen</a>
                            <a href="{{ route('mentor.sessions') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Jadwal &amp; Sesi</a>
                            <a href="{{ route('mentor.branch') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Cabang Mandiri</a>
                            <a href="{{ route('mentor.reports') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Rapor QR Siswa</a>
                            <a href="{{ route('mentor.payouts') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Pencairan Honor</a>
                        </div>
                    </div>
                </section>
            @else
                <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                    <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
                    <div class="p-6">
                        <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">Akses Cepat Lainnya</h2>
                        <p class="mt-1 text-sm leading-relaxed text-ink-slate/70">
                            Cek jadwal cabang terbaru, baca artikel pendidikan, atau daftar sebagai mitra afiliator.
                        </p>
                        <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                            <a href="{{ route('booking.create') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Pesan Kelas Baru</a>
                            <a href="{{ route('branches.index') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Cabang &amp; Jadwal</a>
                            <a href="{{ route('blog.index') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Blog &amp; Artikel</a>
                            <a href="{{ route('student.affiliate') }}" class="rounded-xl border border-muted-border bg-lavender-gray/60 px-3.5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet" wire:navigate>Program Afiliator</a>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts::app>
