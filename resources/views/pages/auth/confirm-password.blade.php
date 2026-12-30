<x-layouts::auth :title="__('Konfirmasi Kata Sandi')">
    <div class="flex flex-col gap-6">
        <div class="space-y-3 text-center">
            <span class="inline-flex items-center rounded-full bg-soft-lavender px-3 py-1 text-xs font-bold uppercase tracking-wide text-deep-violet">
                {{ __('Keamanan Akun') }}
            </span>

            <x-auth-header
                :title="__('Konfirmasi kata sandi')"
                :description="__('Area ini dilindungi. Mohon konfirmasi kata sandi Anda sebelum melanjutkan.')"
            />
        </div>

        <x-auth-session-status class="text-center" :status="session('status')" />

        <div class="flex flex-col gap-5 rounded-2xl border border-muted-border/80 bg-lavender-gray/45 p-5">
            <x-passkey-verify
                options-route="passkey.confirm-options"
                submit-route="passkey.confirm"
                :label="__('Konfirmasi dengan passkey')"
                :loading-label="__('Memverifikasi...')"
                :separator="__('Atau konfirmasi dengan kata sandi')"
            />

            <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-5">
                @csrf

                <flux:input
                    name="password"
                    :label="__('Kata sandi')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Kata sandi')"
                    viewable
                />

                <flux:button variant="primary" type="submit" class="min-h-11 w-full cursor-pointer rounded-xl font-semibold" data-test="confirm-password-button">
                    {{ __('Konfirmasi') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
