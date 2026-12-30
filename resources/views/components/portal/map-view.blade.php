@once
    @push('head')
        @vite(['resources/js/portal-map-picker.js'])
    @endpush
@endonce

@props([
    'lat' => null,
    'lng' => null,
    'label' => 'Peta Lokasi',
    'popupText' => null,
    'markerColor' => '#6b2380',
    'secondaryLat' => null,
    'secondaryLng' => null,
    'secondaryLabel' => 'GPS Terakhir',
    'secondaryPopupText' => null,
    'secondaryColor' => '#16a34a',
    'radiusMeters' => null,
    'radiusLabel' => null,
    'isDeparting' => false,
    'showRouteLine' => true,
    'zoom' => 16,
    'defaultStyle' => 'street',
    'heightClass' => 'h-72 sm:h-80',
])

@php
    $isValidCoord = static fn (mixed $vLat, mixed $vLng): bool => is_numeric($vLat)
        && is_numeric($vLng)
        && (float) $vLat >= -90
        && (float) $vLat <= 90
        && (float) $vLng >= -180
        && (float) $vLng <= 180;

    $hasRawPrimary = $isValidCoord($lat, $lng);
    $hasRawSecondary = $isValidCoord($secondaryLat, $secondaryLng);
    $hasAnyCoord = $hasRawPrimary || $hasRawSecondary;
    $resolvedRadiusMeters = (is_numeric($radiusMeters) && (float) $radiusMeters > 0) ? (int) round((float) $radiusMeters) : null;
    $hasRadius = $hasRawPrimary && $resolvedRadiusMeters !== null;
    $resolvedRadiusText = $hasRadius
        ? (filled($radiusLabel) ? $radiusLabel : ($resolvedRadiusMeters >= 1000
            ? 'Radius '.str_replace('.0', '', number_format($resolvedRadiusMeters / 1000, 1, '.', '')).' km'
            : 'Radius '.$resolvedRadiusMeters.' m'))
        : null;

    if ($hasRawPrimary) {
        $formattedPrimaryLat = number_format((float) $lat, 7, '.', '');
        $formattedPrimaryLng = number_format((float) $lng, 7, '.', '');
        $pPopup = $popupText;
        $pColor = $markerColor;
        $pLabel = $label;
        $hasSecondary = $hasRawSecondary;
        $formattedSecondaryLat = $hasSecondary ? number_format((float) $secondaryLat, 7, '.', '') : '';
        $formattedSecondaryLng = $hasSecondary ? number_format((float) $secondaryLng, 7, '.', '') : '';
        $sPopup = $secondaryPopupText;
        $sColor = $isDeparting ? '#16a34a' : $secondaryColor;
        $sLabel = $secondaryLabel;
    } elseif ($hasRawSecondary) {
        $formattedPrimaryLat = number_format((float) $secondaryLat, 7, '.', '');
        $formattedPrimaryLng = number_format((float) $secondaryLng, 7, '.', '');
        $pPopup = $secondaryPopupText;
        $pColor = $isDeparting ? '#16a34a' : $secondaryColor;
        $pLabel = $secondaryLabel;
        $hasSecondary = false;
        $formattedSecondaryLat = '';
        $formattedSecondaryLng = '';
        $sPopup = null;
        $sColor = $secondaryColor;
        $sLabel = $secondaryLabel;
    } else {
        $formattedPrimaryLat = '';
        $formattedPrimaryLng = '';
        $pPopup = null;
        $pColor = $markerColor;
        $pLabel = $label;
        $hasSecondary = false;
        $formattedSecondaryLat = '';
        $formattedSecondaryLng = '';
        $sPopup = null;
        $sColor = $secondaryColor;
        $sLabel = $secondaryLabel;
    }

    $distanceMeters = null;
    $distanceLabel = null;
    $isInsideRadius = null;
    if ($hasSecondary) {
        $earthRadius = 6371008.8;
        $dLat = deg2rad((float) $formattedSecondaryLat - (float) $formattedPrimaryLat);
        $dLng = deg2rad((float) $formattedSecondaryLng - (float) $formattedPrimaryLng);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad((float) $formattedPrimaryLat))
            * cos(deg2rad((float) $formattedSecondaryLat))
            * sin($dLng / 2) ** 2;
        $distanceMeters = (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a))));
        $distanceLabel = $distanceMeters >= 1000
            ? str_replace('.', ',', number_format($distanceMeters / 1000, 1, '.', '')).' km'
            : $distanceMeters.' m';
        if ($hasRadius) {
            $isInsideRadius = $distanceMeters <= $resolvedRadiusMeters;
        }
    }

    $googleMapsUrl = $hasAnyCoord
        ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($formattedPrimaryLat.','.$formattedPrimaryLng)
        : null;
    $directionsUrl = $hasSecondary
        ? 'https://www.google.com/maps/dir/?api=1&origin='.rawurlencode($formattedSecondaryLat.','.$formattedSecondaryLng).'&destination='.rawurlencode($formattedPrimaryLat.','.$formattedPrimaryLng)
        : null;
