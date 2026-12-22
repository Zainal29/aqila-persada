<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Detail Tagihan')] #[Layout('layouts::public')] class extends Component
{
    public Invoice $invoice;

    public bool $canViewPrivateAddress = false;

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
};
?>

<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl">{{ __('Detail Tagihan') }}</flux:heading>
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
                    {{ $invoice->payment_deadline_at->format('d M Y, H:i') }}
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Total Tagihan') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">
                    Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                </dd>
            </div>

            @if ($invoice->order?->class_type === 'privat' && $canViewPrivateAddress && filled($invoice->order->student_address))
                <div class="border-t border-zinc-200 pt-4 sm:col-span-2 dark:border-zinc-800">
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Alamat Belajar Privat') }}</dt>
                    <dd class="mt-1 text-sm">{{ $invoice->order->student_address }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <flux:callout variant="secondary" icon="information-circle">
        <flux:callout.heading>{{ __('Pembayaran (Alur 1B)') }}</flux:callout.heading>
        <flux:callout.text>
            {{ __('Pilihan metode pembayaran Xendit dan Transfer Manual (beserta unggah bukti transfer) akan diaktifkan pada tahap berikutnya.') }}
        </flux:callout.text>
    </flux:callout>

    <div class="flex flex-wrap gap-3">
        <flux:button :href="route('booking.create')" variant="outline" wire:navigate>
            {{ __('Kembali ke Pemesanan') }}
        </flux:button>
        <flux:button :href="route('dashboard')" variant="ghost" wire:navigate>
            {{ __('Ke Dashboard') }}
        </flux:button>
    </div>
</div>
