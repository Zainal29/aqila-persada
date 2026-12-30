<?php

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Layout('layouts::public')] class extends Component
{
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public mixed $avatar = null;

    public int $avatarInputVersion = 1;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function avatarRules(): array
    {
        return [
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function avatarMessages(): array
    {
        return [
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }

    public function updatedAvatar(): void
    {
        $this->resetErrorBag('avatar');
        unset($this->avatarPreviewUrl);

        if ($this->avatar === null) {
            return;
        }

        try {
            $this->validate($this->avatarRules(), $this->avatarMessages());
        } catch (ValidationException $exception) {
            $this->avatar = null;
            $this->avatarInputVersion++;
            unset($this->avatarPreviewUrl);
            throw $exception;
        }
    }

    private function storeUploadedAvatar(User $user): bool
    {
        if (! $this->avatar instanceof UploadedFile) {
            return false;
        }

        $this->validate($this->avatarRules(), $this->avatarMessages());

        $oldPath = $user->avatar_path;
        $newPath = $this->avatar->store(path: 'avatars', options: 'public');

        if ($newPath === false) {
            $this->addError('avatar', 'Gagal menyimpan foto profil. Silakan coba lagi.');

            return false;
        }

        $user->avatar_path = $newPath;
        $user->save();

        if (filled($oldPath) && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->avatar = null;
        $this->avatarInputVersion++;
        unset($this->avatarPreviewUrl, $this->currentAvatarUrl);

        return true;
    }

    public function saveAvatar(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        if (! $this->avatar instanceof UploadedFile) {
            $this->addError('avatar', 'Pilih file foto terlebih dahulu.');

            return;
        }

        if ($this->storeUploadedAvatar($user)) {
            Flux::toast(variant: 'success', text: __('Foto profil berhasil diperbarui.'));
        }
    }

    public function cancelAvatar(): void
    {
        $this->avatar = null;
        $this->avatarInputVersion++;
        $this->resetErrorBag('avatar');
        unset($this->avatarPreviewUrl);
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $oldPath = $user->avatar_path;
        $user->avatar_path = null;
        $user->save();

        if (filled($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->avatar = null;
        $this->avatarInputVersion++;
        $this->resetErrorBag('avatar');
        unset($this->avatarPreviewUrl, $this->currentAvatarUrl);

        Flux::toast(variant: 'success', text: __('Foto profil dihapus.'));
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate(
            array_merge($this->profileRules($user->id), $this->avatarRules()),
            $this->avatarMessages(),
        );
        unset($validated['avatar']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($this->avatar instanceof UploadedFile && ! $this->storeUploadedAvatar($user)) {
            return;
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function currentAvatarUrl(): ?string
    {
        $user = Auth::user();

        return $user instanceof User ? $user->avatarUrl() : null;
    }

    #[Computed]
    public function avatarPreviewUrl(): ?string
    {
        if (! $this->avatar instanceof TemporaryUploadedFile || ! $this->avatar->isPreviewable()) {
            return null;
        }

        return $this->avatar->temporaryUrl();
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }

    public function render()
    {
        return $this->view()->title(__('Profile settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        @php
            $authUser = Auth::user();
            $displayAvatarUrl = $this->avatarPreviewUrl ?? $this->currentAvatarUrl;
            $inputId = 'profile-avatar-input-'.$avatarInputVersion;
        @endphp

        <div
            class="mb-6 rounded-2xl border border-muted-border bg-white p-5 shadow-xs"
            x-data="{ uploading: false, progress: 0 }"
            x-on:livewire-upload-start="uploading = true; progress = 0"
            x-on:livewire-upload-finish="uploading = false; progress = 100"
            x-on:livewire-upload-cancel="uploading = false; progress = 0"
            x-on:livewire-upload-error="uploading = false; progress = 0"
            x-on:livewire-upload-progress="progress = $event.detail.progress"
        >
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="relative size-20 shrink-0 overflow-hidden rounded-full border-2 border-soft-lavender bg-soft-lavender text-deep-violet shadow-xs">
                    @if ($displayAvatarUrl !== null)
                        <img
                            src="{{ $displayAvatarUrl }}"
                            alt="{{ __('Foto profil :name', ['name' => $authUser?->name ?? 'pengguna']) }}"
                            class="size-full object-cover"
                        >
                    @else
                        <span class="flex size-full items-center justify-center font-display text-2xl font-extrabold uppercase">
                            {{ $authUser?->initials() }}
                        </span>
                    @endif

                    @if ($this->avatarPreviewUrl !== null)
                        <span class="absolute inset-x-0 bottom-0 bg-deep-violet/85 py-0.5 text-center text-[11px] font-bold text-white">
                            Pratinjau
                        </span>
                    @endif
                </div>

                <div class="min-w-0 flex-1 space-y-2.5">
                    <div>
                        <h3 class="text-sm font-extrabold text-ink-slate">{{ __('Foto Profil') }}</h3>
                        <p class="mt-0.5 text-xs text-ink-slate/65">
                            {{ __('Format JPG, PNG, atau WEBP. Maksimal 2 MB.') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            id="{{ $inputId }}"
                            wire:key="{{ $inputId }}"
                            type="file"
                            wire:model="avatar"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="peer sr-only"
                        >
                        <label
                            for="{{ $inputId }}"
                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-xl border border-deep-violet/25 bg-soft-lavender/70 px-4 text-xs font-bold text-deep-violet transition hover:border-deep-violet/50 hover:bg-soft-lavender peer-focus-visible:ring-2 peer-focus-visible:ring-deep-violet peer-focus-visible:ring-offset-2"
                        >
                            <span>{{ $this->currentAvatarUrl !== null ? __('Ganti Foto') : __('Pilih Foto') }}</span>
                        </label>

                        @if ($avatar !== null)
                            <button
                                type="button"
                                wire:click="saveAvatar"
                                wire:loading.attr="disabled"
                                wire:target="avatar,saveAvatar"
                                class="inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-deep-violet px-4 text-xs font-bold text-white transition hover:bg-aqila-purple disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="saveAvatar">{{ __('Simpan Foto') }}</span>
                                <span wire:loading wire:target="saveAvatar">{{ __('Menyimpan...') }}</span>
                            </button>

                            <button
                                type="button"
                                wire:click="cancelAvatar"
                                class="inline-flex min-h-10 cursor-pointer items-center rounded-xl border border-muted-border bg-white px-3.5 text-xs font-bold text-ink-slate/75 transition hover:bg-slate-50"
                            >
                                {{ __('Batal') }}
                            </button>
                        @elseif ($this->currentAvatarUrl !== null)
                            <button
                                type="button"
                                wire:click="removeAvatar"
                                wire:confirm="{{ __('Hapus foto profil Anda?') }}"
                                wire:loading.attr="disabled"
                                wire:target="removeAvatar"
                                class="inline-flex min-h-10 cursor-pointer items-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {{ __('Hapus Foto') }}
                            </button>
                        @endif
                    </div>

                    <div x-show="uploading" x-cloak class="space-y-1">
                        <div class="h-1.5 w-full max-w-xs overflow-hidden rounded-full bg-soft-lavender" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-deep-violet transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                        </div>
                        <p class="text-xs font-semibold text-deep-violet" role="status" x-text="'Mengunggah foto... ' + progress + '%'"></p>
                    </div>

                    <p wire:loading wire:target="avatar" class="text-xs font-semibold text-deep-violet" role="status">
                        {{ __('Memproses foto...') }}
                    </p>

                    @error('avatar')
                        <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <form wire:submit="updateProfileInformation" class="w-full space-y-5">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div class="space-y-3">
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <p>
                            {{ __('Your email address is unverified.') }}

                            <button
                                type="button"
                                class="cursor-pointer font-bold text-deep-violet underline decoration-aqila-purple/50 underline-offset-2 transition hover:text-aqila-purple"
                                wire:click.prevent="resendVerificationNotification"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-3 rounded-xl border border-persada-green/35 bg-light-mint/75 px-4 py-2.5 text-sm font-semibold text-persada-green-ink">
                                {{ __('A new verification link has been sent to your email address.') }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4 pt-1">
                <flux:button variant="primary" type="submit" class="min-h-11 cursor-pointer px-6" data-test="update-profile-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>