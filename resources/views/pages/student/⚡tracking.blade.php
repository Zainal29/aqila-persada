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

    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Lacak Perjalanan Mentor Privat') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Pantau posisi terbaru mentor untuk sesi Privat yang sudah lunas dan sedang dalam perjalanan.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->activeSession === null)
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-2 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada sesi Privat yang sedang berangkat') }}</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Peta pelacakan akan tampil otomatis saat mentor menekan berangkat menuju lokasi belajar Anda.') }}
            </flux:text>
        </div>
    @else
        @php($session = $this->activeSession)
        @php($tracking = $this->latestTracking)

        <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <flux:heading size="lg">
                        {{ $session->order?->package?->name ?? __('Kelas Privat') }}
                        ({{ __('Sesi #:num', ['num' => $session->session_number]) }})
                    </flux:heading>
                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                        {{ __('Mentor: :name', ['name' => $session->mentor?->user?->name ?? '-']) }}
                        &bull; {{ __('Status: :status', ['status' => ucfirst($session->status)]) }}
                    </flux:text>
                </div>
                <flux:badge color="blue">{{ ucfirst($session->status) }}</flux:badge>
            </div>

            <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Koordinat Mentor Terbaru') }}</div>
                    @if ($tracking !== null)
                        <div class="mt-1 font-medium tabular-nums">
                            {{ $tracking->lat }}, {{ $tracking->lng }}
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('Diperbarui: :time', ['time' => $tracking->recorded_at->format('d M Y, H:i:s')]) }}
                        </div>
                    @else
                        <div class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('Menunggu titik lokasi pertama dari mentor...') }}</div>
                    @endif
                </div>

                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Titik Tujuan Rumah Anda') }}</div>
                    <div class="mt-1 font-medium tabular-nums">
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
                class="space-y-2"
            >
                <div
                    x-ref="mapContainer"
                    class="h-80 w-full overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800"
                    role="region"
                    aria-label="{{ __('Peta pelacakan posisi mentor privat') }}"
                ></div>

                <div
                    x-show="mapError"
                    x-cloak
                    class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200"
                >
                    {{ __('Peta tidak dapat dimuat di browser ini. Anda tetap dapat memantau koordinat terbaru mentor di atas.') }}
                </div>
            </div>

            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Marker oranye menandakan posisi mentor terbaru; marker gelap menandakan lokasi belajar Anda. Diperbarui otomatis setiap 10 detik.') }}
            </p>
        </div>
    @endif
</div>
