<?php

use App\Models\MentorProfile;
use App\Models\User;
use App\Services\MentorOperationsService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profil Mentor & Dokumen')] #[Layout('layouts::public')] class extends Component
{
    use WithFileUploads;

    public string $phoneWa = '';

    public string $serviceType = 'keduanya';

    public string $bio = '';

    public string $address = '';

    public string $homeLat = '';

    public string $homeLng = '';

    public int $serviceRadiusKm = 10;

    public mixed $cvFile = null;

    public mixed $certificateFile = null;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user instanceof User && filled($user->phone_wa)) {
            $this->phoneWa = (string) $user->phone_wa;
        }

        $profile = $this->profile;
        if ($profile instanceof MentorProfile && $profile->status === 'rejected') {
            $this->serviceType = $profile->service_type;
            $this->bio = (string) ($profile->bio ?? '');
            $this->address = (string) ($profile->address ?? '');
            $this->homeLat = $profile->home_lat !== null ? (string) $profile->home_lat : '';
            $this->homeLng = $profile->home_lng !== null ? (string) $profile->home_lng : '';
            $this->serviceRadiusKm = (int) $profile->service_radius_km;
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

    public function submit(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $service->applyProfile(
                $user,
                [
                    'phone_wa' => $this->phoneWa !== '' ? $this->phoneWa : null,
                    'service_type' => $this->serviceType,
                    'bio' => $this->bio,
                    'address' => $this->address,
                    'home_lat' => $this->homeLat !== '' ? $this->homeLat : null,
                    'home_lng' => $this->homeLng !== '' ? $this->homeLng : null,
                    'service_radius_km' => $this->serviceRadiusKm,
                ],
                $this->cvFile instanceof UploadedFile ? $this->cvFile : null,
                $this->certificateFile instanceof UploadedFile ? $this->certificateFile : null,
            );
        } catch (AuthorizationException $exception) {
            $this->addError('profile', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->cvFile = null;
        $this->certificateFile = null;
        $this->successMessage = 'Pengajuan profil mentor berhasil dikirim dan menunggu pemeriksaan Admin Pusat.';
        unset($this->profile);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Profil Mentor & Dokumen') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Ajukan profil mengajar, koordinat domisili untuk layanan privat, serta dokumen CV dan sertifikat privat.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @php($prof = $this->profile)

    @if ($prof !== null && in_array($prof->status, ['pending', 'approved'], true))
        @if ($prof->status === 'pending')
            <flux:callout variant="warning" icon="clock">
                <flux:callout.heading>{{ __('Menunggu Verifikasi Admin Pusat') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Pengajuan Anda sedang ditinjau. Anda akan mendapat akses penuh setelah disetujui.') }}</flux:callout.text>
            </flux:callout>
        @else
            <flux:callout variant="success" icon="check-badge">
                <flux:callout.heading>{{ __('Profil Mentor Aktif') }}</flux:callout.heading>
                <flux:callout.text>{{ __('Akun Anda sudah disetujui untuk mengajar dan dapat mengajukan satu cabang mandiri.') }}</flux:callout.text>
            </flux:callout>
        @endif

        <section class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Ringkasan Profil') }}</flux:heading>
                <flux:badge :color="$prof->status === 'approved' ? 'green' : 'amber'">
                    {{ $prof->status === 'approved' ? __('Disetujui') : __('Menunggu') }}
                </flux:badge>
            </div>

            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Jenis Layanan') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ ucfirst($prof->service_type) }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Radius Layanan Privat') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $prof->service_radius_km }} km</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Alamat Domisili') }}</dt>
                    <dd class="mt-0.5 font-medium">{{ $prof->address ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Koordinat Domisili') }}</dt>
                    <dd class="mt-0.5 font-medium tabular-nums">
                        {{ $prof->home_lat !== null && $prof->home_lng !== null ? $prof->home_lat.', '.$prof->home_lng : '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Dokumen Privat') }}</dt>
                    <dd class="mt-0.5 flex flex-wrap gap-3">
                        @if (filled($prof->cv_path))
                            <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'cv']) }}" target="_blank" rel="noopener" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                                {{ __('Lihat CV') }}
                            </a>
                        @else
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('CV belum diunggah') }}</span>
                        @endif

                        @if (filled($prof->certificate_path))
                            <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'certificate']) }}" target="_blank" rel="noopener" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                                {{ __('Lihat Sertifikat') }}
                            </a>
                        @else
                            <span class="text-zinc-500 dark:text-zinc-400">{{ __('Sertifikat belum diunggah') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Biodata') }}</dt>
                    <dd class="mt-0.5 whitespace-pre-line">{{ $prof->bio ?: '-' }}</dd>
                </div>
            </dl>
        </section>
    @else
        @if ($prof !== null && $prof->status === 'rejected')
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>{{ __('Pengajuan Sebelumnya Ditolak') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $prof->rejection_reason ?: __('Silakan perbarui data profil dan dokumen Anda lalu kirim ulang.') }}
                </flux:callout.text>
            </flux:callout>
        @endif

        <section class="max-w-2xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">
                {{ $prof !== null && $prof->status === 'rejected' ? __('Ajukan Ulang Profil Mentor') : __('Formulir Pendaftaran Mentor') }}
            </flux:heading>

            <form wire:submit="submit" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                        @error('phone_wa') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="service-type" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Jenis Layanan') }}</label>
                        <select
                            id="service-type"
                            wire:model="serviceType"
                            name="service_type"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                            <option value="keduanya">{{ __('Keduanya (Reguler & Privat)') }}</option>
                            <option value="privat">{{ __('Privat') }}</option>
                            <option value="reguler">{{ __('Reguler') }}</option>
                        </select>
                        @error('service_type') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <flux:input wire:model="address" label="{{ __('Alamat Domisili') }}" name="address" placeholder="{{ __('Jl. Contoh No. 10, Jakarta') }}" />
                    @error('address') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input wire:model="homeLat" type="text" label="{{ __('Latitude') }}" name="home_lat" placeholder="-6.2000000" />
                        @error('home_lat') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="homeLng" type="text" label="{{ __('Longitude') }}" name="home_lng" placeholder="106.8166667" />
                        @error('home_lng') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <flux:input wire:model="serviceRadiusKm" type="number" min="1" max="100" label="{{ __('Radius Layanan (km)') }}" name="service_radius_km" />
                        @error('service_radius_km') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="mentor-bio" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Biodata Singkat & Pengalaman Mengajar') }}</label>
                    <textarea
                        id="mentor-bio"
                        wire:model="bio"
                        rows="4"
                        name="bio"
                        class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        placeholder="{{ __('Ceritakan latar belakang pendidikan dan pengalaman mengajar Anda.') }}"
                    ></textarea>
                    @error('bio') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="mentor-cv" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Upload CV (PDF/JPG/PNG, maks 4 MB)') }}</label>
                        <input
                            id="mentor-cv"
                            type="file"
                            wire:model="cvFile"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-sm text-zinc-700 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                        />
                        <p wire:loading wire:target="cvFile" class="mt-1 text-xs text-zinc-500">{{ __('Mengunggah CV...') }}</p>
                        @error('cv') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('cvFile') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="mentor-certificate" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Upload Sertifikat (PDF/JPG/PNG, maks 4 MB)') }}</label>
                        <input
                            id="mentor-certificate"
                            type="file"
                            wire:model="certificateFile"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-sm text-zinc-700 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-800 dark:file:text-zinc-200"
                        />
                        <p wire:loading wire:target="certificateFile" class="mt-1 text-xs text-zinc-500">{{ __('Mengunggah sertifikat...') }}</p>
                        @error('certificate') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('certificateFile') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                @error('profile')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    {{ $prof !== null && $prof->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Kirim Pendaftaran Mentor') }}
                </flux:button>
            </form>
        </section>
    @endif
</div>
