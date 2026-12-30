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
use Illuminate\Support\Facades\RateLimiter;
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

        $rateLimitKey = 'xendit-create:'.(Auth::id() ?? 'guest').':'.$this->invoice->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->xenditError = "Terlalu banyak permintaan pembayaran. Silakan coba lagi dalam {$seconds} detik.";

            return;
        }
        RateLimiter::hit($rateLimitKey, 60);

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
        $this->refreshInvoiceState();
        unset($this->canUploadManualProof, $this->remainingAmount, $this->hasPendingManualProof, $this->hasUnderpaidHistory, $this->isXenditDisabled);

        if (! $this->canUploadManualProof) {
            $this->manualError = 'Tagihan ini sedang tidak dapat menerima bukti transfer baru.';

            return;
        }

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
                // Urutan lock kanonik: Order -> Invoice -> Payment -> ManualTransferProof.
                $orderId = $this->invoice->order_id;
                \App\Models\Order::query()->lockForUpdate()->find($orderId);

                /** @var Invoice $lockedInvoice */
                $lockedInvoice = Invoice::query()
                    ->lockForUpdate()
                    ->findOrFail($this->invoice->id);

                $uploadCount = ManualTransferProof::query()
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('status', '!=', 'superseded')
                    ->count();

                if ($uploadCount >= 5) {
                    throw new RuntimeException('Batas maksimal unggah bukti transfer (5 kali) untuk tagihan ini telah tercapai. Silakan hubungi Admin Pusat.');
                }

                if (
                    $lockedInvoice->status !== InvoiceStatus::Pending
                    || $lockedInvoice->deadline_paused_at !== null
                    || $lockedInvoice->payment_deadline_at->isPast()
                    || $settlementService->hasPendingManualProof($lockedInvoice)
                    || $settlementService->remainingAmount($lockedInvoice) <= 0
                ) {
                    throw new RuntimeException('Tagihan sudah tidak dapat menerima bukti transfer baru karena status berubah, sedang diverifikasi, atau batas waktu telah berakhir.');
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
            }, 3);
        } catch (RuntimeException $exception) {
            Storage::disk('local')->delete($storedPath);
            $this->manualError = $exception->getMessage();

            return;
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            report($exception);
            $this->manualError = 'Terjadi gangguan saat mengirim bukti transfer. Silakan coba lagi.';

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
            default => \App\Support\StatusLabel::paymentProof($status),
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
@php
    $statusBadgeClasses = match ($this->statusColor()) {
        'amber' => 'border-amber-300 bg-amber-100 text-amber-950 dark:border-amber-600/70 dark:bg-amber-950/90 dark:text-amber-200',
        'blue' => 'border-sky-300 bg-sky-100 text-sky-950 dark:border-sky-600/70 dark:bg-sky-950/90 dark:text-sky-200',
        'green' => 'border-persada-green/50 bg-light-mint text-[#235417] dark:border-emerald-600/70 dark:bg-emerald-950/90 dark:text-emerald-200',
        'red' => 'border-rose-300 bg-rose-100 text-rose-950 dark:border-rose-600/70 dark:bg-rose-950/90 dark:text-rose-200',
        default => 'border-muted-border bg-white text-deep-violet dark:border-muted-border dark:bg-ink-slate dark:text-white',
    };

    $statusDotClasses = match ($this->statusColor()) {
        'amber' => 'bg-amber-500',
        'blue' => 'bg-sky-500',
        'green' => 'bg-persada-green',
        'red' => 'bg-rose-500',
        default => 'bg-deep-violet dark:bg-aqila-purple',
    };
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-ink-slate/65 sm:text-sm">
        <a href="{{ url('/') }}" class="transition hover:text-deep-violet" wire:navigate>{{ __('Beranda') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('booking.create') }}" class="transition hover:text-deep-violet" wire:navigate>{{ __('Pemesanan') }}</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-ink-slate">{{ __('Pembayaran Tagihan') }}</span>
    </nav>

    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl p-6 text-white shadow-lg shadow-deep-violet/15 sm:p-8">
        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div class="space-y-2.5">
                <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-bold tracking-wide {{ $statusBadgeClasses }}">
                    <span class="size-2 rounded-full {{ $statusDotClasses }}"></span>
                    {{ $this->statusLabel() }}
                </span>
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/80">{{ __('Pembayaran Tagihan') }}</p>
                    <h1 class="text-2xl font-extrabold tracking-tight tabular-nums text-white sm:text-3xl">
                        {{ $invoice->invoice_number }}
                    </h1>
                </div>
            </div>

            <div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-4 backdrop-blur-sm">
                <p class="text-xs font-medium text-white/80">{{ __('Total Tagihan') }}</p>
                <p class="mt-1 text-2xl font-extrabold tracking-tight tabular-nums text-white sm:text-3xl">
                    Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                </p>
                @if ($this->hasUnderpaidHistory || $this->verifiedSum > 0)
                    <p class="mt-1 text-xs font-semibold tabular-nums text-light-mint">
                        {{ __('Sisa: Rp :amount', ['amount' => number_format($this->remainingAmount, 0, ',', '.')]) }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-ink-slate">{{ __('Ringkasan Pesanan') }}</h2>

        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Kode Pesanan') }}</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-ink-slate">{{ $invoice->order?->order_code ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Paket') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-slate">{{ $invoice->order?->package?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Jenis & Jenjang') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-slate">
                    {{ \App\Support\StatusLabel::classType($invoice->order?->class_type) }} ({{ $invoice->order?->grade_level ?? '-' }})
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Batas Pembayaran') }}</dt>
                <dd class="mt-1 text-sm font-semibold text-ink-slate">
                    @if ($invoice->deadline_paused_at !== null)
                        <span class="text-sky-800 dark:text-sky-300">
                            {{ __('Batas waktu ditahan — menunggu pemeriksaan Admin Pusat') }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Paid)
                        <span class="text-[#235417] dark:text-emerald-300">
                            {{ __('Sudah dibayar pada :date', ['date' => $invoice->paid_at?->translatedFormat('d M Y, H:i') ?? '-']) }}
                        </span>
                    @elseif ($invoice->status === InvoiceStatus::Expired)
                        <span class="text-rose-700 dark:text-rose-300">
                            {{ __('Kedaluwarsa pada :date', ['date' => $invoice->expired_at?->translatedFormat('d M Y, H:i') ?? $invoice->payment_deadline_at->translatedFormat('d M Y, H:i')]) }}
                        </span>
                    @else
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="tabular-nums">{{ $invoice->payment_deadline_at->translatedFormat('d M Y, H:i') }}</span>
                            <span
                                x-data="{
                                    deadline: @js($invoice->payment_deadline_at->toIso8601String()),
                                    remaining: '',
                                    timer: null,
                                    update() {
                                        const diff = Math.floor((new Date(this.deadline).getTime() - Date.now()) / 1000);
                                        if (diff <= 0) {
                                            this.remaining = 'Waktu habis';
                                            if (this.timer) { clearInterval(this.timer); this.timer = null; }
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
                                    },
                                    destroy() {
                                        if (this.timer) { clearInterval(this.timer); this.timer = null; }
                                    }
                                }"
                                x-show="remaining !== ''"
                                x-text="remaining"
                                class="inline-flex items-center rounded-full border border-amber-300 bg-amber-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/60 dark:text-amber-200"
                            ></span>
                        </div>
                    @endif
                </dd>
            </div>

            @if ($this->hasUnderpaidHistory || $this->verifiedSum > 0)
                <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 sm:col-span-2 dark:border-amber-700/70 dark:bg-amber-950/40">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-amber-900 dark:text-amber-200">{{ __('Sisa yang Harus Dibayar') }}</dt>
                    <dd class="mt-1 text-2xl font-extrabold tabular-nums text-amber-900 dark:text-amber-200">
                        Rp {{ number_format($this->remainingAmount, 0, ',', '.') }}
                    </dd>
                    <p class="mt-0.5 text-xs text-amber-800/80 dark:text-amber-300/90">
                        {{ __('Terverifikasi sebelumnya: Rp :amount', ['amount' => number_format($this->verifiedSum, 0, ',', '.')]) }}
                    </p>
                </div>
            @endif

            @if ($invoice->order?->class_type === 'privat' && $canViewPrivateAddress && filled($invoice->order->student_address))
                <div class="border-t border-muted-border pt-4 sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-slate/60">{{ __('Alamat Belajar Privat') }}</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-ink-slate">{{ $invoice->order->student_address }}</dd>
                </div>
            @endif
        </dl>
    </section>

    @if ($invoice->status === InvoiceStatus::Paid)
        <div role="status" class="flex items-start gap-3 rounded-2xl border border-persada-green/40 bg-light-mint p-5 text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/50 dark:text-emerald-200">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5" />
            </svg>
            <div class="space-y-1">
                <p class="text-sm font-bold">{{ __('Pembayaran Lunas') }}</p>
                <p class="text-sm leading-relaxed opacity-90">
                    {{ __('Pesanan Anda sudah aktif. Materi belajar dan akses rapor QR kini terbuka, serta alamat belajar Privat (jika berlaku) telah diteruskan kepada mentor.') }}
                </p>
            </div>
        </div>
    @elseif ($invoice->status === InvoiceStatus::Expired)
        <div class="space-y-4">
            <div role="alert" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                </svg>
                <div class="space-y-1">
                    <p class="text-sm font-bold">{{ __('Tagihan Batal Otomatis') }}</p>
                    <p class="text-sm leading-relaxed opacity-90">
                        {{ __('Batas waktu pembayaran telah berakhir sehingga pesanan ini dibatalkan otomatis dan kursi dilepas. Silakan buat pemesanan ulang untuk melanjutkan.') }}
                    </p>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('booking.create') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                >
                    {{ __('Pesan Ulang Kelas') }}
                </a>
            </div>
        </div>
    @else
        <section class="space-y-5 rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
            <div class="space-y-1">
                <h2 class="text-lg font-bold text-ink-slate">{{ __('Pilih Metode Pembayaran') }}</h2>
                <p class="text-sm leading-relaxed text-ink-slate/70">
                    {{ __('Tersedia 2 metode terpisah: Xendit (otomatis) atau Transfer Manual. Tidak ada saldo simpanan atau uang kembali di dalam sistem.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="tablist" aria-label="{{ __('Metode Pembayaran') }}">
                <button
                    type="button"
                    role="tab"
                    id="tab-xendit"
                    aria-selected="{{ $activeMethod === 'xendit' ? 'true' : 'false' }}"
                    aria-controls="panel-xendit"
                    wire:click="switchMethod('xendit')"
                    @class([
                        'flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl border p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet',
                        'border-deep-violet bg-soft-lavender/70 ring-1 ring-deep-violet/25 dark:border-aqila-purple dark:bg-soft-lavender' => $activeMethod === 'xendit',
                        'border-muted-border bg-white hover:border-deep-violet/50' => $activeMethod !== 'xendit',
                    ])
                >
                    <span
                        @class([
                            'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                            'border-deep-violet bg-deep-violet text-white dark:border-aqila-purple dark:bg-aqila-purple' => $activeMethod === 'xendit',
                            'border-muted-border bg-white' => $activeMethod !== 'xendit',
                        ])
                        aria-hidden="true"
                    >
                        @if ($activeMethod === 'xendit')
                            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.25a1 1 0 0 1-1.42 0l-3.6-3.625a1 1 0 1 1 1.42-1.409l2.89 2.91 6.49-6.535a1 1 0 0 1 1.414-.005Z" clip-rule="evenodd" />
                            </svg>
                        @endif
                    </span>
                    <span class="space-y-0.5">
                        <span class="block text-sm font-bold text-ink-slate">{{ __('Metode 1: Xendit (Otomatis)') }}</span>
                        <span class="block text-xs leading-relaxed text-ink-slate/70">{{ __('Konfirmasi otomatis lewat Virtual Account / QRIS / e-Wallet Xendit') }}</span>
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    id="tab-manual"
                    aria-selected="{{ $activeMethod === 'manual_transfer' ? 'true' : 'false' }}"
                    aria-controls="panel-manual"
                    wire:click="switchMethod('manual_transfer')"
                    @class([
                        'flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl border p-4 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet',
                        'border-deep-violet bg-soft-lavender/70 ring-1 ring-deep-violet/25 dark:border-aqila-purple dark:bg-soft-lavender' => $activeMethod === 'manual_transfer',
                        'border-muted-border bg-white hover:border-deep-violet/50' => $activeMethod !== 'manual_transfer',
                    ])
                >
                    <span
                        @class([
                            'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                            'border-deep-violet bg-deep-violet text-white dark:border-aqila-purple dark:bg-aqila-purple' => $activeMethod === 'manual_transfer',
                            'border-muted-border bg-white' => $activeMethod !== 'manual_transfer',
                        ])
                        aria-hidden="true"
                    >
                        @if ($activeMethod === 'manual_transfer')
                            <svg class="size-3" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.25a1 1 0 0 1-1.42 0l-3.6-3.625a1 1 0 1 1 1.42-1.409l2.89 2.91 6.49-6.535a1 1 0 0 1 1.414-.005Z" clip-rule="evenodd" />
                            </svg>
                        @endif
                    </span>
                    <span class="space-y-0.5">
                        <span class="block text-sm font-bold text-ink-slate">{{ __('Metode 2: Transfer Manual') }}</span>
                        <span class="block text-xs leading-relaxed text-ink-slate/70">{{ __('Transfer ke rekening pusat lalu unggah bukti untuk diperiksa Admin Pusat') }}</span>
                    </span>
                </button>
            </div>

            @if ($activeMethod === 'xendit')
                <div id="panel-xendit" role="tabpanel" aria-labelledby="tab-xendit" class="space-y-4 border-t border-muted-border pt-5">
                    @if ($this->hasUnderpaidHistory || $this->hasPendingManualProof)
                        <div role="status" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/40 dark:text-amber-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                            </svg>
                            <p>{{ __('Jalur Xendit dinonaktifkan karena tagihan ini sedang diperiksa atau memiliki riwayat kurang bayar pada Transfer Manual. Selesaikan sisa tagihan melalui Transfer Manual.') }}</p>
                        </div>
                    @endif

                    @if ($xenditError !== null)
                        <div role="alert" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                            </svg>
                            <p>{{ $xenditError }}</p>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-muted-border bg-soft-lavender/40 p-4 dark:bg-soft-lavender/60">
                        <p class="max-w-xl text-sm leading-relaxed text-ink-slate/80">
                            {{ __('Anda akan diarahkan ke halaman pembayaran aman Xendit sebesar Rp :amount.', ['amount' => number_format((float) $invoice->amount, 0, ',', '.')]) }}
                        </p>
                        <button
                            type="button"
                            wire:click="payWithXendit"
                            wire:loading.attr="disabled"
                            wire:target="payWithXendit"
                            @disabled($this->isXenditDisabled)
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet disabled:cursor-not-allowed disabled:bg-muted-border disabled:text-ink-slate/60"
                        >
                            <span wire:loading.remove wire:target="payWithXendit">{{ __('Bayar via Xendit') }}</span>
                            <span wire:loading wire:target="payWithXendit">{{ __('Memproses...') }}</span>
                        </button>
                    </div>
                </div>
            @else
                <div id="panel-manual" role="tabpanel" aria-labelledby="tab-manual" class="space-y-5 border-t border-muted-border pt-5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-deep-violet/20 bg-soft-lavender/60 p-4 dark:bg-soft-lavender"
                        x-data="{
                            copied: false,
                            account: @js($this->centralBankAccount),
                            copy() {
                                if (!this.account || !navigator.clipboard || !navigator.clipboard.writeText) {
                                    return;
                                }
                                navigator.clipboard.writeText(this.account).then(() => {
                                    this.copied = true;
                                    setTimeout(() => { this.copied = false; }, 2000);
                                }).catch(() => {});
                            }
                        }"
                    >
                        <div class="min-w-0 space-y-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-deep-violet">
                                {{ __('Rekening Pusat Aqila Persada') }}
                            </p>
                            <p class="break-words text-base font-bold text-ink-slate">
                                {{ $this->centralBankAccount !== '' ? $this->centralBankAccount : __('Rekening pusat belum diatur oleh admin.') }}
                            </p>
                        </div>

                        @if ($this->centralBankAccount !== '')
                            <button
                                type="button"
                                @click="copy()"
                                class="inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-deep-violet/25 bg-white px-3.5 py-2 text-xs font-semibold text-deep-violet transition hover:border-deep-violet hover:bg-soft-lavender focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                            >
                                <span x-show="!copied">{{ __('Salin') }}</span>
                                <span x-show="copied" x-cloak>{{ __('Tersalin') }}</span>
                            </button>
                        @endif
                    </div>

                    @if ($manualSuccess !== null)
                        <div role="status" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-persada-green/40 bg-light-mint p-4 text-sm text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/50 dark:text-emerald-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5" />
                            </svg>
                            <p>{{ $manualSuccess }}</p>
                        </div>
                    @endif

                    @if ($manualError !== null)
                        <div role="alert" aria-live="polite" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-800/70 dark:bg-rose-950/50 dark:text-rose-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                            </svg>
                            <p>{{ $manualError }}</p>
                        </div>
                    @endif

                    @if ($invoice->deadline_paused_at !== null)
                        <div role="status" class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-800/70 dark:bg-sky-950/50 dark:text-sky-200">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                            </svg>
                            <p>{{ __('Bukti transfer terakhir sedang diperiksa Admin Pusat. Batas waktu pembayaran ditahan sementara hingga pemeriksaan selesai.') }}</p>
                        </div>
                    @elseif ($this->canUploadManualProof)
                        <form wire:submit="uploadManualProof" class="space-y-4">
                            <div class="space-y-1.5">
                                <label for="claimed_amount" class="block text-sm font-semibold text-ink-slate">
                                    {{ __('Nominal yang Ditransfer (Rp)') }}
                                </label>
                                <input
                                    id="claimed_amount"
                                    wire:model="claimedAmount"
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    name="claimed_amount"
                                    class="min-h-11 w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm tabular-nums text-ink-slate transition focus:border-deep-violet focus:outline-none focus:ring-2 focus:ring-deep-violet/20"
                                />
                                @error('claimedAmount')
                                    <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <label for="proof_file" class="block text-sm font-semibold text-ink-slate">
                                    {{ __('Unggah Bukti Transfer (JPG, PNG, atau PDF maks. 4 MB)') }}
                                </label>
                                <input
                                    id="proof_file"
                                    wire:model="proofFile"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    name="proof_file"
                                    class="block min-h-11 w-full cursor-pointer rounded-xl border border-muted-border bg-white px-3 py-2 text-sm text-ink-slate transition file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-soft-lavender file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-deep-violet hover:border-deep-violet/60 focus:border-deep-violet focus:outline-none focus:ring-2 focus:ring-deep-violet/20"
                                />
                                <p wire:loading wire:target="proofFile" class="text-xs font-medium text-deep-violet">
                                    {{ __('Mengunggah pratinjau file...') }}
                                </p>
                                @error('proofFile')
                                    <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror

                                @if ($proofFile && $proofFile->isPreviewable())
                                    <div class="pt-2">
                                        <p class="mb-1.5 text-xs font-medium text-ink-slate/65">{{ __('Pratinjau Bukti Transfer') }}</p>
                                        <img
                                            src="{{ $proofFile->temporaryUrl() }}"
                                            alt="{{ __('Pratinjau bukti transfer') }}"
                                            class="max-h-64 rounded-xl border border-muted-border object-contain"
                                        />
                                    </div>
                                @endif
                            </div>

                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="uploadManualProof,proofFile"
                                class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-aqila-purple focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet disabled:cursor-not-allowed disabled:bg-muted-border disabled:text-ink-slate/60"
                            >
                                <span wire:loading.remove wire:target="uploadManualProof">{{ __('Kirim Bukti Transfer') }}</span>
                                <span wire:loading wire:target="uploadManualProof">{{ __('Mengirim...') }}</span>
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </section>
    @endif

    @if ($this->proofHistory->isNotEmpty())
        <section class="space-y-4 rounded-2xl border border-muted-border bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-ink-slate">{{ __('Riwayat Unggahan Bukti Transfer') }}</h2>

            <div class="space-y-3">
                @foreach ($this->proofHistory as $proof)
                    @php
                        $proofBadgeClasses = match ($this->proofStatusColor($proof->status)) {
                            'amber' => 'border-amber-300 bg-amber-100 text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/60 dark:text-amber-200',
                            'green' => 'border-persada-green/40 bg-light-mint text-[#235417] dark:border-emerald-700/60 dark:bg-emerald-950/60 dark:text-emerald-200',
                            'orange' => 'border-orange-300 bg-orange-100 text-orange-900 dark:border-orange-700/70 dark:bg-orange-950/60 dark:text-orange-200',
                            'red' => 'border-rose-300 bg-rose-100 text-rose-900 dark:border-rose-700/70 dark:bg-rose-950/60 dark:text-rose-200',
                            default => 'border-muted-border bg-soft-lavender text-deep-violet',
                        };
                    @endphp
                    <div
                        wire:key="proof-row-{{ $proof->id }}"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-muted-border p-4"
                    >
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $proofBadgeClasses }}">
                                    {{ $this->proofStatusLabel($proof->status) }}
                                </span>
                                <span class="text-xs text-ink-slate/60">
                                    {{ $proof->created_at?->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            <div class="text-sm tabular-nums text-ink-slate">
                                {{ __('Klaim: Rp :claimed', ['claimed' => number_format((float) $proof->claimed_amount, 0, ',', '.')]) }}
                                @if ($proof->verified_amount !== null)
                                    <span class="ms-2 font-bold text-ink-slate">
                                        {{ __('Terverifikasi: Rp :verified', ['verified' => number_format((float) $proof->verified_amount, 0, ',', '.')]) }}
                                    </span>
                                @endif
                            </div>
                            @if (filled($proof->admin_note))
                                <p class="text-xs text-ink-slate/70">
                                    {{ __('Catatan Admin: :note', ['note' => $proof->admin_note]) }}
                                </p>
                            @endif
                        </div>

                        <a
                            href="{{ route('payment.proof.show', $proof) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center justify-center rounded-xl border border-muted-border bg-white px-3.5 py-2 text-xs font-semibold text-ink-slate transition hover:border-deep-violet hover:text-deep-violet focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
                        >
                            {{ __('Lihat Bukti') }}
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="flex flex-wrap items-center gap-3 pt-1">
        <a
            href="{{ route('booking.create') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-muted-border bg-white px-5 py-2.5 text-sm font-semibold text-ink-slate transition hover:border-deep-violet hover:text-deep-violet focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
        >
            {{ __('Kembali ke Pemesanan') }}
        </a>
        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-deep-violet transition hover:bg-soft-lavender focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-deep-violet"
        >
            {{ __('Ke Dashboard') }}
        </a>
    </div>
</div>
