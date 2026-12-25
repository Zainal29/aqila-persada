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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div class="max-w-2xl space-y-2">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Portal Siswa
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('Tagihan Saya') }}
                </h1>
                <p class="text-sm leading-relaxed text-white/90">
                    {{ __('Daftar seluruh tagihan pemesanan kelas Anda beserta status dan batas pembayarannya.') }}
                </p>
            </div>

            <a
                href="{{ route('booking.create') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-bold text-deep-violet shadow-sm transition hover:bg-light-mint hover:text-[#2f6e1f]"
            >
                {{ __('Pesan Kelas') }}
            </a>
        </div>
    </section>

    <x-student-nav />

    @if ($this->invoices->isEmpty())
        <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-8 text-center">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Belum ada tagihan') }}</h2>
                <a
                    href="{{ route('booking.create') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Pesan Kelas Sekarang') }}
                </a>
            </div>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->invoices as $invoice)
                @php
                    $badgeClasses = match ($this->statusColor($invoice->status)) {
                        'amber' => 'border-amber-200 bg-amber-50 text-amber-800',
                        'blue' => 'border-sky-200 bg-sky-50 text-sky-800',
                        'green' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                        default => 'border-rose-200 bg-rose-50 text-rose-800',
                    };
                @endphp
                <div
                    wire:key="student-invoice-{{ $invoice->id }}"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35"
                >
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-extrabold text-ink-slate">{{ $invoice->invoice_number }}</span>
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                                {{ $this->statusLabel($invoice->status) }}
                            </span>
                        </div>
                        <div class="text-sm font-medium text-ink-slate/80">
                            {{ $invoice->order?->package?->name ?? __('Paket Belajar') }}
                            &bull; {{ $invoice->order?->order_code ?? '-' }}
                        </div>
                        @if ($invoice->deadline_paused_at !== null)
                            <div class="inline-flex items-center rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-800">
                                {{ __('Batas waktu ditahan (menunggu verifikasi Admin Pusat)') }}
                            </div>
                        @else
                            <div class="text-xs text-ink-slate/65">
                                {{ __('Batas bayar: :date', ['date' => $invoice->payment_deadline_at->translatedFormat('d M Y, H:i')]) }}
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <div class="text-lg font-extrabold tabular-nums text-ink-slate">
                            Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                        </div>
                        <a
                            href="{{ route('payment.show', $invoice) }}"
                            wire:navigate
                            class="inline-flex min-h-10 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                        >
                            {{ __('Bayar / Lihat Tagihan') }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
