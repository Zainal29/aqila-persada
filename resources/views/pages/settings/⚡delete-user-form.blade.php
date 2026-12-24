<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-10 border-t border-muted-border pt-8">
    <div class="space-y-4 rounded-2xl border border-rose-200 bg-rose-50/60 p-5">
        <div class="space-y-1">
            <h3 class="text-base font-extrabold tracking-tight text-rose-950">{{ __('Delete account') }}</h3>
            <p class="text-sm leading-relaxed text-rose-900/80">{{ __('Delete your account and all of its resources') }}</p>
        </div>

        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger" class="min-h-10 cursor-pointer" data-test="delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </flux:modal.trigger>
    </div>

    <livewire:pages::settings.delete-user-modal />
</section>
