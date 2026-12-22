<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PaymentSettlementService;
use App\Services\XenditService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('Pembayaran Tagihan')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public Invoice $invoice;

    public bool $canViewPrivateAddress = false;

    public string $activeMethod = 'xendit';

    public ?TemporaryUploadedFile $proofFile = null;

    public string $claimedAmount = '';

    public ?string $xenditError = null;

    public ?string $manualSuccess = null;

    public ?string $manualError = null;

    public function mount(Invoice $invoice): void
    {
        Gate::authorize('view', $invoice);

        $this->invoice = $invoice->load([
            'order.package',
            'order.branch',
            'order.branchClass',
            'order.mentor.user',
            'order.latestInvoice',
        ]);

        $this->canViewPrivateAddress = $this->invoice->order !== null
            && Gate::allows('viewPrivateAddress', $this->invoice->order);

        if ($this->hasUnderpaidHistory || $this->hasPendingManualProof) {
            $this->activeMethod = 'manual_transfer';
        }

        $this->claimedAmount = number_format($this->remainingAmount, 2, '.', '');
    }

    #[Computed]
    public function verifiedSum(): float
    {
        return app(PaymentSettlementService::class)->verifiedAmountSum($this->invoice);
    }

    #[Computed]
    public function remainingAmount(): float
    {
        return app(PaymentSettlementService::class)->remainingAmount($this->invoice);
    }

    #[Computed]
    public function hasUnderpaidHistory(): bool
    {
        return app(PaymentSettlementService::class)->hasUnderpaidManualHistory($this->invoice);
    }

    #[Computed]
    public function hasPendingManualProof(): bool
    {
        return app(PaymentSettlementService::class)->hasPendingManualProof($this->invoice);
    }

    #[Computed]
    public function isXenditDisabled(): bool
    {
        return $this->invoice->status !== InvoiceStatus::Pending
            || $this->invoice->deadline_paused_at !== null
            || $this->invoice->payment_deadline_at->isPast()
            || $this->hasUnderpaidHistory
            || $this->hasPendingManualProof;
    }

    #[Computed]
    public function canUploadManualProof(): bool
    {
        return $this->invoice->status === InvoiceStatus::Pending
            && $this->invoice->deadline_paused_at === null
            && $this->invoice->payment_deadline_at->isFuture()
            && $this->remainingAmount > 0;
    }

    #[Computed]
    public function centralBankAccount(): string
    {
        $value = Setting::query()->where('key', 'central_bank_account')->value('value');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @return Collection<int, ManualTransferProof>
     */
    #[Computed]
    public function proofHistory(): Collection
    {
        return ManualTransferProof::query()
            ->where('invoice_id', $this->invoice->id)
            ->latest('id')
            ->get();
    }

    public function switchMethod(string $method): void
    {
        if (! in_array($method, ['xendit', 'manual_transfer'], true)) {
            return;
        }

        $this->activeMethod = $method;
        $this->xenditError = null;
        $this->manualError = null;
    }

    public function payWithXendit(XenditService $xenditService): void
    {
        Gate::authorize('view', $this->invoice);

        $this->xenditError = null;
        $this->manualSuccess = null;
        $this->refreshInvoiceState();

        if ($this->hasUnderpaidHistory || $this->hasPendingManualProof) {
            $this->xenditError = 'Tagihan ini sedang atau pernah diproses lewat Transfer Manual. Selesaikan melalui jalur Transfer Manual.';

            return;
        }

        try {
            $payment = $xenditService->createInvoice($this->invoice);
            $invoiceUrl = $payment->provider_payload['invoice_url'] ?? null;

            if (! is_string($invoiceUrl) || $invoiceUrl === '') {
                $this->xenditError = 'Tautan pembayaran Xendit tidak tersedia. Silakan coba lagi.';

                return;
            }

            $this->redirect($invoiceUrl, navigate: false);
        } catch (Throwable $exception) {
            $this->xenditError = $exception->getMessage();
        }
    }

    public function uploadManualProof(PaymentSettlementService $settlementService): void
    {
        Gate::authorize('view', $this->invoice);

        $this->manualError = null;
        $this->manualSuccess = null;
        $this->xenditError = null;

        $this->validate([
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'claimedAmount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ], [
            'proofFile.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'proofFile.mimes' => 'Format bukti transfer harus JPG, PNG, atau PDF.',
            'proofFile.max' => 'Ukuran file bukti transfer maksimal 4 MB.',
            'claimedAmount.required' => 'Nominal yang ditransfer wajib diisi.',
            'claimedAmount.gt' => 'Nominal yang ditransfer harus lebih dari 0.',
        ]);

        $file = $this->proofFile;

        if (! $file instanceof TemporaryUploadedFile) {
            $this->manualError = 'File bukti transfer tidak valid.';

            return;
        }

        $storedPath = $file->store('transfer-proofs', 'local');

        if (! is_string($storedPath) || $storedPath === '') {
            $this->manualError = 'Gagal menyimpan file bukti transfer. Silakan coba lagi.';

            return;
        }

        $claimed = round((float) $this->claimedAmount, 2);

        try {
            DB::transaction(function () use ($storedPath, $claimed, $settlementService): void {
                /** @var Invoice $lockedInvoice */
                $lockedInvoice = Invoice::query()
                    ->lockForUpdate()
                    ->findOrFail($this->invoice->id);

                if ($lockedInvoice->status !== InvoiceStatus::Pending || $lockedInvoice->payment_deadline_at->isPast()) {
                    throw new RuntimeException('Tagihan sudah tidak dapat menerima bukti transfer baru karena status berubah atau batas waktu telah berakhir.');
                }

                $payment = Payment::query()->create([
                    'invoice_id' => $lockedInvoice->id,
                    'student_id' => Auth::id() ?? $lockedInvoice->student_id,
                    'method' => PaymentMethod::ManualTransfer,
                    'amount' => number_format($claimed, 2, '.', ''),
                    'status' => 'pending',
                ]);

                ManualTransferProof::query()->create([
                    'invoice_id' => $lockedInvoice->id,
                    'payment_id' => $payment->id,
                    'proof_path' => $storedPath,
                    'claimed_amount' => number_format($claimed, 2, '.', ''),
                    'status' => 'pending',
                ]);

                $settlementService->pauseDeadlineForProof($lockedInvoice);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            $this->manualError = $exception->getMessage();

            return;
        }

        $this->proofFile = null;
        $this->manualSuccess = 'Bukti transfer berhasil diunggah. Batas waktu ditahan sementara menunggu pemeriksaan Admin Pusat.';
        $this->activeMethod = 'manual_transfer';
        $this->refreshInvoiceState();
        unset($this->proofHistory, $this->verifiedSum, $this->remainingAmount, $this->hasPendingManualProof, $this->hasUnderpaidHistory, $this->canUploadManualProof, $this->isXenditDisabled);
    }

    public function statusLabel(): string
    {
        return match ($this->invoice->status) {
            InvoiceStatus::Pending => 'Menunggu Pembayaran',
            InvoiceStatus::WaitingVerification => 'Menunggu Verifikasi',
            InvoiceStatus::Paid => 'Lunas',
            InvoiceStatus::Expired => 'Kedaluwarsa',
        };
    }

    public function statusColor(): string
    {
        return match ($this->invoice->status) {
            InvoiceStatus::Pending => 'amber',
            InvoiceStatus::WaitingVerification => 'blue',
            InvoiceStatus::Paid => 'green',
            InvoiceStatus::Expired => 'red',
        };
    }

    public function proofStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu Pemeriksaan',
            'approved' => 'Disetujui Lunas',
            'underpaid' => 'Kurang Bayar',
            'rejected' => 'Ditolak',
            default => ucfirst($status),
        };
    }

    public function proofStatusColor(string $status): string
    {
        return match ($status) {
            'pending' => 'amber',
            'approved' => 'green',
            'underpaid' => 'orange',
            'rejected' => 'red',
            default => 'zinc',
        };
    }

    private function refreshInvoiceState(): void
    {
        $this->invoice = $this->invoice->fresh([
            'order.package',
            'order.branch',
            'order.branchClass',
            'order.mentor.user',
            'order.latestInvoice',
        ]) ?? $this->invoice;

        $this->canViewPrivateAddress = $this->invoice->order !== null
            && Gate::allows('viewPrivateAddress', $this->invoice->order);
    }
};
?>

