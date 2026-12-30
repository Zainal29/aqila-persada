<?php

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\User;
use App\Services\StudentOperationsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Program Afiliator')] #[Layout('layouts::public')] class extends Component
{
    use WithPagination;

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
            $this->bankName = (string) ($affiliate->bank_name ?? '');
            $this->bankAccountNumber = (string) ($affiliate->bank_account_number ?? '');
            $this->bankAccountName = (string) ($affiliate->bank_account_name ?? '');
        }
    }

    #[Computed]
    public function isAffiliateOnly(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ! $user->isBlocked()
            && ! $user->isAdminStaff()
            && $user->isAffiliateOnly();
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
     * @return LengthAwarePaginator<int, AffiliateCommission>|null
     */
    #[Computed]
    public function commissions(): ?LengthAwarePaginator
    {
        $affiliate = $this->affiliate;
        if (! $affiliate instanceof Affiliate) {
            return null;
        }

        return AffiliateCommission::query()
            ->with('order')
            ->where('affiliate_id', $affiliate->id)
            ->latest('id')
            ->paginate(15);
    }

    /**
     * @return array{pending: float, eligible: float, paid: float}
     */
    #[Computed]
    public function commissionTotals(): array
    {
        $affiliate = $this->affiliate;
        if (! $affiliate instanceof Affiliate) {
            return [
                'pending' => 0.0,
                'eligible' => 0.0,
                'paid' => 0.0,
            ];
        }

        $rows = AffiliateCommission::query()
            ->where('affiliate_id', $affiliate->id)
            ->whereIn('status', ['pending', 'eligible', 'paid'])
            ->selectRaw('status, COALESCE(SUM(commission_amount), 0) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'pending' => round((float) ($rows->get('pending') ?? 0), 2),
            'eligible' => round((float) ($rows->get('eligible') ?? 0), 2),
            'paid' => round((float) ($rows->get('paid') ?? 0), 2),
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
        $this->resetPage();
        unset($this->affiliate, $this->commissions, $this->commissionTotals, $this->isAffiliateOnly);
    }
};
?>

<div class="space-y-6">
    <x-portal.hero
        :eyebrow="$this->isAffiliateOnly ? __('Portal Afiliator') : __('Portal Siswa')"
        :title="__('Program Afiliator')"
        :description="__('Bagikan kode referral Anda dan pantau riwayat komisi dari pesanan yang sudah lunas.')"
    />

    <x-student-nav />

    @if (session('warning'))
        <x-portal.alert variant="warning">
            {{ session('warning') }}
        </x-portal.alert>
    @endif

    @if ($successMessage !== null)
        <x-portal.alert variant="success">
            {{ $successMessage }}
        </x-portal.alert>
    @endif

    @php
        $aff = $this->affiliate;
    @endphp

    @if ($aff !== null && $aff->status === 'pending')
        <x-portal.alert variant="warning" :title="__('Menunggu Pemeriksaan Admin Pusat')">
            {{ __('Pengajuan afiliator Anda dengan rekening :bank (:number a.n. :name) sedang diperiksa.', ['bank' => $aff->bank_name, 'number' => $aff->bank_account_number, 'name' => $aff->bank_account_name]) }}
        </x-portal.alert>
    @elseif ($aff !== null && $aff->status === 'blocked')
        <x-portal.alert variant="danger" :title="__('Akun Afiliator Diblokir')">
            {{ __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
        </x-portal.alert>
    @elseif ($aff !== null && $aff->status === 'approved')
        @php
            $bookingLink = route('booking.create', ['ref' => $aff->referral_code]);
            $commissions = $this->commissions;
        @endphp

        <x-portal.card :title="__('Kode Referral Anda')" icon="share" accent="violet">
            <x-slot:actions>
                <x-portal.status-badge :label="__('Disetujui')" tone="success" />
            </x-slot:actions>

            <div
                x-data="{
                    code: @js($aff->referral_code),
                    link: @js($bookingLink),
                    copied: null,
                    copyNotice: '',
                    canShare: typeof navigator.share === 'function',
                    _timer: null, destroy() { clearTimeout(this._timer); },
                    copyText(value, key, label) {
                        clearTimeout(this._timer);
                        if (!navigator.clipboard?.writeText) {
                            this.copied = null;
                            this.copyNotice = 'Clipboard tidak tersedia. Silakan salin secara manual.';
                            return;
                        }
                        navigator.clipboard.writeText(value).then(() => {
                            this.copied = key;
                            this.copyNotice = label + ' berhasil disalin.';
                            this._timer = setTimeout(() => {
                                this.copied = null;
                                this.copyNotice = '';
                            }, 2000);
                        }).catch(() => {
                            this.copied = null;
                            this.copyNotice = 'Gagal menyalin ' + label.toLowerCase() + '. Silakan salin secara manual.';
                        });
                    },
                    shareLink() {
                        if (!this.canShare) {
                            this.copyText(this.link, 'link', 'Tautan pemesanan');
                            return;
                        }
                        navigator.share({
                            title: 'Daftar Bimbel Aqila Persada',
                            text: 'Gunakan kode referral ' + this.code + ' saat mendaftar di Bimbel Aqila Persada.',
                            url: this.link,
                        }).catch(() => {});
                    },
                }"
                class="space-y-4"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex rounded-xl border border-aqila-purple/25 bg-soft-lavender/60 px-5 py-3 text-2xl font-extrabold tracking-wider text-deep-violet">
                        {{ $aff->referral_code }}
                    </div>

                    <button
                        type="button"
                        @click="copyText(code, 'code', 'Kode referral')"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/30 bg-white px-4 py-2 text-sm font-bold text-deep-violet transition hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-10"
                    >
                        <span x-show="copied !== 'code'" class="inline-flex items-center gap-1.5">
                            <x-portal.icon name="copy" size="size-4" />
                            {{ __('Salin Kode') }}
                        </span>
                        <span x-show="copied === 'code'" x-cloak class="inline-flex items-center gap-1.5 text-persada-green-ink">
                            <x-portal.icon name="check" size="size-4" />
                            {{ __('Tersalin') }}
                        </span>
                    </button>
                </div>

                <div class="space-y-2 rounded-xl border border-muted-border bg-lavender-gray/50 p-3.5 text-sm text-ink-slate/80">
                    <p class="font-semibold text-ink-slate">{{ __('Tautan pemesanan:') }}</p>
                    <a
                        href="{{ $bookingLink }}"
                        class="block break-all font-bold text-deep-violet transition hover:text-aqila-purple hover:underline"
                    >
                        {{ $bookingLink }}
                    </a>
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button
                            type="button"
                            @click="copyText(link, 'link', 'Tautan pemesanan')"
                            class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-muted-border bg-white px-3.5 py-1.5 text-xs font-bold text-ink-slate transition hover:bg-soft-lavender hover:text-deep-violet focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9"
                        >
                            <x-portal.icon name="copy" size="size-3.5" />
                            <span x-text="copied === 'link' ? 'Tautan Tersalin' : 'Salin Tautan'"></span>
                        </button>
                        <button
                            type="button"
                            x-show="canShare"
                            x-cloak
                            @click="shareLink()"
                            class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl bg-deep-violet px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9"
                        >
                            <x-portal.icon name="share" size="size-3.5" />
                            {{ __('Bagikan') }}
                        </button>
                    </div>
                </div>

                <p class="sr-only" aria-live="polite" x-text="copyNotice"></p>
            </div>
        </x-portal.card>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-portal.kpi
                :label="__('Komisi Menunggu')"
                :value="'Rp '.number_format($this->commissionTotals['pending'], 0, ',', '.')"
                icon="clock"
                tone="violet"
            />
            <x-portal.kpi
                :label="__('Komisi Siap Cair')"
                :value="'Rp '.number_format($this->commissionTotals['eligible'], 0, ',', '.')"
                icon="wallet"
                tone="warning"
            />
            <x-portal.kpi
                :label="__('Komisi Dibayar')"
                :value="'Rp '.number_format($this->commissionTotals['paid'], 0, ',', '.')"
                icon="check-circle"
                tone="success"
            />
        </div>

        <x-portal.card :title="__('Riwayat Komisi')" icon="receipt" accent="green">
            @if ($commissions === null || $commissions->isEmpty())
                <x-portal.empty-state
                    icon="wallet"
                    :title="__('Belum ada komisi yang tercatat.')"
                    :description="__('Bagikan kode atau tautan referral Anda untuk mulai mendapatkan komisi dari pesanan lunas.')"
                />
            @else
                <div class="space-y-3 md:hidden">
                    @foreach ($commissions as $commission)
                        @php
                            $commissionTone = match ($commission->status) {
                                'paid' => 'success',
                                'eligible' => 'warning',
                                'cancelled' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <div
                            wire:key="student-commission-mobile-{{ $commission->id }}"
                            class="space-y-2.5 rounded-xl border border-muted-border bg-lavender-gray/35 p-4 text-sm"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-ink-slate">{{ $commission->order?->order_code ?? '-' }}</p>
                                    <p class="text-xs text-ink-slate/65">{{ $commission->created_at?->translatedFormat('d M Y') ?? '-' }}</p>
                                </div>
                                <x-portal.status-badge
                                    :label="\App\Support\StatusLabel::commission($commission->status)"
                                    :tone="$commissionTone"
                                />
                            </div>
                            <dl class="grid grid-cols-2 gap-2 border-t border-muted-border/70 pt-2.5 text-xs">
                                <div>
                                    <dt class="text-ink-slate/65">{{ __('Dasar Hitung') }}</dt>
                                    <dd class="mt-0.5 font-semibold whitespace-nowrap tabular-nums text-ink-slate/85">
                                        Rp {{ number_format((float) $commission->base_net_profit, 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div class="text-right">
                                    <dt class="text-ink-slate/65">{{ __('Komisi') }}</dt>
                                    <dd class="mt-0.5 text-sm font-extrabold whitespace-nowrap tabular-nums text-deep-violet">
                                        Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto rounded-xl border border-muted-border md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-bold uppercase tracking-wider text-ink-slate/70">
                            <tr>
                                <th class="px-4 py-3 whitespace-nowrap">{{ __('Tanggal') }}</th>
                                <th class="px-4 py-3 whitespace-nowrap">{{ __('Pesanan') }}</th>
                                <th class="px-4 py-3 whitespace-nowrap">{{ __('Dasar Hitung') }}</th>
                                <th class="px-4 py-3 whitespace-nowrap">{{ __('Komisi') }}</th>
                                <th class="px-4 py-3 whitespace-nowrap">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-muted-border bg-white">
                            @foreach ($commissions as $commission)
                                @php
                                    $commissionTone = match ($commission->status) {
                                        'paid' => 'success',
                                        'eligible' => 'warning',
                                        'cancelled' => 'danger',
                                        default => 'neutral',
                                    };
                                @endphp
                                <tr wire:key="student-commission-{{ $commission->id }}" class="transition hover:bg-lavender-gray/35">
                                    <td class="px-4 py-3 whitespace-nowrap text-ink-slate/75">{{ $commission->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                                    <td class="px-4 py-3 font-bold whitespace-nowrap text-ink-slate">{{ $commission->order?->order_code ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap tabular-nums text-ink-slate/80">Rp {{ number_format((float) $commission->base_net_profit, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 font-bold whitespace-nowrap tabular-nums text-deep-violet">Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-portal.status-badge
                                            :label="\App\Support\StatusLabel::commission($commission->status)"
                                            :tone="$commissionTone"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($commissions->hasPages())
                    <div class="pt-4">
                        {{ $commissions->links() }}
                    </div>
                @endif
            @endif
        </x-portal.card>
    @else
        @if ($aff !== null && $aff->status === 'rejected')
            <x-portal.alert variant="danger" :title="__('Pengajuan Sebelumnya Ditolak')">
                {{ $aff->rejection_reason ?: __('Silakan perbarui data rekening Anda dan ajukan ulang.') }}
            </x-portal.alert>
        @endif

        <x-portal.card
            :title="$aff !== null && $aff->status === 'rejected' ? __('Ajukan Ulang Afiliator') : __('Formulir Pendaftaran Afiliator')"
            icon="id-card"
            accent="violet"
            class="max-w-xl"
        >
            <form wire:submit="submit" class="space-y-4">
                <div>
                    <flux:input
                        wire:model="phoneWa"
                        type="tel"
                        autocomplete="tel"
                        label="{{ __('Nomor WhatsApp (Opsional)') }}"
                        name="phone_wa"
                        placeholder="081234567890"
                    />
                    @error('phone_wa') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input
                        wire:model="bankName"
                        label="{{ __('Nama Bank') }}"
                        name="bank_name"
                        placeholder="{{ __('Contoh: BCA / Mandiri / BRI') }}"
                    />
                    @error('bank_name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input
                        wire:model="bankAccountNumber"
                        inputmode="numeric"
                        autocomplete="off"
                        label="{{ __('Nomor Rekening') }}"
                        name="bank_account_number"
                        placeholder="1234567890"
                    />
                    @error('bank_account_number') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input
                        wire:model="bankAccountName"
                        autocomplete="name"
                        label="{{ __('Nama Pemilik Rekening') }}"
                        name="bank_account_name"
                    />
                    @error('bank_account_name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                @error('affiliate')
                    <p role="alert" class="text-sm font-medium text-rose-600">{{ $message }}</p>
                @enderror

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="min-h-11 cursor-pointer"
                >
                    <span wire:loading.remove wire:target="submit">
                        {{ $aff !== null && $aff->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Daftar Afiliator') }}
                    </span>
                    <span wire:loading wire:target="submit">
                        {{ __('Mengirim...') }}
                    </span>
                </flux:button>
            </form>
        </x-portal.card>
    @endif
</div>
