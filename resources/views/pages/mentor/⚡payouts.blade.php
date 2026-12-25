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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Pencairan Honor & Komisi Cabang') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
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
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Akses Terkunci') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Riwayat pencairan hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-amber-800">
                    {{ __('Menunggu Transfer (Pending)') }}
                </span>
                <div class="mt-3 text-2xl font-extrabold tabular-nums text-amber-700">
                    Rp {{ number_format($this->totals['pending'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-rose-800">
                    {{ __('Ditahan (Held)') }}
                </span>
                <div class="mt-3 text-2xl font-extrabold tabular-nums text-rose-700">
                    Rp {{ number_format($this->totals['held'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    {{ __('Sudah Dibayar (Paid)') }}
                </span>
                <div class="mt-3 text-2xl font-extrabold tabular-nums text-[#2f6e1f]">
                    Rp {{ number_format($this->totals['paid'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Riwayat Pencairan') }}</h2>

                @if ($this->payouts->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada data pencairan honor atau komisi cabang.') }}
                    </p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-bold uppercase tracking-wider text-ink-slate/70">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Jenis') }}</th>
                                    <th class="px-4 py-3">{{ __('Nominal') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Alasan Hold') }}</th>
                                    <th class="px-4 py-3">{{ __('Dibayar Pada') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-muted-border bg-white">
                                @foreach ($this->payouts as $payout)
                                    @php
                                        $payoutBadgeClasses = match ($payout->status) {
                                            'paid' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                            'held' => 'border-rose-200 bg-rose-50 text-rose-800',
                                            default => 'border-amber-200 bg-amber-50 text-amber-800',
                                        };
                                    @endphp
                                    <tr wire:key="mentor-payout-{{ $payout->id }}" class="transition hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">
                                            {{ $payout->payout_type === 'branch_commission' ? __('Komisi Cabang') : __('Honor Mengajar') }}
                                        </td>
                                        <td class="px-4 py-3 font-extrabold tabular-nums text-ink-slate">
                                            Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $payoutBadgeClasses }}">
                                                {{ match ($payout->status) {
                                                    'paid' => 'Dibayar',
                                                    'held' => 'Ditahan',
                                                    default => 'Menunggu',
                                                } }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/65">
                                            {{ $payout->hold_reason ?: '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/65">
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
