<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tagihan Saya')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function invoices(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->latest('id')
            ->get();
    }

    public function statusLabel(InvoiceStatus $status): string
    {
        return match ($status) {
            InvoiceStatus::Pending => 'Menunggu Pembayaran',
            InvoiceStatus::WaitingVerification => 'Menunggu Verifikasi',
            InvoiceStatus::Paid => 'Lunas',
            InvoiceStatus::Expired => 'Kedaluwarsa',
        };
    }

    public function statusColor(InvoiceStatus $status): string
    {
        return match ($status) {
            InvoiceStatus::Pending => 'amber',
            InvoiceStatus::WaitingVerification => 'blue',
            InvoiceStatus::Paid => 'green',
            InvoiceStatus::Expired => 'red',
        };
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Tagihan Saya') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Daftar seluruh tagihan pemesanan kelas Anda beserta status dan batas pembayarannya.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->invoices->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada tagihan') }}</flux:heading>
            <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                {{ __('Pesan Kelas Sekarang') }}
            </flux:button>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->invoices as $invoice)
                <div
                    wire:key="student-invoice-{{ $invoice->id }}"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $invoice->invoice_number }}</span>
                            <flux:badge size="sm" :color="$this->statusColor($invoice->status)">
                                {{ $this->statusLabel($invoice->status) }}
                            </flux:badge>
                        </div>
                        <div class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $invoice->order?->package?->name ?? __('Paket Belajar') }}
                            &bull; {{ $invoice->order?->order_code ?? '-' }}
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($invoice->deadline_paused_at !== null)
                                {{ __('Batas waktu ditahan (menunggu verifikasi Admin Pusat)') }}
                            @else
                                {{ __('Batas bayar: :date', ['date' => $invoice->payment_deadline_at->format('d M Y, H:i')]) }}
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="text-lg font-semibold tabular-nums">
                            Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                        </div>
                        <flux:button :href="route('payment.show', $invoice)" variant="primary" size="sm" wire:navigate>
                            {{ __('Bayar / Lihat Tagihan') }}
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
