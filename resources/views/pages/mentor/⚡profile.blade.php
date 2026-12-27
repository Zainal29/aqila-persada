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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Profil Mentor & Dokumen') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Ajukan profil mengajar, koordinat domisili untuk layanan privat, serta dokumen CV dan sertifikat privat.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @if (session('warning'))
        <div class="flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-semibold text-amber-900 shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <p>{{ session('warning') }}</p>
        </div>
    @endif

    @if ($successMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    @php
        $prof = $this->profile;
    @endphp

    @if ($prof !== null && in_array($prof->status, ['pending', 'approved'], true))
        @if ($prof->status === 'pending')
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Menunggu Verifikasi Admin Pusat') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Pengajuan Anda sedang ditinjau. Anda akan mendapat akses penuh setelah disetujui.') }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-persada-green/35 bg-light-mint/75 p-5 text-[#2f6e1f] shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/80 text-[#2f6e1f]">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-[#235417]">{{ __('Profil Mentor Aktif') }}</h2>
                        <p class="text-sm leading-relaxed text-[#2f6e1f]">{{ __('Akun Anda sudah disetujui untuk mengajar dan dapat mengajukan satu cabang mandiri.') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Ringkasan Profil') }}</h2>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $prof->status === 'approved' ? 'border-persada-green/35 bg-light-mint text-[#2f6e1f]' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                        {{ $prof->status === 'approved' ? __('Disetujui') : __('Menunggu') }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Jenis Layanan') }}</dt>
                        <dd class="mt-1 font-extrabold text-ink-slate">{{ \App\Support\StatusLabel::classType($prof->service_type) }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Radius Layanan Privat') }}</dt>
                        <dd class="mt-1 font-extrabold text-ink-slate">{{ $prof->service_radius_km }} km</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Alamat Domisili') }}</dt>
                        <dd class="mt-1 font-semibold text-ink-slate">{{ $prof->address ?: '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Koordinat Domisili') }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-ink-slate">
                            {{ $prof->home_lat !== null && $prof->home_lng !== null ? $prof->home_lat.', '.$prof->home_lng : '-' }}
                        </dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Dokumen Privat') }}</dt>
                        <dd class="mt-1.5 flex flex-wrap gap-3">
                            @if (filled($prof->cv_path))
                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'cv']) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
                                    {{ __('Lihat CV') }}
                                </a>
                            @else
                                <span class="text-ink-slate/60">{{ __('CV belum diunggah') }}</span>
                            @endif

                            @if (filled($prof->certificate_path))
                                <a href="{{ route('mentor.documents.show', ['mentorProfile' => $prof, 'type' => 'certificate']) }}" target="_blank" rel="noopener" class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
                                    {{ __('Lihat Sertifikat') }}
                                </a>
                            @else
                                <span class="text-ink-slate/60">{{ __('Sertifikat belum diunggah') }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="rounded-xl border border-muted-border bg-lavender-gray/60 p-4 sm:col-span-2">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-slate/65">{{ __('Biodata') }}</dt>
                        <dd class="mt-1 whitespace-pre-line leading-relaxed text-ink-slate/85">{{ $prof->bio ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @else
        @if ($prof !== null && $prof->status === 'rejected')
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Pengajuan Sebelumnya Ditolak') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $prof->rejection_reason ?: __('Silakan perbarui data profil dan dokumen Anda lalu kirim ulang.') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-5 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">
                    {{ $prof !== null && $prof->status === 'rejected' ? __('Ajukan Ulang Profil Mentor') : __('Formulir Pendaftaran Mentor') }}
                </h2>

                <form wire:submit="submit" class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                            @error('phone_wa') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="service-type" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Jenis Layanan') }}</label>
                            <select
                                id="service-type"
                                wire:model="serviceType"
                                name="service_type"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                            >
                                <option value="keduanya">{{ __('Keduanya (Reguler & Privat)') }}</option>
                                <option value="privat">{{ __('Privat') }}</option>
                                <option value="reguler">{{ __('Reguler') }}</option>
                            </select>
                            @error('service_type') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <flux:input wire:model="address" label="{{ __('Alamat Domisili') }}" name="address" placeholder="{{ __('Jl. Contoh No. 10, Jakarta') }}" />
                        @error('address') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <flux:input wire:model="homeLat" type="text" label="{{ __('Latitude') }}" name="home_lat" placeholder="-6.2000000" />
                            @error('home_lat') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="homeLng" type="text" label="{{ __('Longitude') }}" name="home_lng" placeholder="106.8166667" />
                            @error('home_lng') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <flux:input wire:model="serviceRadiusKm" type="number" min="1" max="100" label="{{ __('Radius Layanan (km)') }}" name="service_radius_km" />
                            @error('service_radius_km') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="mentor-bio" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Biodata Singkat & Pengalaman Mengajar') }}</label>
                        <textarea
                            id="mentor-bio"
                            wire:model="bio"
                            rows="4"
                            name="bio"
                            class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                            placeholder="{{ __('Ceritakan latar belakang pendidikan dan pengalaman mengajar Anda.') }}"
                        ></textarea>
                        @error('bio') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                            <label for="mentor-cv" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Upload CV (PDF/JPG/PNG, maks 4 MB)') }}</label>
                            <input
                                id="mentor-cv"
                                type="file"
                                wire:model="cvFile"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="block w-full text-sm text-ink-slate/80 file:me-3 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15"
                            />
                            <p wire:loading wire:target="cvFile" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah CV...') }}</p>
                            @error('cv') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            @error('cvFile') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-xl border border-muted-border bg-lavender-gray/50 p-4">
                            <label for="mentor-certificate" class="mb-2 block text-sm font-semibold text-ink-slate">{{ __('Upload Sertifikat (PDF/JPG/PNG, maks 4 MB)') }}</label>
                            <input
                                id="mentor-certificate"
                                type="file"
                                wire:model="certificateFile"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="block w-full text-sm text-ink-slate/80 file:me-3 file:cursor-pointer file:rounded-xl file:border-0 file:bg-soft-lavender file:px-3.5 file:py-2 file:text-sm file:font-bold file:text-deep-violet hover:file:bg-aqila-purple/15"
                            />
                            <p wire:loading wire:target="certificateFile" class="mt-1.5 text-xs font-medium text-deep-violet">{{ __('Mengunggah sertifikat...') }}</p>
                            @error('certificate') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            @error('certificateFile') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @error('profile')
                        <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                        {{ $prof !== null && $prof->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Kirim Pendaftaran Mentor') }}
                    </flux:button>
                </form>
            </div>
        </section>
    @endif
</div>
