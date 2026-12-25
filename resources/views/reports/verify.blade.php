<x-layouts::public :title="__('Verifikasi Rapor QR')">
    <div class="mx-auto max-w-xl space-y-6">
        <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-8 text-white shadow-lg shadow-deep-violet/15 sm:px-8">
            <div class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-light-mint px-3 py-1 text-xs font-extrabold uppercase tracking-wider text-[#2f6e1f]">
                        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                        {{ __('Valid') }}
                    </span>
                    <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                        {{ __('Verifikasi Rapor Resmi') }}
                    </h1>
                    <p class="text-sm leading-relaxed text-white/90">
                        {{ __('Halaman validasi keaslian dokumen rapor belajar Aqila Persada.') }}
                    </p>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="p-6 sm:p-8">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-muted-border/70 bg-lavender-gray p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/60">{{ __('Nama Siswa') }}</dt>
                        <dd class="mt-1 text-base font-extrabold text-ink-slate">{{ $studentName }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border/70 bg-lavender-gray p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/60">{{ __('Jenjang') }}</dt>
                        <dd class="mt-1 text-base font-bold text-deep-violet">{{ $gradeLevel }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border/70 bg-lavender-gray p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/60">{{ __('Tanggal Terbit') }}</dt>
                        <dd class="mt-1 text-sm font-bold text-ink-slate">{{ $issuedAt->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border/70 bg-lavender-gray p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/60">{{ __('Status Pesanan') }}</dt>
                        <dd class="mt-1 text-sm font-bold capitalize text-[#2f6e1f]">{{ str_replace('_', ' ', $orderStatus) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <p class="rounded-2xl border border-aqila-purple/20 bg-soft-lavender/35 px-4 py-3 text-xs leading-relaxed text-ink-slate/75">
            {{ __('Demi menjaga privasi, data kontak, alamat rumah, dan koordinat lokasi siswa tidak ditampilkan pada halaman verifikasi publik ini.') }}
        </p>

        <div class="text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-full border border-muted-border bg-white px-5 py-2 text-sm font-bold text-deep-violet shadow-xs transition hover:border-aqila-purple/40 hover:bg-soft-lavender/40" wire:navigate>
                &larr; Kembali ke Beranda
            </a>
        </div>
    </div>
</x-layouts::public>