@endphp

@if (! $hasAnyCoord)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-2.5 rounded-2xl border border-muted-border bg-lavender-gray/60 p-4 text-sm text-ink-slate/70']) }}>
        <div class="flex items-center gap-2.5">
            <x-portal.icon name="map-pin" size="size-4" class="shrink-0 opacity-70" />
            <span>{{ __('Koordinat peta belum tersedia untuk ditampilkan.') }}</span>
        </div>
        @if ($isDeparting)
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">
                <span class="size-2 rounded-full bg-emerald-600 ring-4 ring-emerald-500/20" aria-hidden="true"></span>
                {{ __('Sedang Berangkat') }}
            </span>
        @endif
    </div>
@else
    <div
        {{ $attributes->merge(['class' => 'space-y-3 rounded-2xl border border-muted-border bg-lavender-gray/60 p-4']) }}
        x-data="{
            lat: Number(@js($formattedPrimaryLat)),
            lng: Number(@js($formattedPrimaryLng)),
            latText: @js($formattedPrimaryLat),
            lngText: @js($formattedPrimaryLng),
            popupText: @js($pPopup),
            markerColor: @js($pColor),
            hasSecondary: @js($hasSecondary),
            secondaryLat: @js($hasSecondary ? (float) $formattedSecondaryLat : null),
            secondaryLng: @js($hasSecondary ? (float) $formattedSecondaryLng : null),
            secondaryPopupText: @js($hasSecondary ? $sPopup : null),
            secondaryColor: @js($sColor),
            secondaryPulse: @js((bool) $isDeparting),
            radiusMeters: @js($hasRadius ? $resolvedRadiusMeters : null),
            showRouteLine: @js((bool) $showRouteLine),
            zoom: Number(@js($zoom)),
            mapStyle: @js($defaultStyle === 'satellite' ? 'satellite' : 'street'),
            copied: false, _copyTimer: null, copyFailed: false,
            mapError: false,
            _onReady: null,
            _readyTimer: null,

            init() {
                this._onReady = () => {
                    if (this._readyTimer) {
                        clearTimeout(this._readyTimer);
                        this._readyTimer = null;
                    }
                    this.mountMap();
                };

                window.addEventListener('portal-map-picker:ready', this._onReady);

                this.$nextTick(() => {
                    if (typeof window.createPortalMap === 'function') {
                        this.mountMap();
                    } else {
                        this._readyTimer = setTimeout(() => {
                            if (!this.$refs.mapContainer?.__portalMapCtrl) {
                                this.mapError = true;
                            }
                        }, 8000);
                    }
                });
            },

            destroy() {
                if (this._onReady) window.removeEventListener('portal-map-picker:ready', this._onReady);
                if (this._readyTimer) clearTimeout(this._readyTimer); if (this._copyTimer) clearTimeout(this._copyTimer);
                const el = this.$refs.mapContainer;
                if (el?.__portalMapCtrl) {
                    el.__portalMapCtrl.destroy();
                    delete el.__portalMapCtrl;
                }
            },

            mountMap() {
                const el = this.$refs.mapContainer;
                if (!el || el.__portalMapCtrl || typeof window.createPortalMap !== 'function') return;

                try {
                    this.mapError = false;
                    el.__portalMapCtrl = window.createPortalMap(el, {
                        readonly: true,
                        style: this.mapStyle,
                        lat: this.lat,
                        lng: this.lng,
                        zoom: this.zoom,
                        popupText: this.popupText,
                        markerColor: this.markerColor,
                        secondaryLat: this.hasSecondary ? this.secondaryLat : null,
                        secondaryLng: this.hasSecondary ? this.secondaryLng : null,
                        secondaryPopupText: this.hasSecondary ? this.secondaryPopupText : null,
                        secondaryColor: this.secondaryColor,
                        secondaryPulse: this.secondaryPulse,
                        radiusMeters: this.radiusMeters,
                        showRouteLine: this.showRouteLine,
                        onReady: () => {
                            this.mapError = false;
                        },
                        onError: () => {
                            this.mapError = true;
                        },
                    });
                } catch {
                    this.mapError = true;
                }
            },

            setMapStyle(mode) {
                if (!['street', 'satellite'].includes(mode) || mode === this.mapStyle) return;
                this.mapStyle = mode;
                this.mapError = false;
                this.$refs.mapContainer?.__portalMapCtrl?.setStyle(mode);
            },

            copyCoords() {
                const text = this.latText + ', ' + this.lngText;
                if (navigator.clipboard?.writeText) {
                    navigator.clipboard.writeText(text).then(() => {
                        clearTimeout(this._copyTimer); this.copyFailed = false; this.copied = true;
                        this._copyTimer = setTimeout(() => { this.copied = false; }, 1800);
                    }).catch((err) => { console.warn('Gagal menyalin koordinat:', err); clearTimeout(this._copyTimer); this.copied = false; this.copyFailed = true; this._copyTimer = setTimeout(() => { this.copyFailed = false; }, 2200); });
                }
            }
        }"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-xl bg-soft-lavender text-deep-violet">
                    <x-portal.icon name="map-pin" size="size-4" />
                </span>
                <span class="text-xs font-semibold text-ink-slate/75">{{ $label }}</span>
                @if ($isDeparting)
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                        <span class="size-2 rounded-full bg-emerald-600 ring-4 ring-emerald-500/20" aria-hidden="true"></span>
                        {{ __('Berangkat') }}
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-muted-border bg-white p-0.5 shadow-xs" role="group" aria-label="{{ __('Jenis tampilan peta') }}">
                    <button
                        type="button"
                        @click="setMapStyle('street')" :aria-pressed="(mapStyle === 'street').toString()"
                        :class="mapStyle === 'street' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-ink-slate'"
                        class="inline-flex min-h-11 cursor-pointer items-center rounded-lg px-3 py-1 text-xs font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-1 sm:min-h-8 sm:px-2.5"
                    >
                        {{ __('Peta Jalan') }}
                    </button>
                    <button
                        type="button"
                        @click="setMapStyle('satellite')" :aria-pressed="(mapStyle === 'satellite').toString()"
                        :class="mapStyle === 'satellite' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-ink-slate'"
                        class="inline-flex min-h-11 cursor-pointer items-center rounded-lg px-3 py-1 text-xs font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-1 sm:min-h-8 sm:px-2.5"
                    >
                        {{ __('Satelit') }}
                    </button>
                </div>

                <button
                    type="button"
                    @click="copyCoords()"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-muted-border bg-white px-3 py-1.5 text-xs font-bold text-ink-slate/85 shadow-xs transition duration-150 hover:bg-soft-lavender/60 hover:text-deep-violet focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:px-2.5"
                >
                    <span x-text="copied ? 'Tersalin' : (copyFailed ? 'Gagal' : 'Salin')"></span>
                </button>

                @if ($directionsUrl !== null)
                    <a
                        href="{{ $directionsUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-persada-green/35 bg-light-mint px-3 py-1.5 text-xs font-bold text-persada-green-ink transition duration-150 hover:bg-persada-green/20 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:px-2.5"
                    >
                        <span>{{ __('Rute') }}</span>
                        <x-portal.icon name="external-link" size="size-3.5" />
                    </a>
                @endif

                @if ($googleMapsUrl !== null)
                    <a
                        href="{{ $googleMapsUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-deep-violet px-3 py-1.5 text-xs font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9"
                    >
                        <span>{{ __('Google Maps') }}</span>
                        <x-portal.icon name="external-link" size="size-3.5" />
                    </a>
                @endif
            </div>
        </div>

        <div class="relative">
            @if ($isDeparting)
                <div class="pointer-events-none absolute top-3 left-3 z-10 flex max-w-[calc(100%-4rem)] flex-wrap items-center gap-1.5">
                    @if ($hasSecondary)
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300 bg-white/95 px-3 py-1 text-xs font-bold text-emerald-800 shadow-sm">
                            <span class="size-2 rounded-full bg-emerald-600 ring-4 ring-emerald-500/20" aria-hidden="true"></span>
                            <span>{{ __('Sedang Berangkat') }}</span>
                            @if ($distanceLabel !== null)
                                <span class="tabular-nums text-emerald-700">&bull; {{ $distanceLabel }}</span>
                            @endif
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-full border border-amber-300 bg-white/95 px-3 py-1 text-xs font-bold text-amber-900 shadow-sm">
                            <span class="size-2 rounded-full bg-amber-600 ring-4 ring-amber-500/20" aria-hidden="true"></span>
                            <span>{{ __('Berangkat: titik GPS belum dikirim') }}</span>
                        </span>
                    @endif
                </div>
            @endif

            <div wire:ignore>
                <div
                    x-ref="mapContainer"
                    class="{{ $heightClass }} w-full overflow-hidden rounded-xl border border-muted-border bg-white"
                    role="region"
                    aria-label="{{ $label }}"
                ></div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-slate/75">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                <span class="inline-flex items-center gap-1.5 font-semibold">
                    <span class="size-2.5 rounded-full" style="background-color: {{ $pColor }};"></span>
                    <span>{{ $pLabel }}:</span>
                    <span class="tabular-nums text-ink-slate">{{ $formattedPrimaryLat }}, {{ $formattedPrimaryLng }}</span>
                </span>
                @if ($hasSecondary)
                    <span class="inline-flex items-center gap-1.5 font-semibold">
                        <span class="size-2.5 rounded-full" style="background-color: {{ $sColor }};"></span>
                        <span>{{ $sLabel }}:</span>
                        <span class="tabular-nums text-ink-slate">{{ $formattedSecondaryLat }}, {{ $formattedSecondaryLng }}</span>
                    </span>
                @endif
                @if ($hasRadius && $resolvedRadiusText !== null)
                    <span class="inline-flex items-center gap-1.5 font-semibold text-deep-violet">
                        <span class="inline-block size-3 rounded-full border-2 border-dashed border-deep-violet bg-soft-lavender/70"></span>
                        <span>{{ $resolvedRadiusText }}</span>
                    </span>
                @endif
            </div>

            @if ($distanceLabel !== null)
                <span @class([
                    'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold tabular-nums',
                    'border-persada-green/35 bg-light-mint text-persada-green-ink' => $isInsideRadius === true,
                    'border-rose-200 bg-rose-50 text-rose-800' => $isInsideRadius === false,
                    'border-muted-border bg-white text-ink-slate' => $isInsideRadius === null,
                ])>
                    @if ($isInsideRadius === true)
                        {{ __('Jarak :dist (di dalam radius)', ['dist' => $distanceLabel]) }}
                    @elseif ($isInsideRadius === false)
                        {{ __('Jarak :dist (di luar radius)', ['dist' => $distanceLabel]) }}
                    @else
                        {{ __('Jarak :dist', ['dist' => $distanceLabel]) }}
                    @endif
                </span>
            @endif
        </div>

        <div
            x-show="mapError"
            x-cloak
            role="alert"
            class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
        >
            {{ __('Peta tidak dapat dimuat saat ini. Gunakan tombol Google Maps di atas untuk membuka titik lokasi.') }}
        </div>
    </div>
@endif