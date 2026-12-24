@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5 text-center">
    <h1 class="text-2xl font-extrabold tracking-tight text-ink-slate">{{ $title }}</h1>
    <p class="text-sm leading-relaxed text-ink-slate/70">{{ $description }}</p>
</div>
