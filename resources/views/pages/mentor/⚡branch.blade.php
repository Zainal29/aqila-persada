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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Cabang Mandiri & Kelas') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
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
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $branchSuccessMessage }}</p>
        </div>
    @endif

    @if ($classSuccessMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $classSuccessMessage }}</p>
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
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Pengajuan cabang mandiri hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</p>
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
    @elseif ($branch !== null && $branch->status === 'approved')
        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ $branch->name }}</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-3 py-1 text-xs font-bold text-[#2f6e1f]">
                            {{ __('Disetujui') }}
                        </span>
                        @if ($branch->purple_verified_at !== null)
                            <span class="inline-flex items-center rounded-full border border-aqila-purple/30 bg-soft-lavender px-3 py-1 text-xs font-bold text-deep-violet">
                                {{ __('Verifikasi Ungu') }}
                            </span>
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Alamat') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $branch->address }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Kapasitas Maksimal') }}</dt>
                        <dd class="mt-1 font-extrabold text-ink-slate">{{ $branch->capacity }} {{ __('siswa') }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Koordinat') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">{{ $branch->lat }}, {{ $branch->lng }}</dd>
                    </div>
                    @if (filled($branch->schedule_note))
                        <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                            <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Catatan Jadwal') }}</dt>
                            <dd class="mt-1 text-ink-slate/85">{{ $branch->schedule_note }}</dd>
                        </div>
                    @endif
                </dl>

                @if (is_array($branch->photos) && $branch->photos !== [])
                    <div class="flex flex-wrap gap-2.5 border-t border-muted-border pt-4">
                        @foreach ($branch->photos as $index => $photoPath)
                            <a
                                wire:key="branch-photo-{{ $index }}"
                                href="{{ asset('storage/'.$photoPath) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-9 items-center rounded-xl border border-aqila-purple/25 bg-soft-lavender/50 px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                            >
                                {{ __('Foto #:num', ['num' => $index + 1]) }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Ajukan Kelas Reguler Baru') }}</h2>

                @if ($this->regularPackages->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada paket kelas reguler aktif yang tersedia saat ini.') }}
                    </p>
                @else
                    <form wire:submit="submitBranchClass" class="space-y-4">
                        <div>
                            <label for="class-package" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Paket Reguler') }}</label>
                            <select
                                id="class-package"
                                wire:model="packageId"
                                name="package_id"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                            >
                                <option value="">{{ __('Pilih paket reguler') }}</option>
                                @foreach ($this->regularPackages as $package)
                                    <option wire:key="reg-pkg-{{ $package->id }}" value="{{ $package->id }}">
                                        {{ $package->name }} ({{ $package->grade_level }})
                                    </option>
                                @endforeach
                            </select>
                            @error('package_id') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:input wire:model="classTitle" label="{{ __('Judul Kelas') }}" name="title" placeholder="{{ __('Contoh: Kelas Matematika SD Pagi') }}" />
                            @error('title') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <flux:input wire:model="daySchedule" label="{{ __('Jadwal Hari & Jam') }}" name="day_schedule" placeholder="{{ __('Sabtu 09:00') }}" />
                                @error('day_schedule') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <flux:input wire:model="seatCapacity" type="number" min="1" :max="$branch->capacity" label="{{ __('Kapasitas Kursi (maks :max)', ['max' => $branch->capacity]) }}" name="seat_capacity" />
                                @error('seat_capacity') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @error('class') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        @error('branch') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                            {{ __('Ajukan Kelas Reguler') }}
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Daftar Kelas Cabang') }}</h2>

                @if ($this->branchClasses->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada kelas reguler yang diajukan.') }}
                    </p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-muted-border">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-muted-border bg-lavender-gray/70 text-xs font-bold uppercase tracking-wider text-ink-slate/70">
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
                                    @php
                                        $classBadgeClasses = match ($branchClass->status) {
                                            'approved' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                            'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
                                            'closed' => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                                            default => 'border-amber-200 bg-amber-50 text-amber-800',
                                        };
                                    @endphp
                                    <tr wire:key="mentor-branch-class-{{ $branchClass->id }}" class="transition hover:bg-lavender-gray/35">
                                        <td class="px-4 py-3 font-bold text-ink-slate">{{ $branchClass->title }}</td>
                                        <td class="px-4 py-3 text-ink-slate/80">{{ $branchClass->package?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-ink-slate/80">{{ $branchClass->day_schedule }}</td>
                                        <td class="px-4 py-3 font-semibold tabular-nums text-ink-slate">{{ $branchClass->seats_taken }} / {{ $branchClass->seat_capacity }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $classBadgeClasses }}">
                                                {{ match ($branchClass->status) {
                                                    'pending' => 'Menunggu',
                                                    'approved' => 'Disetujui',
                                                    'rejected' => 'Ditolak',
                                                    'closed' => 'Ditutup',
                                                    default => ucfirst($branchClass->status),
                                                } }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-ink-slate/65">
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
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Cabang Mandiri Dicabut') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $branch->rejection_reason ?: __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
                        </p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">
                            {{ $branch->status === 'survey' ? __('Cabang Dalam Tahap Survei') : __('Pengajuan Cabang Menunggu Pemeriksaan') }}
                        </h2>
                        <p class="text-sm leading-relaxed text-amber-900">
                            {{ __('Cabang ":name" di :address sedang diproses Admin Pusat.', ['name' => $branch->name, 'address' => $branch->address]) }}
                        </p>
                    </div>
                </div>
            </div>
        @endif
    @else
        @if ($branch !== null && $branch->status === 'rejected')
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Pengajuan Cabang Ditolak') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $branch->rejection_reason ?: __('Silakan perbarui data cabang dan ajukan ulang.') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $branch !== null && $branch->status === 'rejected' ? __('Ajukan Ulang Cabang Mandiri') : __('Formulir Pengajuan Cabang Mandiri') }}
                </h2>

                <form wire:submit="submitBranch" class="space-y-4">
                    <div>
                        <flux:input wire:model="name" label="{{ __('Nama Cabang') }}" name="name" placeholder="{{ __('Contoh: Cabang Mandiri Cakung') }}" />
                        @error('name') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="address" label="{{ __('Alamat Lengkap Cabang') }}" name="address" />
                        @error('address') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <flux:input wire:model="lat" type="text" label="{{ __('Latitude') }}" name="lat" placeholder="-6.2000000" />
                            @error('lat') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="lng" type="text" label="{{ __('Longitude') }}" name="lng" placeholder="106.8166667" />
                            @error('lng') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="capacity" type="number" min="1" max="100" label="{{ __('Kapasitas Maksimal') }}" name="capacity" />
                            @error('capacity') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="branch-schedule-note" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Catatan Jadwal Operasional (Opsional)') }}</label>
                        <textarea
                            id="branch-schedule-note"
                            wire:model="scheduleNote"
                            rows="3"
                            name="schedule_note"
                            class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                        ></textarea>
                        @error('schedule_note') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                        <label for="branch-photos" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Foto Lokasi Cabang (Maks 5 foto, JPG/PNG/WEBP)') }}</label>
                        <input
                            id="branch-photos"
                            type="file"
                            multiple
                            wire:model="photos"
                            accept=".jpg,.jpeg,.png,.webp"
                            class="block w-full text-sm text-ink-slate/80 file:me-3 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15"
                        />
                        <p wire:loading wire:target="photos" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah foto...') }}</p>
                        @error('photos') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        @error('photos.*') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-muted-border bg-lavender-gray/40 p-3.5 text-sm text-ink-slate/85">
                        <input
                            type="checkbox"
                            wire:model="agreementAccepted"
                            name="agreement_accepted"
                            class="mt-0.5 size-4 shrink-0 rounded border-muted-border text-deep-violet focus:ring-aqila-purple/30"
                        />
                        <span>{{ __('Saya menyetujui komitmen operasional cabang mandiri dan bersedia mengikuti proses survei Admin Pusat.') }}</span>
                    </label>
                    @error('agreement_accepted') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                    @error('branch') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                        {{ $branch !== null && $branch->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Ajukan Cabang Mandiri') }}
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>
