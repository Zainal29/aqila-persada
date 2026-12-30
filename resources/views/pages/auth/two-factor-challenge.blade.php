<x-layouts::auth :title="__('Verifikasi Dua Faktor')">
    <div class="flex flex-col gap-6">
        <div
            class="relative h-auto w-full"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                code: '',
                recovery_code: '',
                focusOtp() {
                    this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
                },
                init() {
                    if (! this.showRecoveryInput) {
                        this.focusOtp();
                    }
                },
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.code = '';
                    this.recovery_code = '';

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : this.focusOtp();
                    });
                },
            }"
        >
            <div x-show="!showRecoveryInput">
                <x-auth-header
                    :title="__('Kode autentikasi')"
                    :description="__('Masukkan 6 digit kode dari aplikasi autentikator Anda.')"
                />
            </div>

            <div x-show="showRecoveryInput">
                <x-auth-header
                    :title="__('Kode pemulihan')"
                    :description="__('Konfirmasi akses akun menggunakan salah satu kode pemulihan darurat Anda.')"
                />
            </div>

            <form method="POST" action="{{ route('two-factor.login.store') }}">
                @csrf

                <div class="space-y-5 text-center">
                    <div x-show="!showRecoveryInput">
                        <div class="my-5 flex items-center justify-center" x-ref="otp">
                            <flux:otp
                                x-model="code"
                                length="6"
                                name="code"
                                label="Kode OTP"
                                label:sr-only
                                class="mx-auto"
                            />
                        </div>
                    </div>

                    <div x-show="showRecoveryInput">
                        <div class="my-5">
                            <flux:input
                                type="text"
                                name="recovery_code"
                                x-ref="recovery_code"
                                x-bind:required="showRecoveryInput"
                                autocomplete="one-time-code"
                                x-model="recovery_code"
                            />
                        </div>

                        @error('recovery_code')
                            <p role="alert" class="mt-1 text-sm font-medium text-rose-700">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <flux:button
                        variant="primary"
                        type="submit"
                        class="min-h-11 w-full cursor-pointer rounded-xl font-semibold"
                    >
                        {{ __('Lanjutkan') }}
                    </flux:button>
                </div>

                <div class="mt-5 space-x-1 text-center text-sm leading-5 text-ink-slate/70">
                    <span>{{ __('atau gunakan') }}</span>
                    <button
                        type="button"
                        @click="toggleInput()"
                        class="inline-flex min-h-11 cursor-pointer items-center rounded-md font-semibold text-deep-violet underline underline-offset-2 transition hover:text-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-deep-violet sm:min-h-0"
                    >
                        <span x-show="!showRecoveryInput">{{ __('kode pemulihan') }}</span>
                        <span x-show="showRecoveryInput">{{ __('kode autentikasi') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::auth>
