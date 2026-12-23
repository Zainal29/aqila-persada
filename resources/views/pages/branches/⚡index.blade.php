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
        <meta name="description" content="Daftar cabang resmi Aqila Persada beserta jadwal kelas reguler yang sudah disetujui dan sisa kursi tersedia.">
    @endpush

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-2">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white">Cabang &amp; Jadwal Kelas</h1>
            <p class="text-sm text-zinc-600 sm:text-base dark:text-zinc-400">Hanya menampilkan cabang dan jadwal kelas reguler yang telah disetujui pusat.</p>
        </div>
        <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-zinc-950 transition hover:bg-amber-400" wire:navigate>
            Pesan Kelas
        </a>
    </div>

    @if ($this->branches->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 bg-white p-10 text-center text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
            Belum ada cabang aktif yang tersedia saat ini.
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($this->branches as $branch)
                <article class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-semibold text-zinc-900 dark:text-white">{{ $branch->name }}</h2>
                                @if ($branch->is_central)
                                    <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                        Cabang Pusat
                                    </span>
                                @endif
                                @if ($branch->purple_verified_at !== null)
                                    <span class="rounded-full bg-purple-500/15 px-2.5 py-0.5 text-xs font-medium text-purple-700 dark:text-purple-300">
                                        Terverifikasi Ungu
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-zinc-600 dark:text-zinc-300">{{ $branch->address }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                Kapasitas ruangan: {{ $branch->capacity }} siswa
                                @if (filled($branch->schedule_note))
                                    &middot; {{ $branch->schedule_note }}
                                @endif
                            </p>
                        </div>

                        <div class="space-y-2 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                            <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Jadwal Kelas Aktif</p>
                            @if ($branch->classes->isEmpty())
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">Belum ada kelas reguler yang dibuka pada cabang ini.</p>
                            @else
                                <ul class="space-y-2">
                                    @foreach ($branch->classes as $branchClass)
                                        @php($remainingSeats = max(0, $branchClass->seat_capacity - $branchClass->seats_taken))
                                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-100 bg-zinc-50 px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-950/60">
                                            <div>
                                                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $branchClass->title }}</p>
                                                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                                    {{ $branchClass->day_schedule }}
                                                    @if ($branchClass->package !== null)
                                                        &middot; {{ $branchClass->package->name }} ({{ $branchClass->package->grade_level }})
                                                    @endif
                                                </p>
                                            </div>
                                            <span class="rounded-md px-2 py-0.5 text-xs font-medium {{ $remainingSeats > 0 ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                                                {{ $remainingSeats > 0 ? 'Sisa '.$remainingSeats.' kursi' : 'Penuh' }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        <a href="{{ route('booking.create') }}" class="text-sm font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-400" wire:navigate>
                            Daftar di cabang ini &rarr;
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
