<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\SessionTracking;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Portal Mentor')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->with('branch')->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function upcomingSessions(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        return ClassSession::query()
            ->with(['order.student', 'order.package', 'order.branch', 'order.latestInvoice', 'trackings'])
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->whereHas('order', function ($query): void {
                $query->where('status', 'active')
                    ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value));
            })
            ->where(function ($query) use ($profile): void {
                $query->where('mentor_id', $profile->id)
                    ->orWhere(function ($fallback) use ($profile): void {
                        $fallback->whereNull('mentor_id')
                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $profile->id));
                    });
            })
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return array{pending_response: int, active_sessions: int, unpaid_payout: float, paid_payout: float}
     */
    #[Computed]
    public function stats(): array
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return [
                'pending_response' => 0,
                'active_sessions' => 0,
                'unpaid_payout' => 0.0,
                'paid_payout' => 0.0,
            ];
        }

        $baseSessionQuery = ClassSession::query()
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->whereHas('order', function ($query): void {
                $query->where('status', 'active')
                    ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value));
            })
            ->where(function ($query) use ($profile): void {
                $query->where('mentor_id', $profile->id)
                    ->orWhere(function ($fallback) use ($profile): void {
                        $fallback->whereNull('mentor_id')
                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $profile->id));
                    });
            });

        $payouts = MentorPayout::query()->where('mentor_id', $profile->id)->get();

        return [
            'pending_response' => (clone $baseSessionQuery)->whereIn('status', ['scheduled', 'rescheduled'])->where('mentor_response', 'pending')->count(),
            'active_sessions' => (clone $baseSessionQuery)->count(),
            'unpaid_payout' => round((float) $payouts->whereIn('status', ['pending', 'held'])->sum('amount'), 2),
            'paid_payout' => round((float) $payouts->where('status', 'paid')->sum('amount'), 2),
        ];
    }
};
?>

