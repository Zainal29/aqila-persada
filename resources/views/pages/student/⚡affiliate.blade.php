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
    @php
        $affPageUser = auth()->user();
        $isAffiliateOnlyPage = $affPageUser instanceof \App\Models\User
            && $affPageUser->hasRole('afiliator')
            && ! $affPageUser->hasRole('siswa')
            && ! $affPageUser->studentOrders()->exists();
    @endphp
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                {{ $isAffiliateOnlyPage ? __('Portal Afiliator') : __('Portal Siswa') }}
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Program Afiliator') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Bagikan kode referral Anda dan pantau riwayat komisi dari pesanan yang sudah lunas.') }}
            </p>
        </div>
    </section>

    <x-student-nav />

    @if (session('warning'))
        <div class="flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-semibold text-amber-900 shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <p>{{ session('warning') }}</p>
        </div>
    @endif

    @if ($successMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    @php
        $aff = $this->affiliate;
    @endphp

    @if ($aff !== null && $aff->status === 'pending')
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-extrabold text-amber-950">{{ __('Menunggu Pemeriksaan Admin Pusat') }}</h2>
                    <p class="text-sm leading-relaxed text-amber-900">
                        {{ __('Pengajuan afiliator Anda dengan rekening :bank (:number a.n. :name) sedang diperiksa.', ['bank' => $aff->bank_name, 'number' => $aff->bank_account_number, 'name' => $aff->bank_account_name]) }}
                    </p>
                </div>
            </div>
        </div>
    @elseif ($aff !== null && $aff->status === 'blocked')
        <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-extrabold text-rose-950">{{ __('Akun Afiliator Diblokir') }}</h2>
                    <p class="text-sm leading-relaxed text-rose-800">
                        {{ __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
                    </p>
                </div>
            </div>
        </div>
    @elseif ($aff !== null && $aff->status === 'approved')
        <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Kode Referral Anda') }}</h2>
                    <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-3 py-1 text-xs font-bold text-[#2f6e1f]">
                        {{ __('Disetujui') }}
                    </span>
                </div>
                <div class="inline-flex rounded-xl border border-aqila-purple/25 bg-soft-lavender/60 px-5 py-3 text-2xl font-extrabold tracking-wider text-deep-violet">
                    {{ $aff->referral_code }}
                </div>
                <div class="text-sm text-ink-slate/75">
                    {{ __('Tautan pemesanan: ') }}
                    <a href="{{ route('booking.create', ['ref' => $aff->referral_code]) }}" class="break-all font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
                        {{ route('booking.create', ['ref' => $aff->referral_code]) }}
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full bg-lavender-gray px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-ink-slate/75">
                    {{ __('Komisi Menunggu') }}
                </span>
                <div class="mt-3 text-xl font-extrabold tabular-nums text-ink-slate">Rp {{ number_format($this->commissionTotals['pending'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-amber-800">
                    {{ __('Komisi Siap Cair') }}
                </span>
                <div class="mt-3 text-xl font-extrabold tabular-nums text-amber-700">Rp {{ number_format($this->commissionTotals['eligible'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    {{ __('Komisi Dibayar') }}
                </span>
                <div class="mt-3 text-xl font-extrabold tabular-nums text-[#2f6e1f]">Rp {{ number_format($this->commissionTotals['paid'], 0, ',', '.') }}</div>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Riwayat Komisi') }}</h2>

                @if ($this->commissions->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada komisi yang tercatat.') }}
                    </p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-bold uppercase tracking-wider text-ink-slate/70">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Pesanan') }}</th>
                                    <th class="px-4 py-3">{{ __('Dasar Hitung') }}</th>
                                    <th class="px-4 py-3">{{ __('Komisi') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-muted-border bg-white">
                                @foreach ($this->commissions as $commission)
                                    @php
                                        $commissionBadgeClasses = match ($commission->status) {
                                            'paid' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                            'eligible' => 'border-amber-200 bg-amber-50 text-amber-800',
                                            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-800',
                                            default => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                                        };
                                    @endphp
                                    <tr wire:key="student-commission-{{ $commission->id }}" class="transition hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">{{ $commission->order?->order_code ?? '-' }}</td>
                                        <td class="px-4 py-3 tabular-nums text-ink-slate/80">Rp {{ number_format((float) $commission->base_net_profit, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 font-bold tabular-nums text-deep-violet">Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $commissionBadgeClasses }}">
                                                {{ \App\Support\StatusLabel::commission($commission->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @else
        @if ($aff !== null && $aff->status === 'rejected')
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Pengajuan Sebelumnya Ditolak') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $aff->rejection_reason ?: __('Silakan perbarui data rekening Anda dan ajukan ulang.') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <section class="max-w-xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $aff !== null && $aff->status === 'rejected' ? __('Ajukan Ulang Afiliator') : __('Formulir Pendaftaran Afiliator') }}
                </h2>

                <form wire:submit="submit" class="space-y-4">
                    <div>
                        <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                        @error('phone_wa') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="bankName" label="{{ __('Nama Bank') }}" name="bank_name" placeholder="{{ __('Contoh: BCA / Mandiri / BRI') }}" />
                        @error('bank_name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="bankAccountNumber" label="{{ __('Nomor Rekening') }}" name="bank_account_number" placeholder="1234567890" />
                        @error('bank_account_number') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="bankAccountName" label="{{ __('Nama Pemilik Rekening') }}" name="bank_account_name" />
                        @error('bank_account_name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @error('affiliate')
                        <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                        {{ $aff !== null && $aff->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Daftar Afiliator') }}
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>
