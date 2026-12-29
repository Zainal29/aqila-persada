<?php

use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pencairan Honor Mentor')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, MentorPayout>
     */
    #[Computed]
    public function payouts(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        return MentorPayout::query()
            ->where('mentor_id', $profile->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return array{pending: float, held: float, paid: float}
     */
    #[Computed]
    public function totals(): array
    {
        $payouts = $this->payouts;

        return [
            'pending' => round((float) $payouts->where('status', 'pending')->sum('amount'), 2),
            'held' => round((float) $payouts->where('status', 'held')->sum('amount'), 2),
            'paid' => round((float) $payouts->where('status', 'paid')->sum('amount'), 2),
        ];
    }
};
?>

<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-deep-violet px-6 py-7 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="relative max-w-2xl space-y-2">
            <p class="text-xs font-semibold text-light-mint">
                Portal Mentor
            </p>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Pencairan Honor & Komisi Cabang') }}
            </h1>
            <p class="max-w-prose text-sm leading-relaxed text-white/90">
                {{ __('Pantau status pencairan honor mengajar dan komisi cabang mandiri yang diproses Admin Pusat.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $prof = $this->profile;
    @endphp

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <x-portal.alert variant="warning" title="{{ __('Akses Terkunci') }}">
                {{ __('Riwayat pencairan hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}
            </x-portal.alert>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-amber-800">
                    {{ __('Menunggu Transfer') }}
                </span>
                <div class="mt-2 text-2xl font-extrabold tabular-nums text-amber-700">
                    Rp {{ number_format($this->totals['pending'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-rose-800">
                    {{ __('Ditahan') }}
                </span>
                <div class="mt-2 text-2xl font-extrabold tabular-nums text-rose-700">
                    Rp {{ number_format($this->totals['held'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-persada-green-ink">
                    {{ __('Sudah Dibayar') }}
                </span>
                <div class="mt-2 text-2xl font-extrabold tabular-nums text-persada-green-ink">
                    Rp {{ number_format($this->totals['paid'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Riwayat Pencairan') }}</h2>

                @if ($this->payouts->isEmpty())
                    <x-portal.empty-state
                        icon="wallet"
                        title="{{ __('Belum ada data pencairan') }}"
                        description="{{ __('Honor mengajar dan komisi cabang mandiri akan tercatat di sini setelah diproses Admin Pusat.') }}"
                    >
                        <a
                            href="{{ route('mentor.sessions') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                        >
                            {{ __('Lihat Jadwal & Sesi') }}
                        </a>
                    </x-portal.empty-state>
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-semibold text-ink-slate/70">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Jenis') }}</th>
                                    <th class="px-4 py-3">{{ __('Nominal') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Alasan Penahanan') }}</th>
                                    <th class="px-4 py-3">{{ __('Dibayar Pada') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-muted-border bg-white">
                                @foreach ($this->payouts as $payout)
                                    <tr wire:key="mentor-payout-{{ $payout->id }}" class="transition duration-150 hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">
                                            {{ $payout->payout_type === 'branch_commission' ? __('Komisi Cabang') : __('Honor Mengajar') }}
                                        </td>
                                        <td class="px-4 py-3 font-extrabold tabular-nums text-ink-slate">
                                            Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <x-portal.status-badge domain="payout" :status="$payout->status" />
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/70">
                                            {{ $payout->hold_reason ?: '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-xs tabular-nums text-ink-slate/70">
                                            {{ $payout->paid_at !== null ? $payout->paid_at->translatedFormat('d M Y, H:i') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
