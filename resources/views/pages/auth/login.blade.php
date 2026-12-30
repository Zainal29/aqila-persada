<x-layouts::auth :title="__('Masuk')">
    <div class="flex flex-col gap-5">
        <x-auth-header
            :title="__('Masuk ke akun Anda')"
            :description="__('Lanjutkan jadwal belajar, pesanan, atau rapor siswa.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        @error('google')
            <flux:callout variant="danger" icon="exclamation-triangle" :text="$message" />
        @enderror

        <div class="flex flex-col gap-2.5">
            <flux:button
                href="{{ route('auth.google.redirect') }}"
                variant="outline"
                class="min-h-11 w-full cursor-pointer justify-center gap-2.5 rounded-xl border-muted-border bg-white font-semibold text-ink-slate hover:bg-lavender-gray"
            >
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09Z" />
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23Z" />
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84Z" />
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53Z" />
                </svg>
                <span>{{ __('Lanjutkan dengan Google') }}</span>
            </flux:button>

            <x-passkey-verify
                :label="__('Masuk dengan passkey')"
                :loading-label="__('Memverifikasi...')"
                :show-separator="false"
            />
        </div>

        <flux:separator text="{{ __('atau gunakan email') }}" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf

            <flux:input
                name="email"
                :label="__('Alamat email')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@contoh.com"
            />

            <flux:field>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <flux:label for="password">{{ __('Kata sandi') }}</flux:label>
                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center rounded-md text-xs font-semibold text-deep-violet transition hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet sm:min-h-0"
                        >
                            {{ __('Lupa kata sandi?') }}
                        </a>
                    @endif
                </div>

                <flux:input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Masukkan kata sandi')"
                    viewable
                />

                <flux:error name="password" />
            </flux:field>

            <div class="pt-0.5">
                <flux:checkbox name="remember" :label="__('Ingat saya di perangkat ini')" :checked="old('remember')" />
            </div>

            <flux:button variant="primary" type="submit" class="mt-1 min-h-11 w-full cursor-pointer rounded-xl font-semibold" data-test="login-button">
                {{ __('Masuk') }}
            </flux:button>
        </form>

        <div class="border-t border-muted-border/70 pt-4 text-center text-sm text-ink-slate/70">
            <span>{{ __('Belum punya akun?') }}</span>
            <a href="{{ route('register') }}" wire:navigate class="ml-1 inline-flex min-h-11 items-center rounded-md font-semibold text-deep-violet transition hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet sm:min-h-0">
                {{ __('Daftar sekarang') }}
            </a>
        </div>
    </div>
</x-layouts::auth>