<x-layouts::auth :title="__('Verifikasi Email')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Verifikasi email Anda')"
            :description="__('Silakan klik tautan verifikasi yang baru saja kami kirimkan ke alamat email Anda.')"
        />

        @if (session('status') == 'verification-link-sent')
            <div role="status" class="rounded-xl border border-persada-green/30 bg-light-mint px-4 py-3 text-center text-sm font-semibold text-persada-green-ink">
                {{ __('Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.') }}
            </div>
        @endif

        <div class="flex w-full flex-col items-center gap-3">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full">
                @csrf
                <flux:button type="submit" variant="primary" class="min-h-11 w-full cursor-pointer rounded-xl font-semibold">
                    {{ __('Kirim ulang email verifikasi') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <flux:button variant="ghost" type="submit" class="min-h-11 w-full cursor-pointer rounded-xl text-sm text-ink-slate/75" data-test="logout-button">
                    {{ __('Keluar') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
