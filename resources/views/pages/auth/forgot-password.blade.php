<x-layouts::auth :title="__('Lupa Kata Sandi')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Lupa kata sandi')"
            :description="__('Masukkan email Anda untuk menerima tautan atur ulang kata sandi')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Alamat email')"
                type="email"
                required
                autofocus
                placeholder="email@contoh.com"
            />

            <flux:button variant="primary" type="submit" class="min-h-11 w-full cursor-pointer rounded-xl font-semibold" data-test="email-password-reset-link-button">
                {{ __('Kirim tautan atur ulang') }}
            </flux:button>
        </form>

        <div class="border-t border-muted-border/70 pt-4 text-center text-sm text-ink-slate/70">
            <span>{{ __('Atau kembali ke halaman') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="ml-1 inline-flex min-h-11 items-center rounded-md font-semibold text-deep-violet transition hover:text-aqila-purple hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet sm:min-h-0">
                {{ __('masuk') }}
            </a>
        </div>
    </div>
</x-layouts::auth>
