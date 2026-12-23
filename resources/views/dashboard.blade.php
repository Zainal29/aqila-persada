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
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="space-y-1">
                <flux:heading size="xl">Halo, {{ $user->name }}</flux:heading>
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                    Pilih area kerja yang kamu butuhkan untuk mengelola kelas, jadwal, tagihan, atau operasional.
                </flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                    {{ __('Pesan Kelas') }}
                </flux:button>
                <flux:button :href="route('student.dashboard')" variant="filled" wire:navigate>
                    {{ __('Area Siswa') }}
                </flux:button>
                @if ($isMentor)
                    <flux:button :href="route('mentor.dashboard')" variant="filled" wire:navigate>
                        {{ __('Portal Mentor') }}
                    </flux:button>
                @endif
                @if ($isAdmin)
                    <flux:button :href="url('/admin')" variant="filled">
                        {{ __('Panel Admin') }}
                    </flux:button>
                @endif
            </div>
        </div>

        @if ($user->isBlocked())
            <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-200">
                <p class="font-semibold">Akun ini sedang diblokir.</p>
                @if (filled($user->blocked_reason))
                    <p class="mt-1">Alasan: {{ $user->blocked_reason }}</p>
                @endif
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Total Pesanan</p>
                <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $orderCount }}</p>
                <a href="{{ route('student.sessions') }}" class="mt-3 inline-flex text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                    Lihat jadwal &amp; sesi &rarr;
                </a>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Total Tagihan</p>
                <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $invoiceCount }}</p>
                <a href="{{ route('student.invoices') }}" class="mt-3 inline-flex text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                    Kelola tagihan &rarr;
                </a>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Status Tambahan</p>
                <div class="mt-2 space-y-1 text-sm text-zinc-700 dark:text-zinc-300">
                    @if ($isAdmin)
                        <p class="font-semibold text-amber-700 dark:text-amber-300">Akses Admin Pusat Aktif</p>
                    @endif
                    @if ($isMentor)
                        <p>Mentor: <span class="font-semibold text-zinc-900 dark:text-white">{{ $mentorStatusLabel }}</span></p>
                    @endif
                    @if ($isAffiliate)
                        <p>Program Afiliator: <span class="font-semibold text-zinc-900 dark:text-white">Terdaftar</span></p>
                    @endif
                    @if (! $isAdmin && ! $isMentor && ! $isAffiliate)
                        <p class="font-semibold text-zinc-900 dark:text-white">Akun Siswa</p>
                    @endif
                </div>
                <a href="{{ route('student.affiliate') }}" class="mt-3 inline-flex text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                    Buka program afiliator &rarr;
                </a>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:heading size="lg">Area Siswa</flux:heading>
                <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Akses cepat buat memantau sesi belajar, tagihan, materi, rapor QR, dan bantuan.
                </flux:text>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <a href="{{ route('student.dashboard') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Ringkasan Siswa</a>
                    <a href="{{ route('student.sessions') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Jadwal &amp; Sesi</a>
                    <a href="{{ route('student.invoices') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Tagihan Saya</a>
                    <a href="{{ route('student.materials') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Materi &amp; Rapor QR</a>
                    <a href="{{ route('student.tracking') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Lacak Mentor</a>
                    <a href="{{ route('student.complaints') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Keluhan &amp; Bantuan</a>
                </div>
            </section>

            @if ($isMentor)
                <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg">Portal Mentor</flux:heading>
                    <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        Kelola dokumen profil, jadwal mengajar, cabang mandiri, rapor QR, dan pencairan honor.
                    </flux:text>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <a href="{{ route('mentor.dashboard') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Ringkasan Mentor</a>
                        <a href="{{ route('mentor.profile') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Profil &amp; Dokumen</a>
                        <a href="{{ route('mentor.sessions') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Jadwal &amp; Sesi</a>
                        <a href="{{ route('mentor.branch') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Cabang Mandiri</a>
                        <a href="{{ route('mentor.reports') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Rapor QR Siswa</a>
                        <a href="{{ route('mentor.payouts') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Pencairan Honor</a>
                    </div>
                </section>
            @else
                <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:heading size="lg">Akses Cepat Lainnya</flux:heading>
                    <flux:text class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        Cek jadwal cabang terbaru, baca artikel pendidikan, atau daftar sebagai mitra afiliator.
                    </flux:text>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <a href="{{ route('booking.create') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Pesan Kelas Baru</a>
                        <a href="{{ route('branches.index') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Cabang &amp; Jadwal</a>
                        <a href="{{ route('blog.index') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Blog &amp; Artikel</a>
                        <a href="{{ route('student.affiliate') }}" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-100 dark:hover:bg-zinc-800" wire:navigate>Program Afiliator</a>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts::app>
