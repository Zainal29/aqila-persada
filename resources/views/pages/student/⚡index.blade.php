<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard Siswa')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function remainingSessions(): int
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return 0;
        }

        return (int) Order::query()
            ->where('student_id', $user->id)
            ->where('status', 'active')
            ->sum('remaining_sessions');
    }

    #[Computed]
    public function nextSession(): ?ClassSession
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return ClassSession::query()
            ->with(['order.package', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query
                ->where('student_id', $user->id)
                ->where('status', 'active'))
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->orderBy('scheduled_at')
            ->first();
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function openInvoices(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->whereIn('status', [
                InvoiceStatus::Pending->value,
                InvoiceStatus::WaitingVerification->value,
            ])
            ->latest('id')
            ->get();
    }

    #[Computed]
    public function hasPaidOrder(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->exists();
    }

    #[Computed]
    public function affiliate(): ?Affiliate
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return $user->affiliate;
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Dashboard Siswa') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Ringkasan jadwal belajar, sisa kuota sesi, tagihan, materi, rapor QR, keluhan, dan afiliasi Anda.') }}
        </flux:text>
    </div>

    <x-student-nav />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Sisa Kuota Sesi Aktif') }}</div>
            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $this->remainingSessions }}</div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tagihan Terbuka') }}</div>
            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $this->openInvoices->count() }}</div>
            <a href="{{ route('student.invoices') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Lihat semua tagihan') }}
            </a>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Akses Materi & Rapor QR') }}</div>
            <div class="mt-2">
                @if ($this->hasPaidOrder)
                    <flux:badge color="green">{{ __('Terbuka') }}</flux:badge>
                @else
                    <flux:badge color="zinc">{{ __('Terkunci') }}</flux:badge>
                @endif
            </div>
            <a href="{{ route('student.materials') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Buka materi & rapor') }}
            </a>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Status Afiliator') }}</div>
            <div class="mt-2">
                @php($aff = $this->affiliate)
                @if ($aff === null)
                    <flux:badge color="zinc">{{ __('Belum Daftar') }}</flux:badge>
                @elseif ($aff->status === 'approved')
                    <flux:badge color="green">{{ __('Disetujui') }}</flux:badge>
                @elseif ($aff->status === 'pending')
                    <flux:badge color="amber">{{ __('Menunggu Verifikasi') }}</flux:badge>
                @elseif ($aff->status === 'rejected')
                    <flux:badge color="red">{{ __('Ditolak') }}</flux:badge>
                @else
                    <flux:badge color="red">{{ ucfirst($aff->status) }}</flux:badge>
                @endif
            </div>
            <a href="{{ route('student.affiliate') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Kelola afiliasi') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Sesi Terdekat') }}</flux:heading>
                <a href="{{ route('student.sessions') }}" wire:navigate class="text-sm font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ __('Kelola jadwal') }}
                </a>
            </div>

            @if ($this->nextSession !== null)
                <div class="rounded-lg border border-zinc-200 p-4 space-y-1 dark:border-zinc-800">
                    <div class="font-semibold">
                        {{ $this->nextSession->order?->package?->name ?? __('Paket Belajar') }}
                        ({{ __('Sesi #:num', ['num' => $this->nextSession->session_number]) }})
                    </div>
                    <div class="text-sm text-zinc-600 dark:text-zinc-400">
                        {{ $this->nextSession->scheduled_at->format('d M Y, H:i') }}
                    </div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Status: :status', ['status' => ucfirst($this->nextSession->status)]) }}
                    </div>
                </div>
            @else
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada jadwal sesi aktif terdekat.') }}
                </flux:text>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Tagihan Perlu Dibayar') }}</flux:heading>
                <a href="{{ route('student.invoices') }}" wire:navigate class="text-sm font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ __('Semua tagihan') }}
                </a>
            </div>

            @if ($this->openInvoices->isNotEmpty())
                <div class="space-y-2">
                    @foreach ($this->openInvoices as $openInvoice)
                        <div
                            wire:key="dash-invoice-{{ $openInvoice->id }}"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800"
                        >
                            <div>
                                <div class="font-medium text-sm">{{ $openInvoice->invoice_number }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                    Rp {{ number_format((float) $openInvoice->amount, 0, ',', '.') }}
                                </div>
                            </div>
                            <flux:button :href="route('payment.show', $openInvoice)" size="sm" variant="primary" wire:navigate>
                                {{ __('Bayar / Lihat') }}
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            @else
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Tidak ada tagihan yang menunggu pembayaran saat ini.') }}
                </flux:text>
            @endif
        </section>
    </div>
</div>
