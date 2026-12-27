<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::public')] class extends Component {
    public function render()
    {
        return $this->view()->title(__('Appearance settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Tampilan')" :subheading="__('Informasi tema antarmuka akun Anda')">
        <div class="rounded-xl border border-muted-border bg-[#faf8fc] p-4">
            <p class="text-sm font-semibold text-ink-slate">{{ __('Mode terang aktif') }}</p>
            <p class="mt-1 text-xs leading-relaxed text-ink-slate/70">
                {{ __('Seluruh halaman Aqila Persada memakai tampilan terang resmi agar konsisten di semua perangkat.') }}
            </p>
        </div>
    </x-pages::settings.layout>
</section>