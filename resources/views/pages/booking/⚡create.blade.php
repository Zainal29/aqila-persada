<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Pesan Kelas')] #[Layout('layouts::auth.simple')] class extends Component
{
    //
};
?>

<div class="space-y-4 text-center">
    <flux:heading size="xl">{{ __('Pemesanan Kelas') }}</flux:heading>
    <flux:text>
        {{ __('Halaman pemesanan paket belajar sedang disiapkan. Silakan kembali beberapa saat lagi.') }}
    </flux:text>
</div>
