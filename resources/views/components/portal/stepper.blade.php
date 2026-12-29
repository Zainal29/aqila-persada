@props([
    'steps' => [],
])

<ol {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-2']) }}>
    @foreach ($steps as $index => $step)
        @php
            $state = $step['state'] ?? 'pending';
            $isLast = $index === count($steps) - 1;
            $circleClass = match ($state) {
                'done' => 'border-persada-green bg-persada-green text-ink-slate',
                'current' => 'border-deep-violet bg-deep-violet text-white ring-4 ring-soft-lavender',
                'danger' => 'border-rose-500 bg-rose-500 text-white',
                default => 'border-muted-border bg-white text-ink-slate/55',
            };
            $labelClass = match ($state) {
                'done', 'current' => 'text-ink-slate',
                'danger' => 'text-rose-700',
                default => 'text-ink-slate/55',
            };
            $lineClass = $state === 'done' ? 'bg-persada-green' : 'bg-muted-border';
        @endphp
        <li
            @if ($state === 'current') aria-current="step" @endif
            class="relative flex items-start gap-3 sm:flex-1 sm:flex-col sm:items-center sm:text-center"
        >
            <div class="flex items-center sm:w-full">
                <span class="relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full border-2 text-xs font-extrabold transition sm:mx-auto {{ $circleClass }}">
                    @if ($state === 'done')
                        <x-portal.icon name="check" size="size-4" />
                    @elseif ($state === 'danger')
                        <x-portal.icon name="x" size="size-4" />
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                @unless ($isLast)
                    <span class="hidden h-0.5 flex-1 sm:block {{ $lineClass }}" aria-hidden="true"></span>
                @endunless
            </div>
            <div class="min-w-0 sm:mt-2 sm:px-1">
                <p class="text-xs font-bold leading-snug sm:text-sm {{ $labelClass }}">{{ $step['label'] ?? '-' }}</p>
                @if (! empty($step['meta']))
                    <p class="mt-0.5 text-[11px] text-ink-slate/65">{{ $step['meta'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
