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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Jadwal & Sesi Mentor') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Konfirmasi penugasan, catat perjalanan GPS, absensi kehadiran, dan penyelesaian sesi mengajar.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @php($user = Auth::user())
    @php($prof = $this->profile)

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Daftar jadwal mengajar hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</flux:callout.text>
        </flux:callout>
        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Buka Profil Mentor') }}
            </flux:button>
        </div>
    @else
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" :variant="$statusFilter === 'active' ? 'primary' : 'outline'" wire:click="setFilter('active')">
                {{ __('Aktif') }}
            </flux:button>
            <flux:button size="sm" :variant="$statusFilter === 'completed' ? 'primary' : 'outline'" wire:click="setFilter('completed')">
                {{ __('Riwayat Selesai / Batal') }}
            </flux:button>
            <flux:button size="sm" :variant="$statusFilter === 'all' ? 'primary' : 'outline'" wire:click="setFilter('all')">
                {{ __('Semua') }}
            </flux:button>
        </div>

        @error('session')
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.text>{{ $message }}</flux:callout.text>
            </flux:callout>
        @enderror

        @if ($this->sessions->isEmpty())
            <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada sesi pada filter ini.') }}
                </flux:text>
            </section>
        @else
            <div class="space-y-4">
                @foreach ($this->sessions as $session)
                    @php($order = $session->order)
                    @php($latestTracking = $session->trackings->sortByDesc('id')->first())
                    @php($isSelected = $selectedSessionId === $session->id)
                    @php($canManage = in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true))

                    <section wire:key="mentor-session-{{ $session->id }}" class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="font-semibold">
                                    {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                    · {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                </div>
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $session->scheduled_at->format('d M Y, H:i') }}
                                    · {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                    @if ($order instanceof Order)
                                        · {{ ucfirst($order->class_type) }} ({{ $order->grade_level }})
                                    @endif
                                </div>

                                @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
                                    <div class="text-xs text-zinc-600 dark:text-zinc-400">
                                        {{ __('Alamat Siswa: :address', ['address' => $order->student_address ?: '-']) }}
                                        @if ($order->student_lat !== null && $order->student_lng !== null)
                                            <span class="tabular-nums">({{ $order->student_lat }}, {{ $order->student_lng }})</span>
                                        @endif
                                    </div>
                                @elseif ($order instanceof Order && $order->branch !== null)
                                    <div class="text-xs text-zinc-600 dark:text-zinc-400">
                                        {{ __('Lokasi Cabang: :branch (:address)', ['branch' => $order->branch->name, 'address' => $order->branch->address]) }}
                                    </div>
                                @endif

                                @if ($latestTracking instanceof SessionTracking)
                                    <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        <span class="tabular-nums">
                                            {{ __('GPS terakhir: :lat, :lng', ['lat' => $latestTracking->lat, 'lng' => $latestTracking->lng]) }}
                                            · {{ $latestTracking->recorded_at->format('d M Y, H:i') }}
                                        </span>
                                        @if ($latestTracking->is_out_of_radius)
                                            <flux:badge size="sm" color="red">{{ __('Di luar radius 500 m') }}</flux:badge>
                                        @endif
                                    </div>
                                @endif

                                @if ($session->status === 'completed')
                                    <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        <span>
                                            {{ $session->student_present ? __('Siswa hadir') : __('Siswa tidak hadir') }}
                                            @if ($session->actual_minutes !== null)
                                                · {{ __(':min menit', ['min' => $session->actual_minutes]) }}
                                            @endif
                                        </span>
                                        @if ($session->duration_flagged)
                                            <flux:badge size="sm" color="red">{{ __('Durasi di bawah batas') }}</flux:badge>
                                        @endif
                                        @if (filled($session->no_show_photo_path))
                                            <a href="{{ route('sessions.no-show-photo.show', $session) }}" target="_blank" rel="noopener" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                                                {{ __('Lihat Foto Bukti') }}
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if (filled($session->attendance_note))
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Catatan: :note', ['note' => $session->attendance_note]) }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge size="sm" :color="match ($session->mentor_response) {
                                    'accepted' => 'green',
                                    'rejected' => 'red',
                                    default => 'amber',
                                }">
                                    {{ ucfirst($session->mentor_response) }}
                                </flux:badge>
                                <flux:badge size="sm" :color="match ($session->status) {
                                    'completed', 'ongoing' => 'green',
                                    'departing', 'arrived' => 'blue',
                                    'rescheduled' => 'amber',
                                    'cancelled' => 'red',
                                    default => 'zinc',
                                }">
                                    {{ ucfirst($session->status) }}
                                </flux:badge>

                                @if ($canManage)
                                    <flux:button size="sm" wire:click="selectSession({{ $session->id }})">
                                        {{ $isSelected ? __('Tutup Panel') : __('Kelola Sesi') }}
                                    </flux:button>
                                @endif
                            </div>
                        </div>

                        @if ($isSelected && $canManage)
                            <div class="space-y-4 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950/60">
                                @if ($session->mentor_response === 'pending' && in_array($session->status, ['scheduled', 'rescheduled'], true))
                                    <div class="space-y-3">
                                        <div>
                                            <label for="response-note-{{ $session->id }}" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Catatan Konfirmasi (Opsional)') }}</label>
                                            <textarea
                                                id="response-note-{{ $session->id }}"
                                                wire:model="responseNote"
                                                rows="2"
                                                class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                            ></textarea>
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <flux:button variant="primary" size="sm" wire:click="acceptSession({{ $session->id }})" wire:loading.attr="disabled">
                                                {{ __('Terima Sesi') }}
                                            </flux:button>
                                            <flux:button variant="danger" size="sm" wire:click="rejectSession({{ $session->id }})" wire:loading.attr="disabled">
                                                {{ __('Tolak Sesi') }}
                                            </flux:button>
                                        </div>
                                    </div>
                                @elseif ($session->mentor_response === 'accepted')
                                    @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'], true))
                                        <div class="space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="text-sm font-medium">{{ __('Koordinat GPS Saat Ini') }}</div>
                                                <button
                                                    type="button"
                                                    x-data
                                                    x-on:click="if (navigator.geolocation) { navigator.geolocation.getCurrentPosition((pos) => { $wire.set('gpsLat', pos.coords.latitude.toFixed(7)); $wire.set('gpsLng', pos.coords.longitude.toFixed(7)); }); }"
                                                    class="text-xs font-medium text-amber-700 hover:underline dark:text-amber-400"
                                                >
                                                    {{ __('Ambil Lokasi Perangkat') }}
                                                </button>
                                            </div>
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                <flux:input wire:model="gpsLat" type="text" label="{{ __('Latitude') }}" placeholder="-6.2000000" />
                                                <flux:input wire:model="gpsLng" type="text" label="{{ __('Longitude') }}" placeholder="106.8166667" />
                                            </div>
                                            @error('coordinates') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                                            <div class="flex flex-wrap gap-2">
                                                @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                                                    <flux:button size="sm" wire:click="departSession({{ $session->id }})" wire:loading.attr="disabled">
                                                        {{ __('Mulai Berangkat') }}
                                                    </flux:button>
                                                @endif

                                                @if (in_array($session->status, ['departing', 'arrived', 'ongoing'], true))
                                                    <flux:button size="sm" wire:click="saveTracking({{ $session->id }})" wire:loading.attr="disabled">
                                                        {{ __('Simpan Titik GPS') }}
                                                    </flux:button>
                                                @endif

                                                @if (in_array($session->status, ['scheduled', 'rescheduled', 'departing'], true))
                                                    <flux:button variant="primary" size="sm" wire:click="arriveSession({{ $session->id }})" wire:loading.attr="disabled">
                                                        {{ __('Tiba di Lokasi') }}
                                                    </flux:button>
                                                @endif

                                                @if ($session->status === 'arrived')
                                                    <flux:button variant="primary" size="sm" wire:click="beginSession({{ $session->id }})" wire:loading.attr="disabled">
                                                        {{ __('Mulai Sesi') }}
                                                    </flux:button>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    @if (in_array($session->status, ['arrived', 'ongoing'], true))
                                        <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                                            <div class="text-sm font-medium">{{ __('Absensi & Penyelesaian Sesi') }}</div>

                                            <label class="flex items-center gap-2 text-sm">
                                                <input type="checkbox" wire:model.live="studentPresent" class="size-4 rounded border-zinc-300 dark:border-zinc-700" />
                                                <span>{{ __('Siswa hadir mengikuti sesi') }}</span>
                                            </label>

                                            @if ($studentPresent)
                                                <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                                    <input type="checkbox" wire:model="earlyFinishApprovedByParent" class="size-4 rounded border-zinc-300 dark:border-zinc-700" />
                                                    <span>{{ __('Selesai lebih awal atas izin orang tua/wali') }}</span>
                                                </label>
                                            @else
                                                <div>
                                                    <label for="no-show-photo-{{ $session->id }}" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Foto Bukti Siswa Tidak Hadir (JPG/PNG, maks 4 MB)') }}</label>
                                                    <input
                                                        id="no-show-photo-{{ $session->id }}"
                                                        type="file"
                                                        wire:model="noShowPhoto"
                                                        accept=".jpg,.jpeg,.png"
                                                        class="block w-full text-sm text-zinc-700 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-200 file:px-3 file:py-2 file:text-sm file:font-medium dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                                                    />
                                                    <p wire:loading wire:target="noShowPhoto" class="mt-1 text-xs text-zinc-500">{{ __('Mengunggah foto...') }}</p>
                                                    @error('no_show_photo') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                                                    @error('noShowPhoto') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                                                </div>
                                            @endif

                                            <div>
                                                <label for="attendance-note-{{ $session->id }}" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Catatan Absensi / Materi (Opsional)') }}</label>
                                                <textarea
                                                    id="attendance-note-{{ $session->id }}"
                                                    wire:model="attendanceNote"
                                                    rows="2"
                                                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                                                ></textarea>
                                            </div>

                                            <flux:button variant="primary" size="sm" wire:click="finishSession({{ $session->id }})" wire:loading.attr="disabled">
                                                {{ $studentPresent ? __('Selesaikan Sesi') : __('Catat Tidak Hadir & Selesaikan') }}
                                            </flux:button>
                                        </div>
                                    @endif
                                @else
                                    <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('Penugasan sesi ini sudah ditolak dan menunggu tindak lanjut Admin Pusat.') }}
                                    </flux:text>
                                @endif
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    @endif
</div>
