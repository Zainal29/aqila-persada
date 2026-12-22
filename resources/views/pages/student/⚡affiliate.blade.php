<?php

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\User;
use App\Services\StudentOperationsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Program Afiliator')] #[Layout('layouts::public')] class extends Component
{
    public string $phoneWa = '';

    public string $bankName = '';

    public string $bankAccountNumber = '';

    public string $bankAccountName = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user instanceof User && filled($user->phone_wa)) {
            $this->phoneWa = (string) $user->phone_wa;
        }

        $affiliate = $this->affiliate;
        if ($affiliate instanceof Affiliate && $affiliate->status === 'rejected') {
            $this->bankName = $affiliate->bank_name;
            $this->bankAccountNumber = $affiliate->bank_account_number;
            $this->bankAccountName = $affiliate->bank_account_name;
        }
    }

    #[Computed]
    public function affiliate(): ?Affiliate
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return Affiliate::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, AffiliateCommission>
     */
    #[Computed]
    public function commissions(): Collection
    {
        $affiliate = $this->affiliate;
        if (! $affiliate instanceof Affiliate) {
            return new Collection;
        }

        return AffiliateCommission::query()
            ->with('order')
            ->where('affiliate_id', $affiliate->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return array{pending: float, eligible: float, paid: float}
     */
    #[Computed]
    public function commissionTotals(): array
    {
        $commissions = $this->commissions;

        return [
            'pending' => round((float) $commissions->where('status', 'pending')->sum('commission_amount'), 2),
            'eligible' => round((float) $commissions->where('status', 'eligible')->sum('commission_amount'), 2),
            'paid' => round((float) $commissions->where('status', 'paid')->sum('commission_amount'), 2),
        ];
    }

    public function submit(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $service->applyAffiliate($user, [
                'phone_wa' => $this->phoneWa,
                'bank_name' => $this->bankName,
                'bank_account_number' => $this->bankAccountNumber,
                'bank_account_name' => $this->bankAccountName,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->successMessage = 'Pendaftaran afiliator berhasil dikirim dan sedang menunggu pemeriksaan Admin Pusat.';
        unset($this->affiliate, $this->commissions, $this->commissionTotals);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Program Afiliator') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Bagikan kode referral Anda dan pantau riwayat komisi dari pesanan yang sudah lunas.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @php($aff = $this->affiliate)

    @if ($aff !== null && $aff->status === 'pending')
        <flux:callout variant="warning" icon="clock">
            <flux:callout.heading>{{ __('Menunggu Pemeriksaan Admin Pusat') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Pengajuan afiliator Anda dengan rekening :bank (:number a.n. :name) sedang diperiksa.', ['bank' => $aff->bank_name, 'number' => $aff->bank_account_number, 'name' => $aff->bank_account_name]) }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($aff !== null && $aff->status === 'blocked')
        <flux:callout variant="danger" icon="no-symbol">
            <flux:callout.heading>{{ __('Akun Afiliator Diblokir') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($aff !== null && $aff->status === 'approved')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Kode Referral Anda') }}</flux:heading>
                <flux:badge color="green">{{ __('Disetujui') }}</flux:badge>
            </div>
            <div class="text-2xl font-bold tracking-wider">{{ $aff->referral_code }}</div>
            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Tautan pemesanan: ') }}
                <a href="{{ route('booking.create', ['ref' => $aff->referral_code]) }}" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ route('booking.create', ['ref' => $aff->referral_code]) }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Pending') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums">Rp {{ number_format($this->commissionTotals['pending'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Siap Cair (Eligible)') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-amber-700 dark:text-amber-400">Rp {{ number_format($this->commissionTotals['eligible'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Dibayar') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">Rp {{ number_format($this->commissionTotals['paid'], 0, ',', '.') }}</div>
            </div>
        </div>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Komisi') }}</flux:heading>

            @if ($this->commissions->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada komisi yang tercatat.') }}
                </flux:text>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Pesanan') }}</th>
                                <th class="py-2 pe-4">{{ __('Dasar Hitung') }}</th>
                                <th class="py-2 pe-4">{{ __('Komisi') }}</th>
                                <th class="py-2">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($this->commissions as $commission)
                                <tr wire:key="student-commission-{{ $commission->id }}">
                                    <td class="py-2.5 pe-4 font-medium">{{ $commission->order?->order_code ?? '-' }}</td>
                                    <td class="py-2.5 pe-4 tabular-nums">Rp {{ number_format((float) $commission->base_net_profit, 0, ',', '.') }}</td>
                                    <td class="py-2.5 pe-4 font-semibold tabular-nums">Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}</td>
                                    <td class="py-2.5">
                                        <flux:badge size="sm" :color="match ($commission->status) {
                                            'paid' => 'green',
                                            'eligible' => 'amber',
                                            'cancelled' => 'red',
                                            default => 'zinc',
                                        }">
                                            {{ ucfirst($commission->status) }}
                                        </flux:badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @else
        @if ($aff !== null && $aff->status === 'rejected')
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>{{ __('Pengajuan Sebelumnya Ditolak') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $aff->rejection_reason ?: __('Silakan perbarui data rekening Anda dan ajukan ulang.') }}
                </flux:callout.text>
            </flux:callout>
        @endif

        <section class="max-w-xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">
                {{ $aff !== null && $aff->status === 'rejected' ? __('Ajukan Ulang Afiliator') : __('Formulir Pendaftaran Afiliator') }}
            </flux:heading>

            <form wire:submit="submit" class="space-y-4">
                <div>
                    <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                    @error('phone_wa') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankName" label="{{ __('Nama Bank') }}" name="bank_name" placeholder="{{ __('Contoh: BCA / Mandiri / BRI') }}" />
                    @error('bank_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankAccountNumber" label="{{ __('Nomor Rekening') }}" name="bank_account_number" placeholder="1234567890" />
                    @error('bank_account_number') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankAccountName" label="{{ __('Nama Pemilik Rekening') }}" name="bank_account_name" />
                    @error('bank_account_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                @error('affiliate')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    {{ $aff !== null && $aff->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Daftar Afiliator') }}
                </flux:button>
            </form>
        </section>
    @endif
</div>
