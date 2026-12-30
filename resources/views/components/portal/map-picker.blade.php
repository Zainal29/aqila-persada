@once
    @push('head')
        @vite(['resources/js/portal-map-picker.js'])
    @endpush
@endonce
@props([
    'latField' => 'latitude',
    'lngField' => 'longitude',
    'addressField' => null,
    'initialLat' => null,
    'initialLng' => null,
    'fallbackLat' => -6.9932,
    'fallbackLng' => 110.4203,
    'radiusMeters' => null,
    'radiusCenterLat' => null,
    'radiusCenterLng' => null,
    'radiusInputName' => null,
    'radiusLabel' => null,
    'label' => 'Pilih Lokasi di Peta',
    'pickerId' => null,
    'defaultStyle' => 'street',
    'heightClass' => 'h-72',
])

@php
    $resolvedPickerId = $pickerId ?: ($latField.'-'.$lngField);
    $searchInputId = 'map-search-'.\Illuminate\Support\Str::slug($resolvedPickerId, '-');
    $hasInitialCoord = is_numeric($initialLat)
        && is_numeric($initialLng)
        && (float) $initialLat >= -90
        && (float) $initialLat <= 90
        && (float) $initialLng >= -180
        && (float) $initialLng <= 180;
    $formattedInitLat = $hasInitialCoord ? number_format((float) $initialLat, 7, '.', '') : '';
    $formattedInitLng = $hasInitialCoord ? number_format((float) $initialLng, 7, '.', '') : '';
    $resolvedRadiusMeters = (is_numeric($radiusMeters) && (float) $radiusMeters > 0) ? (int) round((float) $radiusMeters) : null;
    $hasRadiusCenter = is_numeric($radiusCenterLat)
        && is_numeric($radiusCenterLng)
        && (float) $radiusCenterLat >= -90
        && (float) $radiusCenterLat <= 90
        && (float) $radiusCenterLng >= -180
        && (float) $radiusCenterLng <= 180;
@endphp

