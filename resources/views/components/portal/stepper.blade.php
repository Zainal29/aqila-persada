@props([
    'steps' => [],
])

@php
    $normalizedSteps = array_values($steps);
    $totalSteps = count($normalizedSteps);
@endphp

<ol {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-0']) }}>
    @foreach ($normalizedSteps as $index => $step)
        @php
            $state = $step['state'] ?? 'pending';
            $isFirst = $index === 0;
            $isLast = $index === $totalSteps - 1;
            $prevState = $isFirst ? null : ($normalizedSteps[$index - 1]['state'] ?? 'pending');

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
            $stateSrLabel = match ($state) {
                'done' => __('Selesai: '),
                'current' => __('Langkah aktif: '),
                'danger' => __('Gagal: '),
                default => __('Belum dimulai: '),
            };
            $prevLineClass = $prevState === 'done' ? 'bg-persada-green' : 'bg-muted-border';
            $lineClass = $state === 'done' ? 'bg-persada-green' : 'bg-muted-border';
        @endphp
        <li
            @if ($state === 'current') aria-current="step" @endif
            class="relative flex items-start gap-3 sm:flex-1 sm:flex-col sm:items-center sm:text-center"
        >
            @unless ($isLast)
                <span
                    class="pointer-events-none absolute top-8 -bottom-3 left-4 w-0.5 -translate-x-1/2 sm:hidden {{ $lineClass }}"
                    aria-hidden="true"
                ></span>
            @endunless

            <div class="flex items-center sm:w-full">
                <span
                    class="hidden h-0.5 flex-1 sm:block {{ $isFirst ? 'invisible' : $prevLineClass }}"
                    aria-hidden="true"
                ></span>
                <span class="relative z-10 flex size-8 shrink-0 items-center justify-center rounded-full border-2 text-xs font-extrabold transition {{ $circleClass }}">
                    @if ($state === 'done')
                        <x-portal.icon name="check" size="size-4" />
                    @elseif ($state === 'danger')
                        <x-portal.icon name="x" size="size-4" />
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                <span
                    class="hidden h-0.5 flex-1 sm:block {{ $isLast ? 'invisible' : $lineClass }}"
                    aria-hidden="true"
                ></span>
            </div>

            <div class="min-w-0 sm:mt-2 sm:px-2">
                <p class="text-xs font-bold leading-snug sm:text-sm {{ $labelClass }}">
                    <span class="sr-only">{{ $stateSrLabel }}</span>{{ $step['label'] ?? '-' }}
                </p>
                @if (! empty($step['meta']))
                    <p class="mt-0.5 text-[11px] text-ink-slate/65">{{ $step['meta'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
