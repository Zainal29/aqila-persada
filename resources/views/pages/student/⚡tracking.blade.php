<?php

use App\Enums\InvoiceStatus;
use App\Models\ClassSession;
use App\Models\SessionTracking;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Lacak Mentor Privat')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function activeSession(): ?ClassSession
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return ClassSession::query()
            ->with(['order.package', 'order.latestInvoice', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query
                ->where('student_id', $user->id)
                ->where('class_type', 'privat')
                ->whereHas('latestInvoice', fn ($inv) => $inv->where('status', InvoiceStatus::Paid->value)))
            ->whereIn('status', ['departing', 'arrived', 'ongoing'])
            ->orderByDesc('departed_at')
            ->orderBy('scheduled_at')
            ->first();
    }

    #[Computed]
    public function latestTracking(): ?SessionTracking
    {
        $session = $this->activeSession;
        if (! $session instanceof ClassSession) {
            return null;
        }

        return SessionTracking::query()
            ->where('class_session_id', $session->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
    }

    public function refreshTracking(): void
    {
        unset($this->activeSession, $this->latestTracking);

        $session = $this->activeSession;
        $tracking = $this->latestTracking;

        if ($session instanceof ClassSession) {
            $this->dispatch(
                'tracking-position-updated',
                mentorLat: $tracking instanceof SessionTracking ? (float) $tracking->lat : null,
                mentorLng: $tracking instanceof SessionTracking ? (float) $tracking->lng : null,
                studentLat: $session->order?->student_lat !== null ? (float) $session->order->student_lat : null,
                studentLng: $session->order?->student_lng !== null ? (float) $session->order->student_lng : null,
            );
        }
    }
};
?>

<div class="space-y-6" wire:poll.10s="refreshTracking">
    @vite('resources/js/tracking-map.js')

    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-4">
            <div class="max-w-2xl space-y-2">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Portal Siswa
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('Lacak Perjalanan Mentor Privat') }}
                </h1>
                <p class="text-sm leading-relaxed text-white/90">
                    {{ __('Pantau posisi terbaru mentor untuk sesi Privat yang sudah lunas dan sedang dalam perjalanan.') }}
                </p>
            </div>

            <span class="inline-flex items-center gap-2 rounded-full border border-light-mint/50 bg-light-mint/20 px-3.5 py-1.5 text-xs font-bold text-white backdrop-blur-sm">
                <span class="size-2 rounded-full bg-light-mint"></span>
                {{ __('Pembaruan Otomatis') }}
            </span>
        </div>
    </section>

    <x-student-nav />

    @if ($this->activeSession === null)
        <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-2 p-8 text-center">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Belum ada sesi Privat yang sedang berangkat') }}</h2>
                <p class="mx-auto max-w-lg text-sm leading-relaxed text-ink-slate/70">
                    {{ __('Peta pelacakan akan tampil otomatis saat mentor menekan berangkat menuju lokasi belajar Anda.') }}
                </p>
            </div>
        </div>
    @else
        @php
            $session = $this->activeSession;
            $tracking = $this->latestTracking;
        @endphp

        <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                            {{ $session->order?->package?->name ?? __('Kelas Privat') }}
                            ({{ __('Sesi #:num', ['num' => $session->session_number]) }})
                        </h2>
                        <p class="text-sm text-ink-slate/75">
                            {{ __('Mentor: :name', ['name' => $session->mentor?->user?->name ?? '-']) }}
                            &bull; {{ __('Status: :status', ['status' => \App\Support\StatusLabel::classSession($session->status)]) }}
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-bold text-sky-800">
                        {{ \App\Support\StatusLabel::classSession($session->status) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <div class="text-xs font-bold uppercase tracking-wider text-deep-violet">{{ __('Koordinat Mentor Terbaru') }}</div>
                        @if ($tracking !== null)
                            <div class="mt-1.5 font-bold tabular-nums text-ink-slate">
                                {{ $tracking->lat }}, {{ $tracking->lng }}
                            </div>
                            <div class="mt-0.5 text-xs text-ink-slate/65">
                                {{ __('Diperbarui: :time', ['time' => $tracking->recorded_at->translatedFormat('d M Y, H:i:s')]) }}
                            </div>
                        @else
                            <div class="mt-1.5 text-ink-slate/70">{{ __('Menunggu titik lokasi pertama dari mentor...') }}</div>
                        @endif
                    </div>

                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <div class="text-xs font-bold uppercase tracking-wider text-deep-violet">{{ __('Titik Tujuan Rumah Anda') }}</div>
                        <div class="mt-1.5 font-bold tabular-nums text-ink-slate">
                            @if ($session->order?->student_lat !== null && $session->order?->student_lng !== null)
                                {{ $session->order->student_lat }}, {{ $session->order->student_lng }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>

                <div
                    wire:ignore
                    wire:key="tracking-map-wrapper-{{ $session->id }}"
                    x-data="studentTrackingMap({
                        mentorLat: @js($tracking?->lat),
                        mentorLng: @js($tracking?->lng),
                        studentLat: @js($session->order?->student_lat),
                        studentLng: @js($session->order?->student_lng),
                    })"
                    class="space-y-2.5"
                >
                    <div
                        x-ref="mapContainer"
                        class="h-80 w-full overflow-hidden rounded-xl border border-muted-border bg-lavender-gray/60"
                        role="region"
                        aria-label="{{ __('Peta pelacakan posisi mentor privat') }}"
                    ></div>

                    <div
                        x-show="mapError"
                        x-cloak
                        class="rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-sm font-medium text-amber-900"
                    >
                        {{ __('Peta tidak dapat dimuat di browser ini. Anda tetap dapat memantau koordinat terbaru mentor di atas.') }}
                    </div>
                </div>

                <p class="text-xs text-ink-slate/65">
                    {{ __('Marker oranye menandakan posisi mentor terbaru; marker gelap menandakan lokasi belajar Anda. Diperbarui otomatis setiap 10 detik.') }}
                </p>
            </div>
        </div>
    @endif
</div>