<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-deep-violet px-6 py-7 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="relative max-w-2xl space-y-2">
            <p class="text-xs font-semibold text-light-mint">
                Portal Mentor
            </p>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Portal Mentor') }}
            </h1>
            <p class="max-w-prose text-sm leading-relaxed text-white/90">
                {{ __('Kelola profil mengajar, jadwal sesi, cabang mandiri, rapor QR, dan pencairan honor.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @if (session('warning'))
        <x-portal.alert variant="warning">
            {{ session('warning') }}
        </x-portal.alert>
    @endif

    @php
        $user = Auth::user();
        $prof = $this->profile;
        $branch = $prof?->branch;
    @endphp

    @if ($user instanceof User && $user->isBlocked())
        <x-portal.alert variant="danger" title="{{ __('Akun Sedang Diblokir') }}">
            {{ __('Hubungi Admin Pusat untuk informasi lebih lanjut mengenai status akun Anda.') }}
        </x-portal.alert>
    @endif

    @if ($prof === null)
        <div class="space-y-4">
            <x-portal.alert variant="warning" title="{{ __('Belum Terdaftar sebagai Mentor') }}">
                {{ __('Lengkapi profil, koordinat domisili, serta dokumen CV dan sertifikat untuk mengajukan diri sebagai mentor.') }}
            </x-portal.alert>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                >
                    {{ __('Daftar Jadi Mentor') }}
                </a>
            </div>
        </div>
    @elseif ($prof->status === 'pending')
        <x-portal.alert variant="warning" title="{{ __('Pengajuan Menunggu Verifikasi Admin Pusat') }}">
            {{ __('Profil mentor Anda sedang diperiksa. Anda dapat melihat status dokumen di halaman Profil & Dokumen.') }}
        </x-portal.alert>
    @elseif ($prof->status === 'rejected')
        <div class="space-y-4">
            <x-portal.alert variant="danger" title="{{ __('Pengajuan Mentor Ditolak') }}">
                {{ $prof->rejection_reason ?: __('Silakan perbaiki data profil atau dokumen Anda dan ajukan ulang.') }}
            </x-portal.alert>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                >
                    {{ __('Perbaiki & Ajukan Ulang') }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-amber-800">
                    {{ __('Menunggu Konfirmasi') }}
                </span>
                <div class="mt-2 text-2xl font-extrabold tabular-nums text-amber-700">{{ $this->stats['pending_response'] }}</div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-deep-violet">
                    {{ __('Sesi Aktif') }}
                </span>
                <div class="mt-2 text-2xl font-extrabold tabular-nums text-deep-violet">{{ $this->stats['active_sessions'] }}</div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-ink-slate/75">
                    {{ __('Status Cabang Mandiri') }}
                </span>
                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                    @if ($branch instanceof Branch)
                        <x-portal.status-badge domain="branch" :status="$branch->status" />
                        @if ($branch->purple_verified_at !== null)
                            <span
                                class="inline-flex size-6 items-center justify-center text-deep-violet"
                                title="{{ __('Verifikasi Ungu') }}"
                                aria-label="{{ __('Verifikasi Ungu') }}"
                            >
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="4.5" y="4.5" width="15" height="15" rx="2.6" fill="currentColor" />
                                    <rect x="4.5" y="4.5" width="15" height="15" rx="2.6" transform="rotate(45 12 12)" fill="currentColor" />
                                    <path d="M8.3 12.25 10.75 14.7 15.8 9.3" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        @endif
                    @else
                        <span class="text-sm font-bold text-ink-slate/65">{{ __('Belum Diajukan') }}</span>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="text-xs font-semibold text-persada-green-ink">
                    {{ __('Honor Dibayar') }}
                </span>
                <div class="mt-2 text-xl font-extrabold tabular-nums text-persada-green-ink">
                    Rp {{ number_format($this->stats['paid_payout'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs font-medium tabular-nums text-ink-slate/70">
                    {{ __('Menunggu/Ditahan: Rp :amount', ['amount' => number_format($this->stats['unpaid_payout'], 0, ',', '.')]) }}
                </div>
            </div>
        </div>

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Jadwal Sesi Terdekat') }}</h2>
                    <a
                        href="{{ route('mentor.sessions') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-aqila-purple/30 bg-soft-lavender/45 px-3.5 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1.5"
                    >
                        {{ __('Kelola Semua Sesi') }}
                    </a>
                </div>

                @if ($this->upcomingSessions->isEmpty())
                    <x-portal.empty-state
                        icon="calendar"
                        title="{{ __('Belum ada sesi aktif') }}"
                        description="{{ __('Sesi mengajar terdekat akan muncul di sini setelah pesanan lunas ditugaskan kepada Anda.') }}"
                    >
                        <a
                            href="{{ route('mentor.sessions') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                        >
                            {{ __('Buka Jadwal & Sesi') }}
                        </a>
                    </x-portal.empty-state>
                @else
                    <div class="divide-y divide-muted-border border-t border-muted-border">
                        @foreach ($this->upcomingSessions as $session)
                            @php
                                $order = $session->order;
                                $latestTracking = $session->trackings->sortByDesc('id')->first();
                                $isDeparting = $session->status === 'departing';
                                $canViewStudentAddress = $order instanceof Order
                                    && $order->class_type === 'privat'
                                    && $user instanceof User
                                    && $user->can('viewPrivateAddress', $order);
                                $destLat = null;
                                $destLng = null;
                                $destLabel = __('Lokasi Tujuan');
                                $destPopup = null;
                                if ($canViewStudentAddress && is_numeric($order->student_lat) && is_numeric($order->student_lng)) {
                                    $destLat = $order->student_lat;
                                    $destLng = $order->student_lng;
                                    $destLabel = __('Lokasi Siswa');
                                    $destPopup = __('Lokasi Siswa: :name', ['name' => $order->student?->name ?? 'Siswa']);
                                } elseif ($order instanceof Order && $order->class_type !== 'privat' && $order->branch !== null && is_numeric($order->branch->lat) && is_numeric($order->branch->lng)) {
                                    $destLat = $order->branch->lat;
                                    $destLng = $order->branch->lng;
                                    $destLabel = __('Lokasi Cabang');
                                    $destPopup = $order->branch->name;
                                }
                                $trackLat = ($latestTracking instanceof SessionTracking && is_numeric($latestTracking->lat)) ? $latestTracking->lat : null;
                                $trackLng = ($latestTracking instanceof SessionTracking && is_numeric($latestTracking->lng)) ? $latestTracking->lng : null;
                                $hasDest = $destLat !== null && $destLng !== null;
                                $hasTrack = $trackLat !== null && $trackLng !== null;
                                $hasSessionMap = $hasDest || $hasTrack;
                            @endphp
                            <div
                                wire:key="mentor-upcoming-{{ $session->id }}-{{ $session->status }}-{{ $latestTracking?->id ?? 0 }}"
                                x-data="{ openMap: {{ $isDeparting ? 'true' : 'false' }} }"
                                class="space-y-3 py-4 last:pb-0"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="font-extrabold tabular-nums text-ink-slate">
                                            {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                            &bull; {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                        </div>
                                        <div class="text-sm font-medium tabular-nums text-ink-slate/75">
                                            {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }}
                                            &bull; {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                        </div>
                                        @if ($canViewStudentAddress)
                                            <div class="max-w-prose text-xs text-ink-slate/70">
                                                {{ __('Alamat: :address', ['address' => $order->student_address ?: '-']) }}
                                                @if ($order->student_lat !== null && $order->student_lng !== null)
                                                    <span class="tabular-nums text-ink-slate/65">({{ $order->student_lat }}, {{ $order->student_lng }})</span>
                                                @endif
                                            </div>
                                        @elseif ($order instanceof Order && $order->branch !== null)
                                            <div class="text-xs text-ink-slate/70">
                                                {{ __('Cabang: :branch', ['branch' => $order->branch->name]) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-portal.status-badge domain="mentor_response" :status="$session->mentor_response" />
                                        @if ($isDeparting)
                                            <span class="inline-flex shrink-0 items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold whitespace-nowrap text-emerald-800">
                                                <span class="size-2 rounded-full bg-emerald-600 ring-4 ring-emerald-500/20" aria-hidden="true"></span>
                                                {{ \App\Support\StatusLabel::classSession($session->status) }}
                                            </span>
                                        @else
                                            <x-portal.status-badge domain="class_session" :status="$session->status" />
                                        @endif
                                        @if ($hasSessionMap)
                                            <button
                                                type="button"
                                                @click="openMap = !openMap"
                                                :aria-expanded="openMap ? 'true' : 'false'"
                                                class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/30 bg-white px-3 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1"
                                            >
                                                <x-portal.icon name="map-pin" size="size-3.5" />
                                                <span x-text="openMap ? '{{ __('Tutup Peta') }}' : '{{ __('Lihat Peta') }}'"></span>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                @if ($hasSessionMap)
                                    <template x-if="openMap">
                                        <div>
                                            <x-portal.map-view
                                                :lat="$destLat"
                                                :lng="$destLng"
                                                :label="$destLabel"
                                                :popup-text="$destPopup"
                                                :secondary-lat="$trackLat"
                                                :secondary-lng="$trackLng"
                                                secondary-label="{{ __('GPS Terakhir') }}"
                                                :secondary-popup-text="$hasTrack ? ($isDeparting ? __('Posisi Berangkat Mentor') : __('GPS Terakhir Mentor')) : null"
                                                :radius-meters="$hasDest ? 500 : null"
                                                radius-label="{{ __('Radius 500 m') }}"
                                                :is-departing="$isDeparting"
                                                height-class="h-64"
                                            />
                                        </div>
                                    </template>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
