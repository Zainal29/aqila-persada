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

new #[Title('Dasbor Siswa')] #[Layout('layouts::public')] class extends Component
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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div class="max-w-2xl space-y-2">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Portal Siswa
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('Dashboard Siswa') }}
                </h1>
                <p class="text-sm leading-relaxed text-white/90">
                    {{ __('Ringkasan jadwal belajar, sisa kuota sesi, tagihan, materi, rapor QR, keluhan, dan afiliasi Anda.') }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2.5">
                <a
                    href="{{ route('booking.create') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-bold text-deep-violet shadow-sm transition hover:bg-light-mint hover:text-[#2f6e1f]"
                >
                    {{ __('Pesan Kelas') }}
                </a>
                <a
                    href="{{ route('student.invoices') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/30 bg-white/15 px-4 py-2 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/25"
                >
                    {{ __('Tagihan Saya') }}
                </a>
            </div>
        </div>
    </section>

    <x-student-nav />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                {{ __('Sisa Kuota Sesi Aktif') }}
            </span>
            <div class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $this->remainingSessions }}</div>
            <a href="{{ route('student.sessions') }}" wire:navigate class="mt-3 inline-flex text-xs font-bold text-deep-violet transition hover:text-aqila-purple">
                {{ __('Kelola jadwal') }} &rarr;
            </a>
        </div>

        <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                {{ __('Tagihan Terbuka') }}
            </span>
            <div class="mt-3 text-3xl font-extrabold tabular-nums text-ink-slate">{{ $this->openInvoices->count() }}</div>
            <a href="{{ route('student.invoices') }}" wire:navigate class="mt-3 inline-flex text-xs font-bold text-deep-violet transition hover:text-aqila-purple">
                {{ __('Lihat semua tagihan') }} &rarr;
            </a>
        </div>

        <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                {{ __('Akses Materi & Rapor QR') }}
            </span>
            <div class="mt-3">
                @if ($this->hasPaidOrder)
                    <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-3 py-1 text-xs font-bold text-[#2f6e1f]">
                        {{ __('Terbuka') }}
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full border border-muted-border bg-lavender-gray px-3 py-1 text-xs font-bold text-ink-slate/75">
                        {{ __('Terkunci') }}
                    </span>
                @endif
            </div>
            <a href="{{ route('student.materials') }}" wire:navigate class="mt-3 inline-flex text-xs font-bold text-deep-violet transition hover:text-aqila-purple">
                {{ __('Buka materi & rapor') }} &rarr;
            </a>
        </div>

        <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35">
            <span class="inline-flex items-center rounded-full bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                {{ __('Status Afiliator') }}
            </span>
            <div class="mt-3">
                @php
                    $aff = $this->affiliate;
                @endphp
                @if ($aff === null)
                    <span class="inline-flex items-center rounded-full border border-muted-border bg-lavender-gray px-3 py-1 text-xs font-bold text-ink-slate/75">
                        {{ __('Belum Daftar') }}
                    </span>
                @elseif ($aff->status === 'approved')
                    <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-3 py-1 text-xs font-bold text-[#2f6e1f]">
                        {{ __('Disetujui') }}
                    </span>
                @elseif ($aff->status === 'pending')
                    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">
                        {{ __('Menunggu Verifikasi') }}
                    </span>
                @elseif ($aff->status === 'rejected')
                    <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-bold text-rose-800">
                        {{ __('Ditolak') }}
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-bold text-rose-800">
                        {{ \App\Support\StatusLabel::affiliate($aff->status) }}
                    </span>
                @endif
            </div>
            <a href="{{ route('student.affiliate') }}" wire:navigate class="mt-3 inline-flex text-xs font-bold text-deep-violet transition hover:text-aqila-purple">
                {{ __('Kelola afiliasi') }} &rarr;
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Sesi Terdekat') }}</h2>
                    <a href="{{ route('student.sessions') }}" wire:navigate class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple">
                        {{ __('Kelola jadwal') }} &rarr;
                    </a>
                </div>

                @if ($this->nextSession !== null)
                    <div class="space-y-2 rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <div class="font-bold text-ink-slate">
                            {{ $this->nextSession->order?->package?->name ?? __('Paket Belajar') }}
                            ({{ __('Sesi #:num', ['num' => $this->nextSession->session_number]) }})
                        </div>
                        <div class="text-sm font-medium text-ink-slate/80">
                            {{ $this->nextSession->scheduled_at->translatedFormat('d M Y, H:i') }}
                        </div>
                        <span class="inline-flex items-center rounded-full border border-aqila-purple/25 bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                            {{ __('Status: :status', ['status' => \App\Support\StatusLabel::classSession($this->nextSession->status)]) }}
                        </span>
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada jadwal sesi aktif terdekat.') }}
                    </p>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Tagihan Perlu Dibayar') }}</h2>
                    <a href="{{ route('student.invoices') }}" wire:navigate class="text-sm font-bold text-deep-violet transition hover:text-aqila-purple">
                        {{ __('Semua tagihan') }} &rarr;
                    </a>
                </div>

                @if ($this->openInvoices->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach ($this->openInvoices as $openInvoice)
                            <div
                                wire:key="dash-invoice-{{ $openInvoice->id }}"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-muted-border bg-lavender-gray/60 p-3.5 transition hover:border-aqila-purple/35"
                            >
                                <div>
                                    <div class="text-sm font-bold text-ink-slate">{{ $openInvoice->invoice_number }}</div>
                                    <div class="text-xs font-semibold tabular-nums text-ink-slate/70">
                                        Rp {{ number_format((float) $openInvoice->amount, 0, ',', '.') }}
                                    </div>
                                </div>
                                <a
                                    href="{{ route('payment.show', $openInvoice) }}"
                                    wire:navigate
                                    class="inline-flex min-h-9 items-center justify-center rounded-xl bg-deep-violet px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                                >
                                    {{ __('Bayar / Lihat') }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Tidak ada tagihan yang menunggu pembayaran saat ini.') }}
                    </p>
                @endif
            </div>
        </section>
    </div>
</div>
