<?php

use App\Enums\InvoiceStatus;
use App\Models\ClassSession;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\SessionTracking;
use App\Models\User;
use App\Services\MentorOperationsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Jadwal & Sesi Mentor')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public string $statusFilter = 'active';

    public ?int $selectedSessionId = null;

    public string $responseNote = '';

    public string $gpsLat = '';

    public string $gpsLng = '';

    public bool $studentPresent = true;

    public bool $earlyFinishApprovedByParent = false;

    public string $attendanceNote = '';

    public mixed $noShowPhoto = null;

    public ?string $successMessage = null;

    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        $query = ClassSession::query()
            ->with(['order.student', 'order.package', 'order.branch', 'order.latestInvoice', 'trackings'])
            ->whereHas('order', function ($orderQuery): void {
                $orderQuery->whereIn('status', ['active', 'completed'])
                    ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value));
            })
            ->where(function ($sessionQuery) use ($profile): void {
                $sessionQuery->where('mentor_id', $profile->id)
                    ->orWhere(function ($fallback) use ($profile): void {
                        $fallback->whereNull('mentor_id')
                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $profile->id));
                    });
            });

        if ($this->statusFilter === 'active') {
            $query->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
                ->whereHas('order', fn ($orderQuery) => $orderQuery->where('status', 'active'))
                ->orderBy('scheduled_at');
        } elseif ($this->statusFilter === 'completed') {
            $query->whereIn('status', ['completed', 'cancelled'])
                ->orderByDesc('scheduled_at');
        } else {
            $query->orderByDesc('scheduled_at');
        }

        return $query->get();
    }

    public function setFilter(string $filter): void
    {
        $this->statusFilter = in_array($filter, ['active', 'completed', 'all'], true) ? $filter : 'active';
        $this->selectedSessionId = null;
        $this->resetActionForm();
        unset($this->sessions);
    }

    public function selectSession(int $sessionId): void
    {
        $this->resetErrorBag();
        $this->successMessage = null;

        if ($this->selectedSessionId === $sessionId) {
            $this->selectedSessionId = null;
            $this->resetActionForm();

            return;
        }

        $this->selectedSessionId = $sessionId;
        $this->resetActionForm();
    }

    public function acceptSession(int $sessionId, MentorOperationsService $service): void
    {
        $this->handleRespond($sessionId, true, $service);
    }

    public function rejectSession(int $sessionId, MentorOperationsService $service): void
    {
        $this->handleRespond($sessionId, false, $service);
    }

    public function departSession(int $sessionId, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        $lat = null;
        $lng = null;
        if (trim($this->gpsLat) !== '' || trim($this->gpsLng) !== '') {
            $parsed = $this->parseRequiredCoordinates();
            if ($parsed === null) {
                return;
            }
            [$lat, $lng] = $parsed;
        }

        try {
            $service->markDeparting($user, $session, $lat, $lng);
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = 'Status sesi diubah ke berangkat. Titik GPS akan dipantau di halaman pelacakan siswa.';
        $this->gpsLat = '';
        $this->gpsLng = '';
        unset($this->sessions);
    }

    public function saveTracking(int $sessionId, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        $parsed = $this->parseRequiredCoordinates();
        if ($parsed === null) {
            return;
        }

        try {
            $tracking = $service->recordTracking($user, $session, $parsed[0], $parsed[1]);
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = $tracking->is_out_of_radius
            ? 'Titik GPS tersimpan dengan penanda di luar radius 500 m dari titik tujuan.'
            : 'Titik GPS terbaru berhasil disimpan.';
        unset($this->sessions);
    }

    public function arriveSession(int $sessionId, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        $parsed = $this->parseRequiredCoordinates();
        if ($parsed === null) {
            return;
        }

        try {
            $service->markArrived($user, $session, $parsed[0], $parsed[1]);
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = 'Kedatangan berhasil dicatat beserta koordinat GPS.';
        unset($this->sessions);
    }

    public function beginSession(int $sessionId, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $service->startSession($user, $session);
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = 'Sesi mengajar dimulai.';
        unset($this->sessions);
    }

    public function finishSession(int $sessionId, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $completed = $service->completeSession(
                $user,
                $session,
                $this->studentPresent,
                $this->earlyFinishApprovedByParent,
                $this->attendanceNote !== '' ? $this->attendanceNote : null,
                $this->noShowPhoto instanceof UploadedFile ? $this->noShowPhoto : null,
            );
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = $completed->duration_flagged
            ? 'Sesi selesai tercatat dengan penanda durasi di bawah batas minimum.'
            : 'Sesi berhasil diselesaikan dan sisa kuota siswa telah diperbarui.';
        $this->selectedSessionId = null;
        $this->resetActionForm();
        unset($this->sessions);
    }

    private function handleRespond(int $sessionId, bool $accept, MentorOperationsService $service): void
    {
        $user = Auth::user();
        $session = $this->findSession($sessionId);
        if (! $user instanceof User || ! $session instanceof ClassSession) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $service->respondToSession($user, $session, $accept, $this->responseNote !== '' ? $this->responseNote : null);
        } catch (AuthorizationException|ValidationException $exception) {
            $this->recordException($exception);

            return;
        }

        $this->successMessage = $accept
            ? 'Penugasan sesi diterima.'
            : 'Penugasan sesi ditolak. Admin Pusat akan menindaklanjuti penugasan ulang.';
        $this->responseNote = '';
        unset($this->sessions);
    }

    private function findSession(int $sessionId): ?ClassSession
    {
        return ClassSession::query()->find($sessionId);
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function parseRequiredCoordinates(): ?array
    {
        $latRaw = trim($this->gpsLat);
        $lngRaw = trim($this->gpsLng);

        if ($latRaw === '' || $lngRaw === '' || ! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
            $this->addError('coordinates', 'Latitude dan longitude wajib diisi dengan angka yang valid.');

            return null;
        }

        return [(float) $latRaw, (float) $lngRaw];
    }

    private function recordException(AuthorizationException|ValidationException $exception): void
    {
        if ($exception instanceof AuthorizationException) {
            $this->addError('session', $exception->getMessage());

            return;
        }

        foreach ($exception->errors() as $key => $messages) {
            foreach ($messages as $message) {
                $this->addError($key, $message);
            }
        }
    }

    private function resetActionForm(): void
    {
        $this->responseNote = '';
        $this->gpsLat = '';
        $this->gpsLng = '';
        $this->studentPresent = true;
        $this->earlyFinishApprovedByParent = false;
        $this->attendanceNote = '';
        $this->noShowPhoto = null;
    }
};
?>

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="relative max-w-2xl space-y-2">
            <p class="text-xs font-semibold text-light-mint">
                Portal Mentor
            </p>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Jadwal & Sesi Mentor') }}
            </h1>
            <p class="max-w-prose text-sm leading-relaxed text-white/90">
                {{ __('Konfirmasi penugasan, catat perjalanan GPS, absensi kehadiran, dan penyelesaian sesi mengajar.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $user = Auth::user();
        $prof = $this->profile;
    @endphp

    @if ($successMessage !== null)
        <x-portal.alert variant="success">
            {{ $successMessage }}
        </x-portal.alert>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <x-portal.alert variant="warning" title="{{ __('Akses Terkunci') }}">
                {{ __('Daftar jadwal mengajar hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}
            </x-portal.alert>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <div class="inline-flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-1.5 shadow-xs" role="group" aria-label="{{ __('Filter Status Sesi') }}">
            <button
                type="button"
                wire:click="setFilter('active')"
                aria-pressed="{{ $statusFilter === 'active' ? 'true' : 'false' }}"
                @class([
                    'inline-flex min-h-11 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2',
                    'bg-deep-violet text-white' => $statusFilter === 'active',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'active',
                ])
            >
                {{ __('Aktif') }}
            </button>
            <button
                type="button"
                wire:click="setFilter('completed')"
                aria-pressed="{{ $statusFilter === 'completed' ? 'true' : 'false' }}"
                @class([
                    'inline-flex min-h-11 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2',
                    'bg-deep-violet text-white' => $statusFilter === 'completed',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'completed',
                ])
            >
                {{ __('Riwayat Selesai / Batal') }}
            </button>
            <button
                type="button"
                wire:click="setFilter('all')"
                aria-pressed="{{ $statusFilter === 'all' ? 'true' : 'false' }}"
                @class([
                    'inline-flex min-h-11 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2',
                    'bg-deep-violet text-white' => $statusFilter === 'all',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'all',
                ])
            >
                {{ __('Semua') }}
            </button>
        </div>

        @error('session')
            <x-portal.alert variant="danger">
                {{ $message }}
            </x-portal.alert>
        @enderror

        @if ($this->sessions->isEmpty())
            <x-portal.empty-state
                icon="calendar"
                title="{{ __('Belum ada sesi pada filter ini') }}"
                :description="$statusFilter === 'all'
                    ? __('Sesi mengajar akan muncul di sini setelah pesanan lunas ditugaskan kepada Anda oleh Admin Pusat.')
                    : __('Tidak ditemukan sesi untuk status yang dipilih. Coba tampilkan seluruh sesi untuk melihat riwayat lengkap.')"
            >
                @if ($statusFilter !== 'all')
                    <button
                        type="button"
                        wire:click="setFilter('all')"
                        class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                    >
                        {{ __('Lihat Semua Sesi') }}
                    </button>
                @endif
            </x-portal.empty-state>
        @else
            <div class="space-y-4">
@once
    @push('head')
        @vite(['resources/js/portal-map-picker.js'])
    @endpush
@endonce
                @foreach ($this->sessions as $session)
                    @php
                        $order = $session->order;
                        $latestTracking = $session->trackings->sortByDesc('id')->first();
                        $isSelected = $selectedSessionId === $session->id;
                        $canManage = in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true);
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
                        $mapButtonLabel = match (true) {
                            $hasDest && $hasTrack => __('Lihat Peta Lokasi & GPS'),
                            $hasTrack => __('Lihat Peta GPS'),
                            default => __('Lihat Peta Lokasi'),
                        };
                    @endphp

                    <section wire:key="mentor-session-{{ $session->id }}" class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="text-base font-extrabold text-ink-slate tabular-nums">
                                        {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                        &bull; {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                    </div>
                                    <div class="text-sm font-medium text-ink-slate/75 tabular-nums">
                                        {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }}
                                        &bull; {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                        @if ($order instanceof Order)
                                            &bull; {{ \App\Support\StatusLabel::classType($order->class_type) }} ({{ $order->grade_level }})
                                        @endif
                                    </div>

                                    @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
                                        <div class="max-w-prose text-xs font-medium text-ink-slate/70">
                                            {{ __('Alamat Siswa: :address', ['address' => $order->student_address ?: '-']) }}
                                            @if ($order->student_lat !== null && $order->student_lng !== null)
                                                <span class="tabular-nums text-ink-slate/65">({{ $order->student_lat }}, {{ $order->student_lng }})</span>
                                            @endif
                                        </div>
                                    @elseif ($order instanceof Order && $order->branch !== null)
                                        <div class="max-w-prose text-xs font-medium text-ink-slate/70">
                                            {{ __('Lokasi Cabang: :branch (:address)', ['branch' => $order->branch->name, 'address' => $order->branch->address]) }}
                                        </div>
                                    @endif

                                    @if ($latestTracking instanceof SessionTracking)
                                        <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs text-ink-slate/70">
                                            <span class="tabular-nums">
                                                {{ __('GPS terakhir: :lat, :lng', ['lat' => $latestTracking->lat, 'lng' => $latestTracking->lng]) }}
                                                &bull; {{ $latestTracking->recorded_at->translatedFormat('d M Y, H:i') }}
                                            </span>
                                            @if ($latestTracking->is_out_of_radius)
                                                <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-800">
                                                    {{ __('Di luar radius 500 m') }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($session->status === 'completed')
                                        <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs text-ink-slate/70">
                                            <span class="font-medium tabular-nums">
                                                {{ $session->student_present ? __('Siswa hadir') : __('Siswa tidak hadir') }}
                                                @if ($session->actual_minutes !== null)
                                                    &bull; {{ __(':min menit', ['min' => $session->actual_minutes]) }}
                                                @endif
                                            </span>
                                            @if ($session->duration_flagged)
                                                <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-800">
                                                    {{ __('Durasi di bawah batas') }}
                                                </span>
                                            @endif
                                            @if (filled($session->no_show_photo_path))
                                                <a href="{{ route('sessions.no-show-photo.show', $session) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition duration-150 hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple">
                                                    {{ __('Lihat Foto Bukti') }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    @if (filled($session->attendance_note))
                                        <p class="max-w-prose text-xs text-ink-slate/70">
                                            {{ __('Catatan: :note', ['note' => $session->attendance_note]) }}
                                        </p>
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

                                    @if ($canManage)
                                        <button
                                            type="button"
                                            wire:click="selectSession({{ $session->id }})"
                                            @class([
                                                'inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl border px-3.5 py-2 text-xs font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1.5',
                                                'border-deep-violet bg-deep-violet text-white' => $isSelected,
                                                'border-aqila-purple/30 bg-soft-lavender/45 text-deep-violet hover:bg-soft-lavender' => ! $isSelected,
                                            ])
                                        >
                                            {{ $isSelected ? __('Tutup Panel') : __('Kelola Sesi') }}
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($hasSessionMap)
                                <div
                                    wire:key="mentor-session-map-block-{{ $session->id }}-{{ $session->status }}-{{ $latestTracking?->id ?? 0 }}"
                                    x-data="{ openMap: {{ $isDeparting ? 'true' : 'false' }} }"
                                    class="space-y-3"
                                >
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openMap = !openMap"
                                            :aria-expanded="openMap ? 'true' : 'false'"
                                            class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/30 bg-soft-lavender/45 px-3.5 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1.5"
                                        >
                                            <x-portal.icon name="map-pin" size="size-3.5" />
                                            <span x-text="openMap ? '{{ __('Tutup Peta') }}' : @js($mapButtonLabel)"></span>
                                        </button>

                                        @if ($isDeparting)
                                            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">
                                                <span class="size-2 rounded-full bg-emerald-600 ring-4 ring-emerald-500/20" aria-hidden="true"></span>
                                                {{ __('Sedang Berangkat') }}
                                            </span>
                                        @endif
                                    </div>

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
                                                height-class="h-64 sm:h-72"
                                            />
                                        </div>
                                    </template>
                                </div>
                            @endif

                            @if ($isSelected && $canManage)
                                <div class="space-y-4 border-t border-muted-border pt-5">
                                    @if ($session->mentor_response === 'pending' && in_array($session->status, ['scheduled', 'rescheduled'], true))
                                        <div class="space-y-3">
                                            <div>
                                                <label for="response-note-{{ $session->id }}" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Konfirmasi (Opsional)') }}</label>
                                                <textarea
                                                    id="response-note-{{ $session->id }}"
                                                    wire:model="responseNote"
                                                    rows="2"
                                                    class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                                                ></textarea>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <flux:button variant="primary" size="sm" wire:click="acceptSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                    {{ __('Terima Sesi') }}
                                                </flux:button>
                                                <flux:button variant="danger" size="sm" wire:click="rejectSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                                                    {{ __('Tolak Sesi') }}
                                                </flux:button>
                                            </div>
                                        </div>
                                    @elseif ($session->mentor_response === 'accepted')
                                        @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true))
                                            <div
                                                class="space-y-3"
                                                x-data="{
                                                    geoError: '',
                                                    geoBusy: false,
                                                    captureGps() {
                                                        this.geoError = '';
                                                        if (!navigator.geolocation) {
                                                            this.geoError = 'Browser ini tidak mendukung deteksi lokasi GPS. Isi koordinat secara manual di bawah.';
                                                            return;
                                                        }
                                                        this.geoBusy = true;
                                                        navigator.geolocation.getCurrentPosition(
                                                            (pos) => {
                                                                const lat = pos.coords.latitude.toFixed(7);
                                                                const lng = pos.coords.longitude.toFixed(7);
                                                                $wire.set('gpsLat', lat);
                                                                $wire.set('gpsLng', lng);
                                                                window.dispatchEvent(new CustomEvent('portal-map-picker-sync', { detail: { pickerId: 'gps-session-{{ $session->id }}', lat: lat, lng: lng } }));
                                                                this.geoBusy = false;
                                                            },
                                                            () => {
                                                                this.geoError = 'Izin lokasi ditolak atau waktu habis. Silakan pilih titik di peta atau isi koordinat manual.';
                                                                this.geoBusy = false;
                                                            },
                                                            { enableHighAccuracy: true, timeout: 10000 }
                                                        );
                                                    }
                                                }"
                                            >
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="text-sm font-bold text-ink-slate">{{ __('Koordinat GPS Saat Ini') }}</div>
                                                    <button
                                                        type="button"
                                                        x-on:click="captureGps()"
                                                        :disabled="geoBusy"
                                                        class="inline-flex min-h-11 cursor-pointer items-center rounded-xl border border-aqila-purple/25 bg-white px-3.5 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:min-h-9 sm:py-1.5"
                                                    >
                                                        <span x-text="geoBusy ? 'Mengambil GPS...' : 'Ambil Lokasi Perangkat'"></span>
                                                    </button>
                                                </div>
                                                <p x-show="geoError" x-cloak x-text="geoError" role="alert" class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"></p>
                                                <x-portal.map-picker
                                                    wire:key="session-map-picker-{{ $session->id }}"
                                                    picker-id="gps-session-{{ $session->id }}"
                                                    lat-field="gpsLat"
                                                    lng-field="gpsLng"
                                                    :initial-lat="is_numeric($gpsLat) ? $gpsLat : ($latestTracking instanceof SessionTracking ? $latestTracking->lat : null)"
                                                    :initial-lng="is_numeric($gpsLng) ? $gpsLng : ($latestTracking instanceof SessionTracking ? $latestTracking->lng : null)"
                                                    :radius-meters="$hasDest ? 500 : null"
                                                    :radius-center-lat="$destLat"
                                                    :radius-center-lng="$destLng"
                                                    label="{{ __('Pilih atau Geser Titik GPS di Peta') }}"
                                                    height-class="h-64"
                                                />
                                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    <flux:input wire:model="gpsLat" type="text" label="{{ __('Latitude') }}" placeholder="-6.9932000" />
                                                    <flux:input wire:model="gpsLng" type="text" label="{{ __('Longitude') }}" placeholder="110.4203000" />
                                                </div>
                                                @error('coordinates') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                                                <div class="flex flex-wrap gap-2">
                                                    @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                                                        <flux:button size="sm" wire:click="departSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                            {{ __('Mulai Berangkat') }}
                                                        </flux:button>
                                                    @endif

                                                    @if (in_array($session->status, ['departing', 'arrived', 'ongoing'], true))
                                                        <flux:button size="sm" wire:click="saveTracking({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                            {{ __('Simpan Titik GPS') }}
                                                        </flux:button>
                                                    @endif

                                                    @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing'], true))
                                                        <flux:button variant="primary" size="sm" wire:click="arriveSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                            {{ __('Tiba di Lokasi') }}
                                                        </flux:button>
                                                    @endif

                                                    @if ($session->status === 'arrived')
                                                        <flux:button variant="primary" size="sm" wire:click="beginSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                            {{ __('Mulai Sesi') }}
                                                        </flux:button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @if (in_array($session->status, ['arrived', 'ongoing'], true))
                                            <div class="space-y-3 border-t border-muted-border pt-4">
                                                <div class="text-sm font-bold text-ink-slate">{{ __('Absensi & Penyelesaian Sesi') }}</div>

                                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm font-medium text-ink-slate">
                                                    <input type="checkbox" wire:model.live="studentPresent" class="size-4 rounded border-muted-border text-deep-violet focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2" />
                                                    <span>{{ __('Siswa hadir mengikuti sesi') }}</span>
                                                </label>

                                                @if ($studentPresent)
                                                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-slate/80">
                                                        <input type="checkbox" wire:model="earlyFinishApprovedByParent" class="size-4 rounded border-muted-border text-deep-violet focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2" />
                                                        <span>{{ __('Selesai lebih awal atas izin orang tua/wali') }}</span>
                                                    </label>
                                                @else
                                                    <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                                                        <label for="no-show-photo-{{ $session->id }}" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Bukti Siswa Tidak Hadir (JPG/PNG, maks 4 MB)') }}</label>
                                                        <input
                                                            id="no-show-photo-{{ $session->id }}"
                                                            type="file"
                                                            wire:model="noShowPhoto"
                                                            accept=".jpg,.jpeg,.png"
                                                            class="block w-full text-sm text-ink-slate/80 file:me-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple"
                                                        />
                                                        <p wire:loading wire:target="noShowPhoto" class="mt-1.5 text-xs font-medium text-deep-violet" role="status">{{ __('Mengunggah foto...') }}</p>
                                                        @error('no_show_photo') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                                                        @error('noShowPhoto') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                                                    </div>
                                                @endif

                                                <div>
                                                    <label for="attendance-note-{{ $session->id }}" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Absensi / Materi (Opsional)') }}</label>
                                                    <textarea
                                                        id="attendance-note-{{ $session->id }}"
                                                        wire:model="attendanceNote"
                                                        rows="2"
                                                        class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                                                    ></textarea>
                                                </div>

                                                <flux:button variant="primary" size="sm" wire:click="finishSession({{ $session->id }})" wire:loading.attr="disabled" wire:target="finishSession,noShowPhoto" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                                                    <span wire:loading.remove wire:target="finishSession">{{ $studentPresent ? __('Selesaikan Sesi') : __('Catat Tidak Hadir & Selesaikan') }}</span>
                                                    <span wire:loading wire:target="finishSession">{{ __('Menyimpan...') }}</span>
                                                </flux:button>
                                            </div>
                                        @endif
                                    @else
                                        <p class="border-t border-dashed border-muted-border pt-3 text-sm text-ink-slate/70">
                                            {{ __('Penugasan sesi ini sudah ditolak dan menunggu tindak lanjut Admin Pusat.') }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    @endif
</div>
