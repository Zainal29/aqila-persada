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
            ->orderBy('grade_level')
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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Cabang Mandiri & Kelas') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Satu mentor dapat mengelola maksimal satu cabang mandiri dan membuka kelas reguler setelah cabang disetujui.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @php($prof = $this->profile)
    @php($branch = $this->branch)

    @if ($branchSuccessMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $branchSuccessMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($classSuccessMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $classSuccessMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Pengajuan cabang mandiri hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</flux:callout.text>
        </flux:callout>
        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Buka Profil Mentor') }}
            </flux:button>
        </div>
    @elseif ($branch !== null && $branch->status === 'approved')
        <section class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">{{ $branch->name }}</flux:heading>
                <div class="flex items-center gap-2">
                    <flux:badge color="green">{{ __('Disetujui') }}</flux:badge>
                    @if ($branch->purple_verified_at !== null)
                        <flux:badge color="purple">{{ __('Verifikasi Ungu') }}</flux:badge>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Alamat') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $branch->address }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Kapasitas Maksimal') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $branch->capacity }} {{ __('siswa') }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Koordinat') }}</dt>
                    <dd class="mt-0.5 font-medium tabular-nums">{{ $branch->lat }}, {{ $branch->lng }}</dd>
                </div>
                @if (filled($branch->schedule_note))
                    <div class="sm:col-span-2">
                        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Catatan Jadwal') }}</dt>
                        <dd class="mt-0.5">{{ $branch->schedule_note }}</dd>
                    </div>
                @endif
            </dl>

            @if (is_array($branch->photos) && $branch->photos !== [])
                <div class="flex flex-wrap gap-3 pt-2">
                    @foreach ($branch->photos as $index => $photoPath)
                        <a
                            wire:key="branch-photo-{{ $index }}"
                            href="{{ asset('storage/'.$photoPath) }}"
                            target="_blank"
                            rel="noopener"
                            class="text-sm font-medium text-amber-700 hover:underline dark:text-amber-400"
                        >
                            {{ __('Foto #:num', ['num' => $index + 1]) }}
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="max-w-2xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Ajukan Kelas Reguler Baru') }}</flux:heading>

            @if ($this->regularPackages->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada paket kelas reguler aktif yang tersedia saat ini.') }}
                </flux:text>
            @else
                <form wire:submit="submitBranchClass" class="space-y-4">
                    <div>
                        <label for="class-package" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Paket Reguler') }}</label>
                        <select
                            id="class-package"
                            wire:model="packageId"
                            name="package_id"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                            <option value="">{{ __('Pilih paket reguler') }}</option>
                            @foreach ($this->regularPackages as $package)
                                <option wire:key="reg-pkg-{{ $package->id }}" value="{{ $package->id }}">
                                    {{ $package->name }} ({{ $package->grade_level }})
                                </option>
                            @endforeach
                        </select>
                        @error('package_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="classTitle" label="{{ __('Judul Kelas') }}" name="title" placeholder="{{ __('Contoh: Kelas Matematika SD Pagi') }}" />
                        @error('title') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <flux:input wire:model="daySchedule" label="{{ __('Jadwal Hari & Jam') }}" name="day_schedule" placeholder="{{ __('Sabtu 09:00') }}" />
                            @error('day_schedule') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="seatCapacity" type="number" min="1" :max="$branch->capacity" label="{{ __('Kapasitas Kursi (maks :max)', ['max' => $branch->capacity]) }}" name="seat_capacity" />
                            @error('seat_capacity') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @error('class') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    @error('branch') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ __('Ajukan Kelas Reguler') }}
                    </flux:button>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Daftar Kelas Cabang') }}</flux:heading>

            @if ($this->branchClasses->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada kelas reguler yang diajukan.') }}
                </flux:text>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Judul Kelas') }}</th>
                                <th class="py-2 pe-4">{{ __('Paket') }}</th>
                                <th class="py-2 pe-4">{{ __('Jadwal') }}</th>
                                <th class="py-2 pe-4">{{ __('Kursi') }}</th>
                                <th class="py-2 pe-4">{{ __('Status') }}</th>
                                <th class="py-2">{{ __('Catatan') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($this->branchClasses as $branchClass)
                                <tr wire:key="mentor-branch-class-{{ $branchClass->id }}">
                                    <td class="py-2.5 pe-4 font-medium">{{ $branchClass->title }}</td>
                                    <td class="py-2.5 pe-4">{{ $branchClass->package?->name ?? '-' }}</td>
                                    <td class="py-2.5 pe-4">{{ $branchClass->day_schedule }}</td>
                                    <td class="py-2.5 pe-4 tabular-nums">{{ $branchClass->seats_taken }} / {{ $branchClass->seat_capacity }}</td>
                                    <td class="py-2.5 pe-4">
                                        <flux:badge size="sm" :color="match ($branchClass->status) {
                                            'approved' => 'green',
                                            'rejected' => 'red',
                                            'closed' => 'zinc',
                                            default => 'amber',
                                        }">
                                            {{ match ($branchClass->status) {
                                                'pending' => 'Menunggu',
                                                'approved' => 'Disetujui',
                                                'rejected' => 'Ditolak',
                                                'closed' => 'Ditutup',
                                                default => ucfirst($branchClass->status),
                                            } }}
                                        </flux:badge>
                                    </td>
                                    <td class="py-2.5 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $branchClass->rejection_reason ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @elseif ($branch !== null && in_array($branch->status, ['pending', 'survey', 'revoked'], true))
        @if ($branch->status === 'revoked')
            <flux:callout variant="danger" icon="no-symbol">
                <flux:callout.heading>{{ __('Cabang Mandiri Dicabut') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $branch->rejection_reason ?: __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
                </flux:callout.text>
            </flux:callout>
        @else
            <flux:callout variant="warning" icon="clock">
                <flux:callout.heading>
                    {{ $branch->status === 'survey' ? __('Cabang Dalam Tahap Survei') : __('Pengajuan Cabang Menunggu Pemeriksaan') }}
                </flux:callout.heading>
                <flux:callout.text>
                    {{ __('Cabang ":name" di :address sedang diproses Admin Pusat.', ['name' => $branch->name, 'address' => $branch->address]) }}
                </flux:callout.text>
            </flux:callout>
        @endif
    @else
        @if ($branch !== null && $branch->status === 'rejected')
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>{{ __('Pengajuan Cabang Ditolak') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $branch->rejection_reason ?: __('Silakan perbarui data cabang dan ajukan ulang.') }}
                </flux:callout.text>
            </flux:callout>
        @endif

        <section class="max-w-2xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">
                {{ $branch !== null && $branch->status === 'rejected' ? __('Ajukan Ulang Cabang Mandiri') : __('Formulir Pengajuan Cabang Mandiri') }}
            </flux:heading>

            <form wire:submit="submitBranch" class="space-y-4">
                <div>
                    <flux:input wire:model="name" label="{{ __('Nama Cabang') }}" name="name" placeholder="{{ __('Contoh: Cabang Mandiri Cakung') }}" />
                    @error('name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="address" label="{{ __('Alamat Lengkap Cabang') }}" name="address" />
                    @error('address') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input wire:model="lat" type="text" label="{{ __('Latitude') }}" name="lat" placeholder="-6.2000000" />
                        @error('lat') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="lng" type="text" label="{{ __('Longitude') }}" name="lng" placeholder="106.8166667" />
                        @error('lng') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="capacity" type="number" min="1" max="100" label="{{ __('Kapasitas Maksimal') }}" name="capacity" />
                        @error('capacity') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="branch-schedule-note" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Catatan Jadwal Operasional (Opsional)') }}</label>
                    <textarea
                        id="branch-schedule-note"
                        wire:model="scheduleNote"
                        rows="3"
                        name="schedule_note"
                        class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                    ></textarea>
                    @error('schedule_note') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="branch-photos" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Foto Lokasi Cabang (Maks 5 foto, JPG/PNG/WEBP)') }}</label>
                    <input
                        id="branch-photos"
                        type="file"
                        multiple
                        wire:model="photos"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="block w-full text-sm text-zinc-700 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                    />
                    <p wire:loading wire:target="photos" class="mt-1 text-xs text-zinc-500">{{ __('Mengunggah foto...') }}</p>
                    @error('photos') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    @error('photos.*') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-start gap-2.5 text-sm text-zinc-700 dark:text-zinc-300">
                    <input
                        type="checkbox"
                        wire:model="agreementAccepted"
                        name="agreement_accepted"
                        class="mt-0.5 size-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-950"
                    />
                    <span>{{ __('Saya menyetujui komitmen operasional cabang mandiri dan bersedia mengikuti proses survei Admin Pusat.') }}</span>
                </label>
                @error('agreement_accepted') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                @error('branch') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    {{ $branch !== null && $branch->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Ajukan Cabang Mandiri') }}
                </flux:button>
            </form>
        </section>
    @endif
</div>
