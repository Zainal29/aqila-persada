<?php

use App\Models\Branch;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Cabang & Jadwal')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Branch>
     */
    #[Computed]
    public function branches(): Collection
    {
        return Branch::query()
            ->where('status', 'approved')
            ->with([
                'classes' => fn ($query) => $query
                    ->where('status', 'approved')
                    ->with('package')
                    ->orderBy('title'),
            ])
            ->orderByDesc('is_central')
            ->orderByDesc('purple_verified_at')
            ->orderBy('name')
            ->get();
    }
};
?>

<div class="space-y-8">
    @push('meta')
        @php
            $branchesMetaDescription = 'Daftar cabang resmi Bimbel Aqila Persada beserta jadwal kelas reguler yang sudah disetujui dan sisa kursi tersedia.';
            $branchesCanonicalUrl = route('branches.index');
            $branchesBreadcrumb = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Cabang & Jadwal Kelas', 'item' => $branchesCanonicalUrl],
                ],
            ];
            $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        @endphp
        <meta name="description" content="{{ $branchesMetaDescription }}">
        <link rel="canonical" href="{{ $branchesCanonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="Cabang &amp; Jadwal Kelas - Bimbel Aqila Persada">
        <meta property="og:description" content="{{ $branchesMetaDescription }}">
        <meta property="og:url" content="{{ $branchesCanonicalUrl }}">
        <script type="application/ld+json">{!! json_encode($branchesBreadcrumb, $jsonFlags) !!}</script>
    @endpush

    <section class="aqila-enter hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-9 text-white shadow-lg shadow-deep-violet/15 sm:px-10 sm:py-11">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl space-y-3">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Lokasi Resmi
                </span>
                <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Cabang &amp; Jadwal Kelas</h1>
                <p class="text-sm leading-relaxed text-white/90 sm:text-base">Hanya menampilkan cabang dan jadwal kelas reguler yang telah disetujui pusat.</p>
            </div>
            <a href="{{ route('booking.create') }}" class="group inline-flex items-center justify-center gap-1.5 rounded-full bg-persada-green px-5 py-2.5 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>
                Pesan Kelas
                <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5 motion-reduce:transform-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                </svg>
            </a>
        </div>
    </section>

    @if ($this->branches->isEmpty())
        <div class="rounded-2xl border border-dashed border-muted-border bg-white p-10 text-center text-sm text-ink-slate/70">
            Belum ada cabang aktif yang tersedia saat ini.
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($this->branches as $branch)
                @php
                    $barClass = $branch->purple_verified_at !== null
                        ? 'bg-aqila-purple'
                        : ($branch->is_central ? 'bg-deep-violet' : 'bg-aqila-purple/70');
                @endphp
                <article wire:key="branch-{{ $branch->id }}" style="--enter-i: {{ $loop->index }}" class="aqila-card-lift aqila-enter flex flex-col justify-between overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition duration-200 hover:border-aqila-purple/45 hover:shadow-md">
                    <div class="h-1.5 w-full {{ $barClass }}"></div>

                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="inline-flex items-center gap-1.5">
                                        <h2 class="text-xl font-extrabold text-ink-slate">{{ $branch->name }}</h2>
                                        @if ($branch->purple_verified_at !== null)
                                            <span
                                                class="inline-flex size-6 shrink-0 items-center justify-center text-deep-violet"
                                                title="Terverifikasi Ungu"
                                                aria-label="Terverifikasi Ungu"
                                            >
                                                <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                    <rect x="4.5" y="4.5" width="15" height="15" rx="2.6" fill="#6b2380" />
                                                    <rect x="4.5" y="4.5" width="15" height="15" rx="2.6" transform="rotate(45 12 12)" fill="#6b2380" />
                                                    <path d="M8.3 12.25 10.75 14.7 15.8 9.3" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                    @if ($branch->is_central)
                                        <span class="rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                                            Cabang Pusat
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm leading-relaxed text-ink-slate/80">{{ $branch->address }}</p>
                                <p class="text-xs font-medium text-ink-slate/65">
                                    Kapasitas ruangan: {{ $branch->capacity }} siswa
                                    @if (filled($branch->schedule_note))
                                        &middot; {{ $branch->schedule_note }}
                                    @endif
                                </p>
                            </div>

                            <div class="space-y-2.5 border-t border-muted-border pt-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-deep-violet">Jadwal Kelas Aktif</p>
                                @if ($branch->classes->isEmpty())
                                    <p class="text-sm text-ink-slate/65">Belum ada kelas reguler yang dibuka pada cabang ini.</p>
                                @else
                                    <ul class="space-y-2">
                                        @foreach ($branch->classes as $branchClass)
                                            @php($remainingSeats = max(0, $branchClass->seat_capacity - $branchClass->seats_taken))
                                            <li wire:key="branch-class-{{ $branchClass->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-muted-border/80 bg-lavender-gray px-3.5 py-2.5 text-sm transition duration-200 hover:border-aqila-purple/35 hover:bg-soft-lavender/35">
                                                <div>
                                                    <p class="font-bold text-ink-slate">{{ $branchClass->title }}</p>
                                                    <p class="text-xs text-ink-slate/65">
                                                        {{ $branchClass->day_schedule }}
                                                        @if ($branchClass->package !== null)
                                                            &middot; {{ $branchClass->package->name }} ({{ $branchClass->package->grade_level }})
                                                        @endif
                                                    </p>
                                                </div>
                                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $remainingSeats > 0 ? 'bg-light-mint text-[#2f6e1f]' : 'border border-rose-200 bg-rose-50 text-rose-700' }}">
                                                    {{ $remainingSeats > 0 ? 'Sisa '.$remainingSeats.' kursi' : 'Penuh' }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>

                        <div class="mt-5 border-t border-muted-border pt-4">
                            <a href="{{ route('booking.create') }}" class="group inline-flex items-center gap-1.5 text-sm font-bold text-deep-violet transition hover:text-aqila-purple" wire:navigate>
                                <span>Daftar di cabang ini</span>
                                <span aria-hidden="true" class="inline-block transition-transform duration-200 group-hover:translate-x-1 motion-reduce:transform-none">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
