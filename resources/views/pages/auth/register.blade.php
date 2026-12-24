<x-layouts::auth :title="__('Daftar Akun')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Buat akun baru')"
            :description="__('Lengkapi data di bawah untuk membuat akun Aqila Persada')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5">
            @csrf

            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Nama lengkap')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Nama lengkap')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Alamat email')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@contoh.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Kata sandi')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Kata sandi')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Konfirmasi kata sandi')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Ulangi kata sandi')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end pt-1">
                <flux:button type="submit" variant="primary" class="min-h-11 w-full cursor-pointer" data-test="register-user-button">
                    {{ __('Buat akun') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 text-center text-sm text-ink-slate/70 rtl:space-x-reverse">
            <span>{{ __('Sudah punya akun?') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-deep-violet transition hover:text-aqila-purple hover:underline">
                {{ __('Masuk') }}
            </a>
        </div>
    </div>
</x-layouts::auth>
