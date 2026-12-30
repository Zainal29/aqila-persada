<x-layouts::auth :title="__('Atur Ulang Kata Sandi')">
    <div class="flex flex-col gap-6">
        <div class="space-y-3 text-center">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-xs font-bold uppercase tracking-wide text-deep-violet">
                {{ __('Pemulihan Akses') }}
            </span>

            <x-auth-header
                :title="__('Atur ulang kata sandi')"
                :description="__('Silakan masukkan kata sandi baru Anda di bawah ini')"
            />
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5 rounded-2xl border border-muted-border/80 bg-lavender-gray/45 p-5">
            @csrf

            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('Alamat email')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Kata sandi baru')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Kata sandi baru')"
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
                :placeholder="__('Ulangi kata sandi baru')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end pt-1">
                <flux:button type="submit" variant="primary" class="min-h-11 w-full cursor-pointer rounded-xl font-semibold" data-test="reset-password-button">
                    {{ __('Simpan kata sandi baru') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
