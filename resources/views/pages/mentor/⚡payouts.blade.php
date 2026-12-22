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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Pencairan Honor & Komisi Cabang') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Pantau status pencairan honor mengajar dan komisi cabang mandiri yang diproses Admin Pusat.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @php($prof = $this->profile)

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Riwayat pencairan hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</flux:callout.text>
        </flux:callout>
        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Buka Profil Mentor') }}
            </flux:button>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Menunggu Transfer (Pending)') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums">
                    Rp {{ number_format($this->totals['pending'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Ditahan (Held)') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-amber-700 dark:text-amber-400">
                    Rp {{ number_format($this->totals['held'], 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Sudah Dibayar (Paid)') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                    Rp {{ number_format($this->totals['paid'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Pencairan') }}</flux:heading>

            @if ($this->payouts->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada data pencairan honor atau komisi cabang.') }}
                </flux:text>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Jenis') }}</th>
                                <th class="py-2 pe-4">{{ __('Nominal') }}</th>
                                <th class="py-2 pe-4">{{ __('Status') }}</th>
                                <th class="py-2 pe-4">{{ __('Alasan Hold') }}</th>
                                <th class="py-2">{{ __('Dibayar Pada') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($this->payouts as $payout)
                                <tr wire:key="mentor-payout-{{ $payout->id }}">
                                    <td class="py-2.5 pe-4 font-medium">
                                        {{ $payout->payout_type === 'branch_commission' ? __('Komisi Cabang') : __('Honor Mengajar') }}
                                    </td>
                                    <td class="py-2.5 pe-4 font-semibold tabular-nums">
                                        Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 pe-4">
                                        <flux:badge size="sm" :color="match ($payout->status) {
                                            'paid' => 'green',
                                            'held' => 'red',
                                            default => 'amber',
                                        }">
                                            {{ match ($payout->status) {
                                                'paid' => 'Dibayar',
                                                'held' => 'Ditahan',
                                                default => 'Menunggu',
                                            } }}
                                        </flux:badge>
                                    </td>
                                    <td class="py-2.5 pe-4 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $payout->hold_reason ?: '-' }}
                                    </td>
                                    <td class="py-2.5 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $payout->paid_at !== null ? $payout->paid_at->format('d M Y, H:i') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
