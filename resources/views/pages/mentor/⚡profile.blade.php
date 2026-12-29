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
    @php
        $heroUser = Auth::user();
        $heroAvatarUrl = $heroUser instanceof \App\Models\User ? $heroUser->avatarUrl() : null;
    @endphp
    <section class="relative overflow-hidden rounded-3xl bg-deep-violet px-6 py-7 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div class="max-w-2xl space-y-2">
                <p class="text-xs font-semibold text-light-mint">
                    Portal Mentor
                </p>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('Profil Mentor & Dokumen') }}
                </h1>
                <p class="max-w-prose text-sm leading-relaxed text-white/90">
                    {{ __('Ajukan profil mengajar, koordinat domisili untuk layanan privat, serta dokumen CV dan sertifikat privat.') }}
                </p>
            </div>
            @if ($heroUser instanceof \App\Models\User)
                <div class="flex items-center gap-3 rounded-2xl bg-white/10 p-3 ring-1 ring-white/20">
                    <div class="size-14 shrink-0 overflow-hidden rounded-full bg-white/20 ring-2 ring-white/40">
                        @if ($heroAvatarUrl !== null)
                            <img src="{{ $heroAvatarUrl }}" alt="{{ $heroUser->name }}" class="size-full object-cover">
                        @else
                            <span class="flex size-full items-center justify-center font-display text-lg font-extrabold text-white">
                                {{ $heroUser->initials() }}
                            </span>
                        @endif
                    </div>
                    <a
                        href="{{ route('profile.edit') }}"
                        wire:navigate
                        class="inline-flex min-h-10 items-center rounded-xl bg-white px-3.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                    >
                        {{ __('Ganti Foto Profil') }}
                    </a>
                </div>
            @endif
        </div>
    </section>

    <x-mentor-nav />

    @if (session('warning'))
        <x-portal.alert variant="warning">
            {{ session('warning') }}
        </x-portal.alert>
    @endif

    @if ($successMessage !== null)
        <x-portal.alert variant="success">
            {{ $successMessage }}
        </x-portal.alert>
    @endif

    @php
        $prof = $this->profile;
    @endphp

    @if ($prof !== null && in_array($prof->status, ['pending', 'approved'], true))
        @if ($prof->status === 'pending')
            <x-portal.alert variant="warning" title="{{ __('Menunggu Verifikasi Admin Pusat') }}">
                {{ __('Pengajuan Anda sedang ditinjau. Anda akan mendapat akses penuh setelah disetujui.') }}
            </x-portal.alert>
        @else
            <x-portal.alert variant="success" title="{{ __('Profil Mentor Aktif') }}">
                {{ __('Akun Anda sudah disetujui untuk mengajar dan dapat mengajukan satu cabang mandiri.') }}
            </x-portal.alert>
        @endif

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Ringkasan Profil') }}</h2>
                    <x-portal.status-badge domain="mentor_profile" :status="$prof->status" />
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 border-t border-muted-border pt-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Jenis Layanan') }}</dt>
                        <dd class="mt-1 font-extrabold text-ink-slate">{{ \App\Support\StatusLabel::classType($prof->service_type) }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:border-t-0 sm:pt-0">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Radius Layanan Privat') }}</dt>
                        <dd class="mt-1 font-extrabold tabular-nums text-ink-slate">{{ $prof->service_radius_km }} km</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Alamat Domisili') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $prof->address ?: '-' }}</dd>
                    </div>
                    <div class="border-t border-muted-border pt-3">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Koordinat Domisili') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">
                            {{ $prof->home_lat !== null && $prof->home_lng !== null ? $prof->home_lat.', '.$prof->home_lng : '-' }}
                        </dd>
                    </div>
                    <div class="border-t border-muted-border pt-3">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Dokumen Privat') }}</dt>
                        <dd class="mt-1.5 flex flex-wrap gap-3">
                            @if (filled($prof->cv_path))
                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'cv']) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-bold text-deep-violet transition duration-150 hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple sm:min-h-0">
                                    <span>{{ __('Lihat CV') }}</span>
                                    <x-portal.icon name="external-link" size="size-3.5" />
                                </a>
                            @else
                                <span class="text-ink-slate/65">{{ __('CV belum diunggah') }}</span>
                            @endif

                            @if (filled($prof->certificate_path))
                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'certificate']) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-bold text-deep-violet transition duration-150 hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple sm:min-h-0">
                                    <span>{{ __('Lihat Sertifikat') }}</span>
                                    <x-portal.icon name="external-link" size="size-3.5" />
                                </a>
                            @else
                                <span class="text-ink-slate/65">{{ __('Sertifikat belum diunggah') }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="border-t border-muted-border pt-3 sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-slate/65">{{ __('Biodata') }}</dt>
                        <dd class="mt-1 max-w-prose whitespace-pre-line leading-relaxed text-ink-slate/85">{{ $prof->bio ?: '-' }}</dd>
                    </div>
                </dl>

                <x-portal.map-view
                    wire:key="mentor-profile-map-view-{{ $prof->id }}"
                    :lat="$prof->home_lat"
                    :lng="$prof->home_lng"
                    :popup-text="__('Titik Domisili Mentor')"
                    :radius-meters="$prof->service_radius_km > 0 ? ((int) $prof->service_radius_km * 1000) : null"
                    :radius-label="$prof->service_radius_km > 0 ? __('Radius Layanan :km km', ['km' => $prof->service_radius_km]) : null"
                    label="{{ __('Lokasi Domisili & Radius Layanan') }}"
                />
            </div>
        </section>
    @else
        @if ($prof !== null && $prof->status === 'rejected')
            <x-portal.alert variant="danger" title="{{ __('Pengajuan Sebelumnya Ditolak') }}">
                {{ $prof->rejection_reason ?: __('Silakan perbarui data profil dan dokumen Anda lalu kirim ulang.') }}
            </x-portal.alert>
        @endif

        <section class="max-w-2xl rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-5">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $prof !== null && $prof->status === 'rejected' ? __('Ajukan Ulang Profil Mentor') : __('Formulir Pendaftaran Mentor') }}
                </h2>

                <form wire:submit="submit" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                            @error('phone_wa') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="service-type" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Jenis Layanan') }}</label>
                            <select
                                id="service-type"
                                wire:model="serviceType"
                                name="service_type"
                                class="min-h-11 w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                            >
                                <option value="keduanya">{{ __('Keduanya (Reguler & Privat)') }}</option>
                                <option value="privat">{{ __('Privat') }}</option>
                                <option value="reguler">{{ __('Reguler') }}</option>
                            </select>
                            @error('service_type') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <flux:input wire:model="address" label="{{ __('Alamat Domisili') }}" name="address" placeholder="{{ __('Jl. Contoh No. 10, Semarang') }}" />
                        @error('address') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <x-portal.map-picker
                        wire:key="mentor-profile-map-picker"
                        picker-id="mentor-profile-map"
                        lat-field="homeLat"
                        lng-field="homeLng"
                        address-field="address"
                        :initial-lat="$homeLat"
                        :initial-lng="$homeLng"
                        :radius-meters="is_numeric($serviceRadiusKm) && (int) $serviceRadiusKm > 0 ? ((int) $serviceRadiusKm * 1000) : null"
                        radius-input-name="service_radius_km"
                        label="{{ __('Titik Lokasi Domisili di Peta') }}"
                    />

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <flux:input wire:model="homeLat" type="text" label="{{ __('Latitude') }}" name="home_lat" placeholder="-6.9932000" />
                            @error('home_lat') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="homeLng" type="text" label="{{ __('Longitude') }}" name="home_lng" placeholder="110.4203000" />
                            @error('home_lng') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="serviceRadiusKm" type="number" min="1" max="100" label="{{ __('Radius Layanan (km)') }}" name="service_radius_km" />
                            @error('service_radius_km') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="mentor-bio" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Biodata Singkat & Pengalaman Mengajar') }}</label>
                        <textarea
                            id="mentor-bio"
                            wire:model="bio"
                            rows="4"
                            name="bio"
                            class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                            placeholder="{{ __('Ceritakan latar belakang pendidikan dan pengalaman mengajar Anda.') }}"
                        ></textarea>
                        @error('bio') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                            <label for="mentor-cv" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Upload CV (PDF/JPG/PNG, maks 4 MB)') }}</label>
                            <input
                                id="mentor-cv"
                                type="file"
                                wire:model="cvFile"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="block w-full text-sm text-ink-slate/80 file:me-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple"
                            />
                            <p wire:loading wire:target="cvFile" class="mt-1.5 text-xs font-medium text-deep-violet" role="status">{{ __('Mengunggah CV...') }}</p>
                            @error('cv') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                            @error('cvFile') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                            <label for="mentor-certificate" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Upload Sertifikat (PDF/JPG/PNG, maks 4 MB)') }}</label>
                            <input
                                id="mentor-certificate"
                                type="file"
                                wire:model="certificateFile"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="block w-full text-sm text-ink-slate/80 file:me-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple"
                            />
                            <p wire:loading wire:target="certificateFile" class="mt-1.5 text-xs font-medium text-deep-violet" role="status">{{ __('Mengunggah sertifikat...') }}</p>
                            @error('certificate') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                            @error('certificateFile') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @error('profile')
                        <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p>
                    @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submit,cvFile,certificateFile" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                        <span wire:loading.remove wire:target="submit">{{ $prof !== null && $prof->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Kirim Pendaftaran Mentor') }}</span>
                        <span wire:loading wire:target="submit">{{ __('Mengirim pendaftaran...') }}</span>
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>