<div
    {{ $attributes->merge(['class' => 'space-y-2.5 rounded-2xl border border-muted-border bg-lavender-gray/60 p-4']) }}
    x-data="{
        pickerId: @js($resolvedPickerId),
        latField: @js($latField),
        lngField: @js($lngField),
        addressField: @js($addressField),
        lat: @js($formattedInitLat),
        lng: @js($formattedInitLng),
        hasCoord: @js($hasInitialCoord),
        fallbackLat: Number(@js($fallbackLat)),
        fallbackLng: Number(@js($fallbackLng)),
        radiusMeters: @js($resolvedRadiusMeters),
        radiusCenterLat: @js($hasRadiusCenter ? (float) $radiusCenterLat : null),
        radiusCenterLng: @js($hasRadiusCenter ? (float) $radiusCenterLng : null),
        radiusInputName: @js($radiusInputName),
        mapStyle: @js($defaultStyle === 'satellite' ? 'satellite' : 'street'),
        searchQuery: '',
        statusText: '',
        errorText: '',
        mapError: false,
        busy: false,
        _destroyed: false,
        _onReady: null,
        _onSync: null,
        _onRadiusInput: null,
        _radiusInputEl: null,
        _readyTimer: null,
        _searchCtrl: null,
        _reverseCtrl: null,
        _reverseTimer: null,
        _reverseSeq: 0,

        init() {
            this._destroyed = false;

            this._onReady = () => {
                if (this._readyTimer) {
                    clearTimeout(this._readyTimer);
                    this._readyTimer = null;
                }
                this.mountMap();
            };

            this._onSync = (event) => {
                const detail = event.detail ?? {};
                if (detail.pickerId && detail.pickerId !== this.pickerId) return;
                if (detail.lat === undefined || detail.lng === undefined) return;
                this.applyCoords(detail.lat, detail.lng, false, true, 16, false);
                this.statusText = 'Titik lokasi disinkronkan dari perangkat.';
                this.errorText = '';
            };

            window.addEventListener('portal-map-picker:ready', this._onReady);
            window.addEventListener('portal-map-picker-sync', this._onSync);

            if (this.radiusInputName) {
                const selector = '[name=' + JSON.stringify(this.radiusInputName) + ']';
                const scope = this.$el.closest('form');
                this._radiusInputEl = (scope ? scope.querySelector(selector) : null) || document.querySelector(selector);
                if (this._radiusInputEl) {
                    this._onRadiusInput = () => {
                        const km = Number(this._radiusInputEl.value);
                        const isClamped = Number.isFinite(km) && km > 100;
                        const meters = Number.isFinite(km) && km > 0 ? Math.min(km, 100) * 1000 : 0;
                        this.radiusMeters = meters > 0 ? meters : null;
                        this.$refs.mapContainer?.__portalMapCtrl?.setRadius(meters, true);
                        if (isClamped) {
                            this.statusText = 'Pratinjau radius pada peta dibatasi maksimal 100 km.';
                        }
                    };
                    this._radiusInputEl.addEventListener('input', this._onRadiusInput);
                    this._radiusInputEl.addEventListener('change', this._onRadiusInput);
                }
            }

            this.$nextTick(() => {
                if (typeof window.createPortalMap === 'function') {
                    this.mountMap();
                } else {
                    this._readyTimer = setTimeout(() => {
                        if (!this._destroyed && !this.$refs.mapContainer?.__portalMapCtrl) {
                            this.mapError = true;
                        }
                    }, 8000);
                }
            });
        },

        cancelPendingReverse() {
            this._reverseSeq += 1;
            if (this._reverseTimer) {
                clearTimeout(this._reverseTimer);
                this._reverseTimer = null;
            }
            if (this._reverseCtrl) {
                this._reverseCtrl.abort();
                this._reverseCtrl = null;
            }
        },

        destroy() {
            this._destroyed = true;
            this.cancelPendingReverse();
            if (this._searchCtrl) {
                this._searchCtrl.abort();
                this._searchCtrl = null;
            }
            if (this._onReady) window.removeEventListener('portal-map-picker:ready', this._onReady);
            if (this._onSync) window.removeEventListener('portal-map-picker-sync', this._onSync);
            if (this._radiusInputEl && this._onRadiusInput) {
                this._radiusInputEl.removeEventListener('input', this._onRadiusInput);
                this._radiusInputEl.removeEventListener('change', this._onRadiusInput);
            }
            if (this._readyTimer) {
                clearTimeout(this._readyTimer);
                this._readyTimer = null;
            }
            const el = this.$refs.mapContainer;
            if (el?.__portalMapCtrl) {
                el.__portalMapCtrl.destroy();
                delete el.__portalMapCtrl;
            }
        },

        mountMap() {
            const el = this.$refs.mapContainer;
            if (this._destroyed || !el || el.__portalMapCtrl || typeof window.createPortalMap !== 'function') return;

            try {
                this.mapError = false;
                el.__portalMapCtrl = window.createPortalMap(el, {
                    style: this.mapStyle,
                    lat: this.hasCoord ? Number(this.lat) : null,
                    lng: this.hasCoord ? Number(this.lng) : null,
                    fallbackLat: this.fallbackLat,
                    fallbackLng: this.fallbackLng,
                    radiusMeters: this.radiusMeters,
                    radiusCenterLat: this.radiusCenterLat,
                    radiusCenterLng: this.radiusCenterLng,
                    onPick: (lat, lng, reverse) => {
                        this.applyCoords(lat, lng, reverse, false, null, true);
                        this.statusText = reverse && this.addressField
                            ? 'Koordinat diperbarui. Alamat akan disesuaikan otomatis dari peta.'
                            : 'Koordinat diperbarui dari peta.';
                        this.errorText = '';
                    },
                    onReady: () => {
                        if (!this._destroyed) this.mapError = false;
                    },
                    onError: () => {
                        if (!this._destroyed) this.mapError = true;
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

        applyCoords(lat, lng, reverse = false, moveMap = true, zoom = null, writeWire = true) {
            const nLat = Number(lat);
            const nLng = Number(lng);
            if (!Number.isFinite(nLat) || !Number.isFinite(nLng) || nLat < -90 || nLat > 90 || nLng < -180 || nLng > 180) {
                return false;
            }

            this.lat = nLat.toFixed(7);
            this.lng = nLng.toFixed(7);
            this.hasCoord = true;

            if (moveMap) {
                this.$refs.mapContainer?.__portalMapCtrl?.setPosition(nLat, nLng, zoom);
            }

            if (writeWire && typeof this.$wire !== 'undefined') {
                this.$wire.set(this.latField, this.lat, false);
                this.$wire.set(this.lngField, this.lng, false);
            }

            if (reverse && this.addressField) {
                this.reverseGeocode(nLat, nLng);
            }

            return true;
        },

        async searchLocation() {
            const q = this.searchQuery.trim();
            if (!q) return;

            this.cancelPendingReverse();
            if (this._searchCtrl) {
                this._searchCtrl.abort();
            }

            const ctrl = new AbortController();
            this._searchCtrl = ctrl;
            this.busy = true;
            this.errorText = '';
            this.statusText = 'Mencari lokasi...';

            try {
                const res = await fetch(
                    'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=' + encodeURIComponent(q),
                    {
                        headers: { 'Accept-Language': 'id' },
                        signal: ctrl.signal,
                    }
                );

                if (this._destroyed || this._searchCtrl !== ctrl) return;

                if (res.status === 429) {
                    this.statusText = '';
                    this.errorText = 'Terlalu banyak pencarian dalam waktu singkat. Tunggu beberapa detik lalu coba lagi.';
                    return;
                }

                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }

                const data = await res.json();
                if (this._destroyed || this._searchCtrl !== ctrl) return;

                if (Array.isArray(data) && data.length > 0 && this.applyCoords(data[0].lat, data[0].lon, false, true, this.radiusMeters ? null : 16, true)) {
                    if (this.addressField && data[0].display_name && typeof this.$wire !== 'undefined') {
                        this.$wire.set(this.addressField, data[0].display_name, false);
                    }
                    this.statusText = 'Lokasi ditemukan. Geser pin jika belum pas.';
                } else {
                    this.statusText = '';
                    this.errorText = 'Alamat tidak ditemukan. Coba tambahkan nama kota atau kecamatan.';
                }
            } catch (err) {
                if (err?.name === 'AbortError' || this._destroyed) return;
                this.statusText = '';
                this.errorText = 'Gagal mencari alamat. Anda tetap dapat mengklik peta secara langsung.';
            } finally {
                if (this._searchCtrl === ctrl) {
                    this._searchCtrl = null;
                    this.busy = false;
                }
            }
        },

        reverseGeocode(lat, lng) {
            if (!this.addressField) return;

            this.cancelPendingReverse();
            const seq = this._reverseSeq;

            this._reverseTimer = setTimeout(async () => {
                this._reverseTimer = null;
                if (this._destroyed || seq !== this._reverseSeq) return;

                const ctrl = new AbortController();
                this._reverseCtrl = ctrl;

                try {
                    const res = await fetch(
                        'https://nominatim.openstreetmap.org/reverse?format=json&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng),
                        {
                            headers: { 'Accept-Language': 'id' },
                            signal: ctrl.signal,
                        }
                    );
                    if (!res.ok || this._destroyed || seq !== this._reverseSeq) return;
                    const data = await res.json();
                    if (this._destroyed || seq !== this._reverseSeq) return;
                    if (data?.display_name && typeof this.$wire !== 'undefined') {
                        this.$wire.set(this.addressField, data.display_name, false);
                    }
                } catch (err) {
                    if (err?.name !== 'AbortError') {
                        console.warn('Reverse geocode gagal:', err);
                    }
                } finally {
                    if (this._reverseCtrl === ctrl) {
                        this._reverseCtrl = null;
                    }
                }
            }, 450);
        },

        useCurrentLocation() {
            this.errorText = '';
            this.statusText = '';

            if (!navigator.geolocation) {
                this.errorText = 'Browser ini tidak mendukung deteksi lokasi GPS. Klik peta atau isi koordinat manual.';
                return;
            }

            if (!window.isSecureContext) {
                this.errorText = 'Deteksi lokasi membutuhkan HTTPS atau localhost. Buka lewat HTTPS/localhost atau klik peta manual.';
                return;
            }

            this.busy = true;
            this.statusText = 'Mengambil koordinat GPS...';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (this._destroyed) return;
                    this.busy = false;
                    const ok = this.applyCoords(pos.coords.latitude, pos.coords.longitude, true, true, this.radiusMeters ? null : 16, true);
                    if (!ok) {
                        this.statusText = '';
                        this.errorText = 'Koordinat dari perangkat tidak valid. Silakan klik peta manual.';
                        return;
                    }
                    const accuracy = Number.isFinite(pos.coords.accuracy) ? Math.round(pos.coords.accuracy) : null;
                    this.statusText = accuracy !== null
                        ? 'Lokasi GPS terdeteksi (±' + accuracy + ' m). Geser pin jika belum pas.'
                        : 'Koordinat GPS perangkat berhasil digunakan.';
                },
                (err) => {
                    if (this._destroyed) return;
                    this.busy = false;
                    this.statusText = '';

                    if (err?.code === err?.PERMISSION_DENIED) {
                        this.errorText = 'Izin lokasi ditolak di browser. Aktifkan izin lokasi lalu coba lagi atau klik peta manual.';
                    } else if (err?.code === err?.TIMEOUT) {
                        this.errorText = 'Waktu pencarian lokasi GPS habis. Pastikan GPS aktif lalu coba lagi.';
                    } else {
                        this.errorText = 'Lokasi saat ini belum bisa dideteksi. Klik peta atau isi koordinat manual.';
                    }
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 }
            );
        },

        googleMapsUrl() {
            return this.hasCoord
                ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(this.lat + ',' + this.lng)
                : '#';
        },

        radiusBadgeText() {
            if (!this.radiusMeters) return '';
            if (this.radiusMeters >= 1000) {
                return 'Radius ' + (this.radiusMeters / 1000).toFixed(1).replace(/\.0$/, '') + ' km';
            }
            return 'Radius ' + Math.round(this.radiusMeters) + ' m';
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-bold text-ink-slate">{{ $label }}</span>
            <span
                x-show="radiusMeters > 0"
                x-cloak
                class="inline-flex items-center gap-1 rounded-full border border-aqila-purple/25 bg-soft-lavender/70 px-2.5 py-0.5 text-xs font-bold text-deep-violet"
            >
                <span class="inline-block size-2.5 rounded-full border border-dashed border-deep-violet bg-white/60"></span>
                <span x-text="radiusBadgeText()"></span>
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div
                class="inline-flex rounded-xl border border-muted-border bg-white p-0.5"
                role="group"
                aria-label="{{ __('Jenis tampilan peta') }}"
            >
                <button
                    type="button"
                    @click="setMapStyle('street')"
                    :aria-pressed="(mapStyle === 'street').toString()"
                    :class="mapStyle === 'street' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-ink-slate'"
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-lg px-3 py-1 text-xs font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-1 sm:min-h-8 sm:px-2.5"
                >
                    {{ __('Peta Jalan') }}
                </button>
                <button
                    type="button"
                    @click="setMapStyle('satellite')"
                    :aria-pressed="(mapStyle === 'satellite').toString()"
                    :class="mapStyle === 'satellite' ? 'bg-deep-violet text-white shadow-xs' : 'text-ink-slate/75 hover:text-ink-slate'"
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-lg px-3 py-1 text-xs font-bold transition duration-150 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-1 sm:min-h-8 sm:px-2.5"
                >
                    {{ __('Satelit') }}
                </button>
            </div>
            <button
                type="button"
                @click="useCurrentLocation()"
                :disabled="busy"
                class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl border border-aqila-purple/30 bg-soft-lavender px-3 py-1.5 text-xs font-bold text-deep-violet transition duration-150 hover:bg-deep-violet hover:text-white focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60 sm:min-h-9"
            >
                <x-portal.icon name="map-pin" size="size-3.5" />
                <span x-text="busy ? 'Memproses...' : 'Gunakan Lokasi Saya'"></span>
            </button>
        </div>
    </div>

    <div class="flex flex-col gap-2 sm:flex-row">
        <label for="{{ $searchInputId }}" class="sr-only">{{ __('Cari alamat atau lokasi') }}</label>
        <input
            id="{{ $searchInputId }}"
            type="text"
            x-model="searchQuery"
            @keydown.enter.prevent="searchLocation()"
            placeholder="{{ __('Cari jalan, kelurahan, atau kecamatan...') }}"
            class="min-h-11 flex-1 rounded-xl border border-muted-border bg-white px-3.5 py-2 text-sm text-ink-slate outline-none transition duration-150 focus:border-aqila-purple focus-visible:ring-2 focus-visible:ring-aqila-purple/30 sm:min-h-9"
        />
        <button
            type="button"
            @click="searchLocation()"
            :disabled="busy"
            class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-deep-violet px-4 py-2 text-xs font-bold text-white transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 disabled:opacity-60 sm:min-h-9"
        >
            <x-portal.icon name="search" size="size-3.5" />
            {{ __('Cari') }}
        </button>
    </div>

    <div wire:ignore>
        <div
            x-ref="mapContainer"
            class="{{ $heightClass }} w-full overflow-hidden rounded-xl border border-muted-border bg-white"
            role="region"
            aria-label="{{ $label }}"
        ></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-slate/70">
        <span>{{ __('Klik peta atau geser pin ungu untuk menentukan koordinat.') }}</span>
        <div class="flex flex-wrap items-center gap-3">
            <span x-show="hasCoord" x-cloak class="font-semibold tabular-nums text-ink-slate" x-text="lat + ', ' + lng"></span>
            <a
                x-show="hasCoord"
                x-cloak
                :href="googleMapsUrl()"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-11 items-center gap-1 font-bold text-deep-violet hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple sm:min-h-0"
            >
                <span>{{ __('Google Maps') }}</span>
                <x-portal.icon name="external-link" size="size-3.5" />
            </a>
        </div>
    </div>

    <div
        x-show="statusText && !errorText"
        x-cloak
        role="status"
        x-text="statusText"
        class="rounded-xl border border-persada-green/35 bg-light-mint px-3 py-2 text-xs font-semibold text-persada-green-ink"
    ></div>

    <div
        x-show="errorText"
        x-cloak
        role="alert"
        x-text="errorText"
        class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
    ></div>

    <div
        x-show="mapError"
        x-cloak
        role="alert"
        class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900"
    >
        {{ __('Peta tidak dapat dimuat saat ini. Anda tetap bisa mengisi Latitude dan Longitude secara manual di bawah.') }}
    </div>
</div>
