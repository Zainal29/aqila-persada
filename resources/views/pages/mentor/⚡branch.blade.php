<?php

use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\Package;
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

new #[Title('Cabang Mandiri & Kelas')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $address = '';

    public string $lat = '';

    public string $lng = '';

    public int $capacity = 5;

    public string $scheduleNote = '';

    public bool $agreementAccepted = false;

    /** @var array<int, mixed> */
    public array $photos = [];

    public string $packageId = '';

    public string $classTitle = '';

    public string $daySchedule = '';

    public int $seatCapacity = 1;

    public ?string $branchSuccessMessage = null;

    public ?string $classSuccessMessage = null;

    public function mount(): void
    {
        $branch = $this->branch;
        if ($branch instanceof Branch && $branch->status === 'rejected') {
            $this->name = $branch->name;
            $this->address = $branch->address;
            $this->lat = (string) $branch->lat;
            $this->lng = (string) $branch->lng;
            $this->capacity = (int) $branch->capacity;
            $this->scheduleNote = (string) ($branch->schedule_note ?? '');
        } elseif ($branch instanceof Branch && $branch->status === 'approved') {
            $this->seatCapacity = min(5, max(1, (int) $branch->capacity));
        }
    }

    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->where('user_id', $user->id)->first();
    }

    #[Computed]
    public function branch(): ?Branch
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile) {
            return null;
        }

        return Branch::query()->where('mentor_id', $profile->id)->first();
    }

    /**
     * @return Collection<int, BranchClass>
     */
    #[Computed]
    public function branchClasses(): Collection
    {
        $branch = $this->branch;
        if (! $branch instanceof Branch) {
            return new Collection;
        }

        return BranchClass::query()
            ->with('package')
            ->where('branch_id', $branch->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, Package>
     */
    #[Computed]
    public function regularPackages(): Collection
    {
        return Package::query()
            ->where('class_type', 'reguler')
            ->where('is_active', true)
            ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();
    }

    public function submitBranch(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->branchSuccessMessage = null;

        /** @var list<UploadedFile> $uploadedPhotos */
        $uploadedPhotos = array_values(array_filter(
            $this->photos,
            fn (mixed $item): bool => $item instanceof UploadedFile,
        ));

        try {
            $service->applyBranch(
                $user,
                [
                    'name' => $this->name,
                    'address' => $this->address,
                    'lat' => $this->lat !== '' ? $this->lat : null,
                    'lng' => $this->lng !== '' ? $this->lng : null,
                    'capacity' => $this->capacity,
                    'schedule_note' => $this->scheduleNote,
                    'agreement_accepted' => $this->agreementAccepted,
                ],
                $uploadedPhotos,
            );
        } catch (AuthorizationException $exception) {
            $this->addError('branch', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->photos = [];
        $this->agreementAccepted = false;
        $this->branchSuccessMessage = 'Pengajuan cabang mandiri berhasil dikirim dan menunggu pemeriksaan Admin Pusat.';
        unset($this->branch, $this->branchClasses);
    }

    public function submitBranchClass(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->classSuccessMessage = null;

        try {
            $service->createBranchClass($user, [
                'package_id' => $this->packageId !== '' ? (int) $this->packageId : null,
                'title' => $this->classTitle,
                'day_schedule' => $this->daySchedule,
                'seat_capacity' => $this->seatCapacity,
            ]);
        } catch (AuthorizationException $exception) {
            $this->addError('class', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->packageId = '';
        $this->classTitle = '';
        $this->daySchedule = '';
        $branch = $this->branch;
        $this->seatCapacity = $branch instanceof Branch ? min(5, max(1, (int) $branch->capacity)) : 1;
        $this->classSuccessMessage = 'Pengajuan kelas reguler berhasil dikirim dan menunggu persetujuan Admin Pusat.';
        unset($this->branchClasses);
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
                {{ __('Cabang Mandiri & Kelas') }}
            </h1>
            <p class="max-w-prose text-sm leading-relaxed text-white/90">
                {{ __('Satu mentor dapat mengelola maksimal satu cabang mandiri dan membuka kelas reguler setelah cabang disetujui.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $prof = $this->profile;
        $branch = $this->branch;
    @endphp

    @if ($branchSuccessMessage !== null)
        <x-portal.alert variant="success">
            {{ $branchSuccessMessage }}
        </x-portal.alert>
    @endif

    @if ($classSuccessMessage !== null)
        <x-portal.alert variant="success">
            {{ $classSuccessMessage }}
        </x-portal.alert>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <x-portal.alert variant="warning" title="{{ __('Akses Terkunci') }}">
                {{ __('Pengajuan cabang mandiri hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}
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
    @elseif ($branch !== null && $branch->status === 'approved')
        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $branch->name }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-portal.status-badge domain="branch" :status="$branch->status" />
                        @if ($branch->purple_verified_at !== null)
                            <span
                                class="inline-flex size-7 items-center justify-center text-deep-violet"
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
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 border-t border-muted-border pt-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Alamat') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $branch->address }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:border-t-0 sm:pt-0">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Kapasitas Maksimal') }}</dt>
                        <dd class="mt-1 font-extrabold tabular-nums text-ink-slate">{{ $branch->capacity }} {{ __('siswa') }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:border-t-0 sm:pt-0">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Koordinat') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">{{ $branch->lat }}, {{ $branch->lng }}</dd>
                    </div>
                    @if (filled($branch->schedule_note))
                        <div class="border-t border-muted-border pt-3 sm:col-span-2">
                            <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Catatan Jadwal') }}</dt>
                            <dd class="mt-1 max-w-prose text-ink-slate/85">{{ $branch->schedule_note }}</dd>
                        </div>
                    @endif
                </dl>

                <x-portal.map-view
                    wire:key="mentor-approved-branch-map-{{ $branch->id }}"
                    :lat="$branch->lat"
                    :lng="$branch->lng"
                    :popup-text="$branch->name"
                    :radius-meters="500"
                    radius-label="{{ __('Area Absen 500 m') }}"
                    label="{{ __('Lokasi Cabang di Peta') }}"
                />

                @if (is_array($branch->photos) && $branch->photos !== [])
                    <div class="flex flex-wrap gap-2.5 border-t border-muted-border pt-4">
                        @foreach ($branch->photos as $index => $photoPath)
                            <a
                                wire:key="branch-photo-{{ $index }}"
                                href="{{ asset('storage/'.$photoPath) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-aqila-purple/25 bg-soft-lavender/50 px-3.5 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1.5"
                            >
                                <span>{{ __('Foto #:num', ['num' => $index + 1]) }}</span>
                                <x-portal.icon name="external-link" size="size-3.5" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Ajukan Kelas Reguler Baru') }}</h2>

                @if ($this->regularPackages->isEmpty())
                    <x-portal.empty-state
                        icon="book"
                        title="{{ __('Paket reguler belum tersedia') }}"
                        description="{{ __('Saat ini belum ada paket kelas reguler aktif yang bisa diajukan. Periksa kembali setelah Admin Pusat mengaktifkan paket.') }}"
                    />
                @else
                    <form wire:submit="submitBranchClass" class="space-y-4">
                        <div>
                            <label for="class-package" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Paket Reguler') }}</label>
                            <select
                                id="class-package"
                                wire:model="packageId"
                                name="package_id"
                                class="min-h-11 w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                            >
                                <option value="">{{ __('Pilih paket reguler') }}</option>
                                @foreach ($this->regularPackages as $package)
                                    <option wire:key="reg-pkg-{{ $package->id }}" value="{{ $package->id }}">
                                        {{ $package->name }} ({{ $package->grade_level }})
                                    </option>
                                @endforeach
                            </select>
                            @error('package_id') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:input wire:model="classTitle" label="{{ __('Judul Kelas') }}" name="title" placeholder="{{ __('Contoh: Kelas Matematika SD Pagi') }}" />
                            @error('title') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <flux:input wire:model="daySchedule" label="{{ __('Jadwal Hari & Jam') }}" name="day_schedule" placeholder="{{ __('Sabtu 09:00') }}" />
                                @error('day_schedule') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <flux:input wire:model="seatCapacity" type="number" min="1" :max="$branch->capacity" label="{{ __('Kapasitas Kursi (maks :max)', ['max' => $branch->capacity]) }}" name="seat_capacity" />
                                @error('seat_capacity') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @error('class') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('branch') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitBranchClass" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                            <span wire:loading.remove wire:target="submitBranchClass">{{ __('Ajukan Kelas Reguler') }}</span>
                            <span wire:loading wire:target="submitBranchClass">{{ __('Mengirim pengajuan...') }}</span>
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Daftar Kelas Cabang') }}</h2>

                @if ($this->branchClasses->isEmpty())
                    <x-portal.empty-state
                        icon="calendar"
                        title="{{ __('Belum ada kelas reguler') }}"
                        description="{{ __('Gunakan formulir Ajukan Kelas Reguler Baru di atas untuk membuka jadwal kelas pertama di cabang ini.') }}"
                    />
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-semibold text-ink-slate/70">
                                <tr>
                                    <th class="px-4 py-3">{{ __('Judul Kelas') }}</th>
                                    <th class="px-4 py-3">{{ __('Paket') }}</th>
                                    <th class="px-4 py-3">{{ __('Jadwal') }}</th>
                                    <th class="px-4 py-3">{{ __('Kursi') }}</th>
                                    <th class="px-4 py-3">{{ __('Status') }}</th>
                                    <th class="px-4 py-3">{{ __('Catatan') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-muted-border bg-white">
                                @foreach ($this->branchClasses as $branchClass)
                                    <tr wire:key="mentor-branch-class-{{ $branchClass->id }}" class="transition duration-150 hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">{{ $branchClass->title }}</td>
                                        <td class="px-4 py-3 text-ink-slate/80">{{ $branchClass->package?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 tabular-nums text-ink-slate/80">{{ $branchClass->day_schedule }}</td>
                                        <td class="px-4 py-3 font-semibold tabular-nums text-ink-slate">{{ $branchClass->seats_taken }} / {{ $branchClass->seat_capacity }}</td>
                                        <td class="px-4 py-3">
                                            <x-portal.status-badge domain="branch_class" :status="$branchClass->status" />
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/70">
                                            {{ $branchClass->rejection_reason ?: '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @elseif ($branch !== null && in_array($branch->status, ['pending', 'survey', 'revoked'], true))
        @if ($branch->status === 'revoked')
            <x-portal.alert variant="danger" title="{{ __('Cabang Mandiri Dicabut') }}">
                {{ $branch->rejection_reason ?: __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
            </x-portal.alert>
        @else
            <x-portal.alert
                variant="warning"
                :title="$branch->status === 'survey' ? __('Cabang Dalam Tahap Survei') : __('Pengajuan Cabang Menunggu Pemeriksaan')"
            >
                {{ __('Cabang ":name" di :address sedang diproses Admin Pusat.', ['name' => $branch->name, 'address' => $branch->address]) }}
            </x-portal.alert>
        @endif

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $branch->name }}</h2>
                    <x-portal.status-badge domain="branch" :status="$branch->status" />
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 border-t border-muted-border pt-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Alamat') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $branch->address }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:border-t-0 sm:pt-0">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Kapasitas Maksimal') }}</dt>
                        <dd class="mt-1 font-extrabold tabular-nums text-ink-slate">{{ $branch->capacity }} {{ __('siswa') }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:border-t-0 sm:pt-0">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Koordinat') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">{{ $branch->lat }}, {{ $branch->lng }}</dd>
                    </div>
                    @if (filled($branch->schedule_note))
                        <div class="border-t border-muted-border pt-3 sm:col-span-2">
                            <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Catatan Jadwal') }}</dt>
                            <dd class="mt-1 max-w-prose text-ink-slate/85">{{ $branch->schedule_note }}</dd>
                        </div>
                    @endif
                </dl>

                <x-portal.map-view
                    wire:key="mentor-status-branch-map-{{ $branch->id }}"
                    :lat="$branch->lat"
                    :lng="$branch->lng"
                    :popup-text="$branch->name"
                    :radius-meters="500"
                    radius-label="{{ __('Area Absen 500 m') }}"
                    label="{{ __('Lokasi Cabang di Peta') }}"
                />

                @if (is_array($branch->photos) && $branch->photos !== [])
                    <div class="flex flex-wrap gap-2.5 border-t border-muted-border pt-4">
                        @foreach ($branch->photos as $index => $photoPath)
                            <a
                                wire:key="branch-status-photo-{{ $index }}"
                                href="{{ asset('storage/'.$photoPath) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-aqila-purple/25 bg-soft-lavender/50 px-3.5 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:py-1.5"
                            >
                                <span>{{ __('Foto #:num', ['num' => $index + 1]) }}</span>
                                <x-portal.icon name="external-link" size="size-3.5" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @else
        @if ($branch !== null && $branch->status === 'rejected')
            <x-portal.alert variant="danger" title="{{ __('Pengajuan Cabang Ditolak') }}">
                {{ $branch->rejection_reason ?: __('Silakan perbarui data cabang dan ajukan ulang.') }}
            </x-portal.alert>
        @endif

        <section class="max-w-2xl rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-5">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $branch !== null && $branch->status === 'rejected' ? __('Ajukan Ulang Cabang Mandiri') : __('Formulir Pengajuan Cabang Mandiri') }}
                </h2>

                <form wire:submit="submitBranch" class="space-y-4">
                    <div>
                        <flux:input wire:model="name" label="{{ __('Nama Cabang') }}" name="name" placeholder="{{ __('Contoh: Cabang Mandiri Cakung') }}" />
                        @error('name') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="address" label="{{ __('Alamat Lengkap Cabang') }}" name="address" />
                        @error('address') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <x-portal.map-picker
                        wire:key="mentor-branch-map-picker"
                        picker-id="mentor-branch-map"
                        lat-field="lat"
                        lng-field="lng"
                        address-field="address"
                        :initial-lat="$lat"
                        :initial-lng="$lng"
                        label="{{ __('Titik Lokasi Cabang di Peta') }}"
                    />

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <flux:input wire:model="lat" type="text" label="{{ __('Latitude') }}" name="lat" placeholder="-6.9932000" />
                            @error('lat') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="lng" type="text" label="{{ __('Longitude') }}" name="lng" placeholder="110.4203000" />
                            @error('lng') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="capacity" type="number" min="1" max="100" label="{{ __('Kapasitas Maksimal') }}" name="capacity" />
                            @error('capacity') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="branch-schedule-note" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Jadwal Operasional (Opsional)') }}</label>
                        <textarea
                            id="branch-schedule-note"
                            wire:model="scheduleNote"
                            rows="3"
                            name="schedule_note"
                            class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                        ></textarea>
                        @error('schedule_note') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                        <label for="branch-photos" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Lokasi Cabang (Maks 5 foto, JPG/PNG/WEBP)') }}</label>
                        <input
                            id="branch-photos"
                            type="file"
                            multiple
                            wire:model="photos"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full text-sm text-ink-slate/80 file:me-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple"
                        />
                        <p wire:loading wire:target="photos" class="mt-1.5 text-xs font-medium text-deep-violet" role="status">{{ __('Mengunggah foto...') }}</p>
                        @if (count($photos) > 0)
                            <p class="mt-1.5 text-xs font-medium text-ink-slate/75 tabular-nums">{{ __(':count foto siap dikirim.', ['count' => count($photos)]) }}</p>
                        @endif
                        @error('photos') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('photos.*') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex min-h-11 cursor-pointer items-start gap-3 border-t border-muted-border pt-4 text-sm text-ink-slate/85">
                        <input
                            type="checkbox"
                            wire:model="agreementAccepted"
                            name="agreement_accepted"
                            class="mt-0.5 size-4 shrink-0 rounded border-muted-border text-deep-violet focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                        />
                        <span>{{ __('Saya menyetujui komitmen operasional cabang mandiri dan bersedia mengikuti proses survei Admin Pusat.') }}</span>
                    </label>
                    @error('agreement_accepted') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                    @error('branch') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitBranch,photos" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                        <span wire:loading.remove wire:target="submitBranch">{{ $branch !== null && $branch->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Ajukan Cabang Mandiri') }}</span>
                        <span wire:loading wire:target="submitBranch">{{ __('Mengirim pengajuan...') }}</span>
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>
