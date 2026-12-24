<?php

use Livewire\Component;

new class extends Component {
    //

    public function render()
    {
        return $this->view()->title(__('Appearance settings'));
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">
        <div class="rounded-2xl border border-muted-border bg-lavender-gray/55 p-4">
            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
            </flux:radio.group>
            <p class="mt-3 text-xs leading-relaxed text-ink-slate/65">
                {{ __('Choose your preferred interface theme.') }}
            </p>
        </div>
    </x-pages::settings.layout>
</section>
