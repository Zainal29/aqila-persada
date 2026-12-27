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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Jadwal & Sesi Mentor') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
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
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Akses Terkunci') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Daftar jadwal mengajar hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <div class="inline-flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-2 shadow-xs">
            <button
                type="button"
                wire:click="setFilter('active')"
                @class([
                    'inline-flex min-h-10 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $statusFilter === 'active',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'active',
                ])
            >
                {{ __('Aktif') }}
            </button>
            <button
                type="button"
                wire:click="setFilter('completed')"
                @class([
                    'inline-flex min-h-10 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $statusFilter === 'completed',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'completed',
                ])
            >
                {{ __('Riwayat Selesai / Batal') }}
            </button>
            <button
                type="button"
                wire:click="setFilter('all')"
                @class([
                    'inline-flex min-h-10 cursor-pointer items-center rounded-xl px-4 text-sm font-bold transition',
                    'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $statusFilter === 'all',
                    'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => $statusFilter !== 'all',
                ])
            >
                {{ __('Semua') }}
            </button>
        </div>

        @error('session')
            <div class="flex items-start gap-3 rounded-2xl border border-rose-300 bg-rose-50 px-5 py-3.5 text-sm font-semibold text-rose-900 shadow-xs">
                <svg class="mt-0.5 size-5 shrink-0 text-rose-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p>{{ $message }}</p>
            </div>
        @enderror

        @if ($this->sessions->isEmpty())
            <section class="rounded-2xl border border-muted-border bg-white p-6 shadow-xs">
                <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                    {{ __('Belum ada sesi pada filter ini.') }}
                </p>
            </section>
        @else
            <div class="space-y-4">
                @foreach ($this->sessions as $session)
                    @php
                        $order = $session->order;
                        $latestTracking = $session->trackings->sortByDesc('id')->first();
                        $isSelected = $selectedSessionId === $session->id;
                        $canManage = in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true);
                        $accentBarClasses = match ($session->status) {
                            'completed' => 'from-persada-green via-aqila-purple/70 to-deep-violet/70',
                            'cancelled' => 'from-rose-400 via-rose-300 to-muted-border',
                            default => 'from-deep-violet via-aqila-purple to-persada-green',
                        };
                        $mentorRespClasses = match ($session->mentor_response) {
                            'accepted' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                            'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
                            default => 'border-amber-200 bg-amber-50 text-amber-800',
                        };
                        $sessionStatusClasses = match ($session->status) {
                            'completed', 'ongoing' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                            'departing', 'arrived' => 'border-sky-200 bg-sky-50 text-sky-800',
                            'rescheduled' => 'border-amber-200 bg-amber-50 text-amber-800',
                            'cancelled' => 'border-rose-200 bg-rose-50 text-rose-800',
                            default => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                        };
                    @endphp

                    <section wire:key="mentor-session-{{ $session->id }}" class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
                        <div class="h-1.5 w-full bg-gradient-to-r {{ $accentBarClasses }}"></div>
                        <div class="space-y-4 p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1.5">
                                    <div class="text-base font-extrabold text-ink-slate">
                                        {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                        &bull; {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                    </div>
                                    <div class="text-sm font-medium text-ink-slate/75">
                                        {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }}
                                        &bull; {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                        @if ($order instanceof Order)
                                            &bull; {{ \App\Support\StatusLabel::classType($order->class_type) }} ({{ $order->grade_level }})
                                        @endif
                                    </div>

                                    @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
                                        <div class="text-xs font-medium text-ink-slate/70">
                                            {{ __('Alamat Siswa: :address', ['address' => $order->student_address ?: '-']) }}
                                            @if ($order->student_lat !== null && $order->student_lng !== null)
                                                <span class="tabular-nums text-ink-slate/60">({{ $order->student_lat }}, {{ $order->student_lng }})</span>
                                            @endif
                                        </div>
                                    @elseif ($order instanceof Order && $order->branch !== null)
                                        <div class="text-xs font-medium text-ink-slate/70">
                                            {{ __('Lokasi Cabang: :branch (:address)', ['branch' => $order->branch->name, 'address' => $order->branch->address]) }}
                                        </div>
                                    @endif

                                    @if ($latestTracking instanceof SessionTracking)
                                        <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs text-ink-slate/65">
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
                                            <span class="font-medium">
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
                                                <a href="{{ route('sessions.no-show-photo.show', $session) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
                                                    {{ __('Lihat Foto Bukti') }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif

                                    @if (filled($session->attendance_note))
                                        <p class="text-xs text-ink-slate/65">
                                            {{ __('Catatan: :note', ['note' => $session->attendance_note]) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $mentorRespClasses }}">
                                        {{ \App\Support\StatusLabel::mentorResponse($session->mentor_response) }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $sessionStatusClasses }}">
                                        {{ \App\Support\StatusLabel::classSession($session->status) }}
                                    </span>

                                    @if ($canManage)
                                        <button
                                            type="button"
                                            wire:click="selectSession({{ $session->id }})"
                                            @class([
                                                'inline-flex min-h-9 cursor-pointer items-center justify-center rounded-xl border px-3.5 py-1.5 text-xs font-bold transition',
                                                'border-deep-violet bg-deep-violet text-white shadow-xs' => $isSelected,
                                                'border-aqila-purple/30 bg-soft-lavender/45 text-deep-violet hover:bg-soft-lavender' => ! $isSelected,
                                            ])
                                        >
                                            {{ $isSelected ? __('Tutup Panel') : __('Kelola Sesi') }}
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($isSelected && $canManage)
                                <div class="space-y-4 rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:p-5">
                                    @if ($session->mentor_response === 'pending' && in_array($session->status, ['scheduled', 'rescheduled'], true))
                                        <div class="space-y-3">
                                            <div>
                                                <label for="response-note-{{ $session->id }}" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Konfirmasi (Opsional)') }}</label>
                                                <textarea
                                                    id="response-note-{{ $session->id }}"
                                                    wire:model="responseNote"
                                                    rows="2"
                                                    class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                                                ></textarea>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <flux:button variant="primary" size="sm" wire:click="acceptSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                    {{ __('Terima Sesi') }}
                                                </flux:button>
                                                <flux:button variant="danger" size="sm" wire:click="rejectSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                    {{ __('Tolak Sesi') }}
                                                </flux:button>
                                            </div>
                                        </div>
                                    @elseif ($session->mentor_response === 'accepted')
                                        @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true))
                                            <div class="space-y-3">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="text-sm font-bold text-ink-slate">{{ __('Koordinat GPS Saat Ini') }}</div>
                                                    <button
                                                        type="button"
                                                        x-data
                                                        x-on:click="if (navigator.geolocation) { navigator.geolocation.getCurrentPosition((pos) => { $wire.set('gpsLat', pos.coords.latitude.toFixed(7)); $wire.set('gpsLng', pos.coords.longitude.toFixed(7)); }); }"
                                                        class="inline-flex min-h-8 cursor-pointer items-center rounded-lg border border-aqila-purple/25 bg-white px-3 py-1 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                                                    >
                                                        {{ __('Ambil Lokasi Perangkat') }}
                                                    </button>
                                                </div>
                                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                    <flux:input wire:model="gpsLat" type="text" label="{{ __('Latitude') }}" placeholder="-6.2000000" />
                                                    <flux:input wire:model="gpsLng" type="text" label="{{ __('Longitude') }}" placeholder="106.8166667" />
                                                </div>
                                                @error('coordinates') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                                                <div class="flex flex-wrap gap-2">
                                                    @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                                                        <flux:button size="sm" wire:click="departSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                            {{ __('Mulai Berangkat') }}
                                                        </flux:button>
                                                    @endif

                                                    @if (in_array($session->status, ['departing', 'arrived', 'ongoing'], true))
                                                        <flux:button size="sm" wire:click="saveTracking({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                            {{ __('Simpan Titik GPS') }}
                                                        </flux:button>
                                                    @endif

                                                    @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing'], true))
                                                        <flux:button variant="primary" size="sm" wire:click="arriveSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                            {{ __('Tiba di Lokasi') }}
                                                        </flux:button>
                                                    @endif

                                                    @if ($session->status === 'arrived')
                                                        <flux:button variant="primary" size="sm" wire:click="beginSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                            {{ __('Mulai Sesi') }}
                                                        </flux:button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif

                                        @if (in_array($session->status, ['arrived', 'ongoing'], true))
                                            <div class="space-y-3 border-t border-muted-border pt-4">
                                                <div class="text-sm font-bold text-ink-slate">{{ __('Absensi & Penyelesaian Sesi') }}</div>

                                                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-ink-slate">
                                                    <input type="checkbox" wire:model.live="studentPresent" class="size-4 rounded border-muted-border text-deep-violet focus:ring-aqila-purple/30" />
                                                    <span>{{ __('Siswa hadir mengikuti sesi') }}</span>
                                                </label>

                                                @if ($studentPresent)
                                                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-slate/80">
                                                        <input type="checkbox" wire:model="earlyFinishApprovedByParent" class="size-4 rounded border-muted-border text-deep-violet focus:ring-aqila-purple/30" />
                                                        <span>{{ __('Selesai lebih awal atas izin orang tua/wali') }}</span>
                                                    </label>
                                                @else
                                                    <div class="rounded-xl border border-muted-border bg-white p-4">
                                                        <label for="no-show-photo-{{ $session->id }}" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Bukti Siswa Tidak Hadir (JPG/PNG, maks 4 MB)') }}</label>
                                                        <input
                                                            id="no-show-photo-{{ $session->id }}"
                                                            type="file"
                                                            wire:model="noShowPhoto"
                                                            accept=".jpg,.jpeg,.png"
                                                            class="block w-full text-sm text-ink-slate/80 file:me-3 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15"
                                                        />
                                                        <p wire:loading wire:target="noShowPhoto" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah foto...') }}</p>
                                                        @error('no_show_photo') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                                                        @error('noShowPhoto') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                                                    </div>
                                                @endif

                                                <div>
                                                    <label for="attendance-note-{{ $session->id }}" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Absensi / Materi (Opsional)') }}</label>
                                                    <textarea
                                                        id="attendance-note-{{ $session->id }}"
                                                        wire:model="attendanceNote"
                                                        rows="2"
                                                        class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                                                    ></textarea>
                                                </div>

                                                <flux:button variant="primary" size="sm" wire:click="finishSession({{ $session->id }})" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                                    {{ $studentPresent ? __('Selesaikan Sesi') : __('Catat Tidak Hadir & Selesaikan') }}
                                                </flux:button>
                                            </div>
                                        @endif
                                    @else
                                        <p class="rounded-xl border border-dashed border-muted-border bg-white/70 px-4 py-3 text-sm text-ink-slate/70">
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