<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl">{{ __('Pembayaran Tagihan') }}</flux:heading>
            <flux:text class="text-zinc-600 dark:text-zinc-400">
                {{ $invoice->invoice_number }}
            </flux:text>
        </div>

        <flux:badge :color="$this->statusColor()" size="lg">
            {{ $this->statusLabel() }}
        </flux:badge>
    </div>

    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Kode Pesanan') }}</dt>
                <dd class="mt-1 font-medium">{{ $invoice->order?->order_code ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Paket') }}</dt>
                <dd class="mt-1 font-medium">{{ $invoice->order?->package?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Jenis & Jenjang') }}</dt>
                <dd class="mt-1 font-medium capitalize">
                    {{ $invoice->order?->class_type ?? '-' }} ({{ $invoice->order?->grade_level ?? '-' }})
                </dd>
            </div>
            <div>
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Batas Pembayaran') }}</dt>
                <dd class="mt-1 font-medium">
                    @if ($invoice->deadline_paused_at !== null)
                        <span class="text-blue-700 dark:text-blue-400">
                            {{ __('Batas waktu ditahan — menunggu pemeriksaan Admin Pusat') }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Paid)
                        <span class="text-emerald-700 dark:text-emerald-400">
                            {{ __('Sudah dibayar pada :date', ['date' => $invoice->paid_at?->format('d M Y, H:i') ?? '-']) }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Expired)
                        <span class="text-red-700 dark:text-red-400">
                            {{ __('Kedaluwarsa pada :date', ['date' => $invoice->expired_at?->format('d M Y, H:i') ?? $invoice->payment_deadline_at->format('d M Y, H:i')]) }}
                        </span>
                    @else
                        <span>{{ $invoice->payment_deadline_at->format('d M Y, H:i') }}</span>
                        <span
                            x-data="{
                                deadline: @js($invoice->payment_deadline_at->toIso8601String()),
                                remaining: '',
                                timer: null,
                                update() {
                                    const diff = Math.floor((new Date(this.deadline).getTime() - Date.now()) / 1000);
                                    if (diff <= 0) {
                                        this.remaining = 'Waktu habis';
                                        if (this.timer) clearInterval(this.timer);
                                        return;
                                    }
                                    const h = Math.floor(diff / 3600);
                                    const m = Math.floor((diff % 3600) / 60);
                                    const s = diff % 60;
                                    this.remaining = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                                },
                                init() {
                                    this.update();
                                    this.timer = setInterval(() => this.update(), 1000);
                                }
                            }"
                            x-text="remaining ? '(' + remaining + ')' : ''"
                            class="ms-2 text-xs font-semibold tabular-nums text-amber-700 dark:text-amber-400"
                        ></span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Total Tagihan') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">
                    Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                </dd>
            </div>

            @if ($this->hasUnderpaidHistory || $this->verifiedSum > 0)
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Sisa yang Harus Dibayar') }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-amber-700 dark:text-amber-400">
                        Rp {{ number_format($this->remainingAmount, 0, ',', '.') }}
                    </dd>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Terverifikasi sebelumnya: Rp :amount', ['amount' => number_format($this->verifiedSum, 0, ',', '.')]) }}
                    </p>
                </div>
            @endif

            @if ($invoice->order?->class_type === 'privat' && $canViewPrivateAddress && filled($invoice->order->student_address))
                <div class="border-t border-zinc-200 pt-4 sm:col-span-2 dark:border-zinc-800">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Alamat Belajar Privat') }}</dt>
                    <dd class="mt-1 text-sm">{{ $invoice->order->student_address }}</dd>
                </div>
            @endif
        </dl>
    </div>

    @if ($invoice->status === InvoiceStatus::Paid)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.heading>{{ __('Pembayaran Lunas') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Pesanan Anda sudah aktif. Materi belajar dan akses rapor QR kini terbuka, serta alamat belajar Privat (jika berlaku) telah diteruskan kepada mentor.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($invoice->status === InvoiceStatus::Expired)
        <flux:callout variant="danger" icon="x-circle">
            <flux:callout.heading>{{ __('Tagihan Batal Otomatis') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Batas waktu pembayaran telah berakhir sehingga pesanan ini dibatalkan otomatis dan kursi dilepas. Silakan buat pemesanan ulang untuk melanjutkan.') }}
            </flux:callout.text>
        </flux:callout>

        <div>
            <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                {{ __('Pesan Ulang Kelas') }}
            </flux:button>
        </div>
    @else
        <section class="rounded-xl border border-zinc-200 bg-white p-6 space-y-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="space-y-1">
                <flux:heading size="lg">{{ __('Pilih Metode Pembayaran') }}</flux:heading>
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('Tersedia 2 metode terpisah: Xendit (otomatis) atau Transfer Manual. Tidak ada saldo simpanan atau uang kembali di dalam sistem.') }}
                </flux:text>
            </div>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="tablist" aria-label="{{ __('Metode Pembayaran') }}">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeMethod === 'xendit' ? 'true' : 'false' }}"
                    wire:click="switchMethod('xendit')"
                    @class([
                        'min-h-11 cursor-pointer rounded-lg border px-4 py-3 text-left transition',
                        'border-amber-500 bg-amber-50 dark:border-amber-500 dark:bg-amber-950/30' => $activeMethod === 'xendit',
                        'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500' => $activeMethod !== 'xendit',
                    ])
                >
                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Metode 1: Xendit (Otomatis)') }}</div>
                    <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Konfirmasi otomatis lewat Virtual Account / QRIS / e-Wallet Xendit') }}</div>
                </button>

                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $activeMethod === 'manual_transfer' ? 'true' : 'false' }}"
                    wire:click="switchMethod('manual_transfer')"
                    @class([
                        'min-h-11 cursor-pointer rounded-lg border px-4 py-3 text-left transition',
                        'border-amber-500 bg-amber-50 dark:border-amber-500 dark:bg-amber-950/30' => $activeMethod === 'manual_transfer',
                        'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700 dark:hover:border-zinc-500' => $activeMethod !== 'manual_transfer',
                    ])
                >
                    <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Metode 2: Transfer Manual') }}</div>
                    <div class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Transfer ke rekening pusat lalu unggah bukti untuk diperiksa Admin Pusat') }}</div>
                </button>
            </div>

            @if ($activeMethod === 'xendit')
                <div class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    @if ($this->hasUnderpaidHistory || $this->hasPendingManualProof)
                        <flux:callout variant="warning" icon="exclamation-triangle">
                            <flux:callout.text>
                                {{ __('Jalur Xendit dinonaktifkan karena tagihan ini sedang diperiksa atau memiliki riwayat kurang bayar pada Transfer Manual. Selesaikan sisa tagihan melalui Transfer Manual.') }}
                            </flux:callout.text>
                        </flux:callout>
                    @endif

                    @if ($xenditError !== null)
                        <flux:callout variant="danger" icon="exclamation-triangle">
                            <flux:callout.text>{{ $xenditError }}</flux:callout.text>
                        </flux:callout>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ __('Anda akan diarahkan ke halaman pembayaran aman Xendit sebesar Rp :amount.', ['amount' => number_format((float) $invoice->amount, 0, ',', '.')]) }}
                        </div>
                        <flux:button
                            wire:click="payWithXendit"
                            variant="primary"
                            class="min-h-11 cursor-pointer"
                            :disabled="$this->isXenditDisabled"
                            wire:loading.attr="disabled"
                        >
                            {{ __('Bayar via Xendit') }}
                        </flux:button>
                    </div>
                </div>
            @else
                <div class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                        <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                            {{ __('Rekening Pusat Aqila Persada') }}
                        </div>
                        <div class="mt-1 text-base font-semibold text-zinc-900 dark:text-zinc-100">
                            {{ $this->centralBankAccount !== '' ? $this->centralBankAccount : __('Rekening pusat belum diatur oleh admin.') }}
                        </div>
                    </div>

                    @if ($manualSuccess !== null)
                        <flux:callout variant="success" icon="check-circle">
                            <flux:callout.text>{{ $manualSuccess }}</flux:callout.text>
                        </flux:callout>
                    @endif

                    @if ($manualError !== null)
                        <flux:callout variant="danger" icon="exclamation-triangle">
                            <flux:callout.text>{{ $manualError }}</flux:callout.text>
                        </flux:callout>
                    @endif

                    @if ($invoice->deadline_paused_at !== null)
                        <flux:callout variant="secondary" icon="clock">
                            <flux:callout.text>
                                {{ __('Bukti transfer terakhir sedang diperiksa Admin Pusat. Batas waktu pembayaran ditahan sementara hingga pemeriksaan selesai.') }}
                            </flux:callout.text>
                        </flux:callout>
                    @elseif ($this->canUploadManualProof)
                        <form wire:submit="uploadManualProof" class="space-y-4">
                            <flux:input
                                wire:model="claimedAmount"
                                type="number"
                                step="0.01"
                                min="1"
                                label="{{ __('Nominal yang Ditransfer (Rp)') }}"
                                name="claimed_amount"
                            />
                            @error('claimedAmount')
                                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            <div class="space-y-2">
                                <flux:input
                                    wire:model="proofFile"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    label="{{ __('Unggah Bukti Transfer (JPG, PNG, atau PDF maks. 4 MB)') }}"
                                    name="proof_file"
                                />
                                @error('proofFile')
                                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror

                                @if ($proofFile && $proofFile->isPreviewable())
                                    <div class="pt-2">
                                        <p class="mb-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Pratinjau Bukti Transfer') }}</p>
                                        <img
                                            src="{{ $proofFile->temporaryUrl() }}"
                                            alt="{{ __('Pratinjau bukti transfer') }}"
                                            class="max-h-64 rounded-lg border border-zinc-200 dark:border-zinc-700"
                                        />
                                    </div>
                                @endif
                            </div>

                            <flux:button
                                type="submit"
                                variant="primary"
                                class="min-h-11 cursor-pointer"
                                wire:loading.attr="disabled"
                            >
                                {{ __('Kirim Bukti Transfer') }}
                            </flux:button>
                        </form>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if ($this->proofHistory->isNotEmpty())
        <section class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Unggahan Bukti Transfer') }}</flux:heading>

            <div class="space-y-3">
                @foreach ($this->proofHistory as $proof)
                    <div
                        wire:key="proof-row-{{ $proof->id }}"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-800"
                    >
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge :color="$this->proofStatusColor($proof->status)" size="sm">
                                    {{ $this->proofStatusLabel($proof->status) }}
                                </flux:badge>
                                <span class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $proof->created_at?->format('d M Y, H:i') }}
                                </span>
                            </div>
                            <div class="text-sm">
                                {{ __('Klaim: Rp :claimed', ['claimed' => number_format((float) $proof->claimed_amount, 0, ',', '.')]) }}
                                @if ($proof->verified_amount !== null)
                                    <span class="ms-2 font-medium text-zinc-900 dark:text-zinc-100">
                                        {{ __('Terverifikasi: Rp :verified', ['verified' => number_format((float) $proof->verified_amount, 0, ',', '.')]) }}
                                    </span>
                                @endif
                            </div>
                            @if (filled($proof->admin_note))
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ __('Catatan Admin: :note', ['note' => $proof->admin_note]) }}
                                </p>
                            @endif
                        </div>

                        <flux:button
                            :href="route('payment.proof.show', $proof)"
                            target="_blank"
                            rel="noopener noreferrer"
                            variant="outline"
                            size="sm"
                        >
                            {{ __('Lihat Bukti') }}
                        </flux:button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="flex flex-wrap gap-3">
        <flux:button :href="route('booking.create')" variant="outline" wire:navigate>
            {{ __('Kembali ke Pemesanan') }}
        </flux:button>
        <flux:button :href="route('dashboard')" variant="ghost" wire:navigate>
            {{ __('Ke Dashboard') }}
        </flux:button>
    </div>
</div>
