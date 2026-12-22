<x-layouts::public :title="__('Verifikasi Rapor QR')">
    <div class="mx-auto max-w-xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
                <flux:heading size="xl">{{ __('Verifikasi Rapor Resmi') }}</flux:heading>
                <flux:text class="text-zinc-600 dark:text-zinc-400">
                    {{ __('Halaman validasi keaslian dokumen rapor belajar Aqila Persada.') }}
                </flux:text>
            </div>
            <flux:badge color="green" size="lg">
                {{ __('Valid') }}
            </flux:badge>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Nama Siswa') }}</dt>
                    <dd class="mt-1 font-semibold">{{ $studentName }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Jenjang') }}</dt>
                    <dd class="mt-1 font-medium">{{ $gradeLevel }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tanggal Terbit') }}</dt>
                    <dd class="mt-1 font-medium">{{ $issuedAt->format('d M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Status Pesanan') }}</dt>
                    <dd class="mt-1 font-medium capitalize">{{ str_replace('_', ' ', $orderStatus) }}</dd>
                </div>
            </dl>
        </div>

        <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
            {{ __('Demi menjaga privasi, data kontak, alamat rumah, dan koordinat lokasi siswa tidak ditampilkan pada halaman verifikasi publik ini.') }}
        </flux:text>
    </div>
</x-layouts::public>
