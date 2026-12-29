@php
    $latField = $latField ?? 'home_lat';
    $lngField = $lngField ?? 'home_lng';
    $radiusField = $radiusField ?? 'service_radius_km';
    $label = $label ?? 'Titik Lokasi & Radius Layanan';
    $fallbackLat = isset($fallbackLat) && is_numeric($fallbackLat) ? (float) $fallbackLat : -6.9932;
    $fallbackLng = isset($fallbackLng) && is_numeric($fallbackLng) ? (float) $fallbackLng : 110.4203;
    $heightPx = isset($heightPx) && is_numeric($heightPx) ? max(240, (int) $heightPx) : 360;

    $initialLat = is_callable($get ?? null) ? $get($latField) : ($record?->{$latField} ?? null);
    $initialLng = is_callable($get ?? null) ? $get($lngField) : ($record?->{$lngField} ?? null);
    $initialRadiusKm = $radiusField && is_callable($get ?? null) ? $get($radiusField) : ($radiusField ? ($record?->{$radiusField} ?? null) : null);

    $hasInitialCoord = is_numeric($initialLat)
        && is_numeric($initialLng)
        && (float) $initialLat >= -90
        && (float) $initialLat <= 90
        && (float) $initialLng >= -180
        && (float) $initialLng <= 180;

    $formattedInitLat = $hasInitialCoord ? number_format((float) $initialLat, 6, '.', '') : '';
    $formattedInitLng = $hasInitialCoord ? number_format((float) $initialLng, 6, '.', '') : '';
    $initialRadiusMeters = (is_numeric($initialRadiusKm) && (float) $initialRadiusKm > 0)
        ? (int) round(min((float) $initialRadiusKm, 200) * 1000)
        : 0;

    $statePrefix = 'data.';
    if (isset($schemaComponent) && method_exists($schemaComponent, 'getContainer')) {
        try {
            $containerPath = trim((string) ($schemaComponent->getContainer()?->getStatePath() ?? ''), '.');
            if ($containerPath !== '') {
                $statePrefix = $containerPath . '.';
            }
        } catch (\Throwable) {
            $statePrefix = 'data.';
        }
    }

    $mapConfig = [
        'latStatePath' => $statePrefix . $latField,
        'lngStatePath' => $statePrefix . $lngField,
        'lat' => $formattedInitLat,
        'lng' => $formattedInitLng,
        'hasCoord' => $hasInitialCoord,
        'fallbackLat' => $fallbackLat,
        'fallbackLng' => $fallbackLng,
        'radiusMeters' => $initialRadiusMeters,
        'label' => $label,
    ];
@endphp

@once
    @vite(['resources/js/portal-map-picker.js'])
    <style>
        .aqila-amp-card {
            border: 1px solid #d9d1e0;
            border-radius: 12px;
            background: #f8f6fa;
            padding: 14px;
            color: #2b1335;
        }
        .aqila-amp-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .aqila-amp-title-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .aqila-amp-title {
            font-size: 0.875rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .aqila-amp-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 9999px;
            border: 1px solid rgba(107, 35, 128, 0.28);
            background: #efe6f6;
            color: #4f1d62;
            padding: 2px 10px;
            font-size: 0.75rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .aqila-amp-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .aqila-amp-seg {
            display: inline-flex;
            border: 1px solid #d9d1e0;
            border-radius: 10px;
            background: #ffffff;
            padding: 2px;
        }
        .aqila-amp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid transparent;
            background: transparent;
            color: #2b1335;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .aqila-amp-btn:hover {
            background: #efe6f6;
        }
        .aqila-amp-btn.is-active {
            background: #4f1d62;
            color: #ffffff;
        }
        .aqila-amp-btn-outline {
            border-color: rgba(107, 35, 128, 0.35);
            background: #ffffff;
            color: #4f1d62;
        }
        .aqila-amp-btn-primary {
            background: #4f1d62;
            color: #ffffff;
            border-color: #4f1d62;
            min-height: 40px;
            padding: 0 16px;
        }
        .aqila-amp-btn-primary:hover {
            background: #6b2380;
        }
        .aqila-amp-btn:disabled {
            opacity: 0.6;
            cursor: wait;
        }
        .aqila-amp-search {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }
        .aqila-amp-input {
            flex: 1 1 220px;
            min-height: 40px;
            border: 1px solid #d9d1e0;
            border-radius: 8px;
            background: #ffffff;
            color: #1f1726;
            padding: 0 12px;
            font-size: 0.875rem;
            outline: none;
        }
        .aqila-amp-input:focus {
            border-color: #6b2380;
            box-shadow: 0 0 0 2px rgba(107, 35, 128, 0.2);
        }
        .aqila-amp-canvas {
            width: 100%;
            border-radius: 12px;
            border: 1px solid #d9d1e0;
            overflow: hidden;
            background: #e9e4ee;
        }
        .aqila-amp-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 8px;
            font-size: 0.75rem;
            color: #5c5166;
        }
        .aqila-amp-coords {
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #2b1335;
        }
        .aqila-amp-link {
            font-weight: 700;
            color: #4f1d62;
            text-decoration: none;
        }
        .aqila-amp-link:hover {
            text-decoration: underline;
        }
        .aqila-amp-note {
            margin-top: 8px;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .aqila-amp-note.is-ok {
            background: #e7f6e6;
            color: #1e4b15;
            border: 1px solid rgba(47, 110, 31, 0.3);
        }
        .aqila-amp-note.is-warn {
            background: #fffbeb;
            color: #78350f;
            border: 1px solid #fcd34d;
        }
        .dark .aqila-amp-card {
            background: #18181b;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        .dark .aqila-amp-seg,
        .dark .aqila-amp-input,
        .dark .aqila-amp-btn-outline {
            background: #27272a;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        .dark .aqila-amp-btn {
            color: #e4e4e7;
        }
        .dark .aqila-amp-btn:hover {
            background: #3f3f46;
        }
        .dark .aqila-amp-btn.is-active,
        .dark .aqila-amp-btn-primary {
            background: #7e22ce;
            border-color: #7e22ce;
            color: #ffffff;
        }
        .dark .aqila-amp-badge {
            background: rgba(126, 34, 206, 0.25);
            border-color: rgba(192, 132, 252, 0.35);
            color: #e9d5ff;
        }
        .dark .aqila-amp-canvas {
            border-color: #3f3f46;
            background: #27272a;
        }
        .dark .aqila-amp-foot {
            color: #a1a1aa;
        }
        .dark .aqila-amp-coords {
            color: #f4f4f5;
        }
        .dark .aqila-amp-link {
            color: #d8b4fe;
        }
    </style>
    <script>
        if (typeof window.aqilaAdminMapPicker !== 'function') {
            window.aqilaAdminMapPicker = function (cfg) {
                return {
                    latStatePath: cfg.latStatePath,
                    lngStatePath: cfg.lngStatePath,
                    lat: cfg.lat || '',
                    lng: cfg.lng || '',
                    hasCoord: Boolean(cfg.hasCoord),
                    fallbackLat: Number(cfg.fallbackLat),
                    fallbackLng: Number(cfg.fallbackLng),
                    radiusMeters: Number(cfg.radiusMeters || 0),
                    mapStyle: 'street',
                    searchQuery: '',
                    statusText: '',
                    errorText: '',
                    mapError: false,
                    busy: false,
                    _writingFromMap: false,
                    _onReady: null,
                    _pollTimer: null,
                    _pollCount: 0,
                    _debounceTimer: null,
                    _latEl: null,
                    _lngEl: null,
                    _radiusEl: null,
                    _onCoordInput: null,
                    _onRadiusInput: null,

                    init() {
                        this._onReady = () => {
                            this.stopPolling();
                            this.mountMap();
                        };
                        window.addEventListener('portal-map-picker:ready', this._onReady);

                        const form = this.$root.closest('form') || document;
                        this._latEl = form.querySelector('[data-map-picker-input="lat"]');
                        this._lngEl = form.querySelector('[data-map-picker-input="lng"]');
                        this._radiusEl = form.querySelector('[data-map-picker-input="radius"]');

                        this._onCoordInput = () => {
                            if (this._writingFromMap) return;
                            clearTimeout(this._debounceTimer);
                            this._debounceTimer = setTimeout(() => this.syncFromInputs(), 250);
                        };
                        this._onRadiusInput = () => {
                            this.syncRadiusFromInput();
                        };

                        if (this._latEl) {
                            this._latEl.addEventListener('input', this._onCoordInput);
                            this._latEl.addEventListener('change', this._onCoordInput);
                        }
                        if (this._lngEl) {
                            this._lngEl.addEventListener('input', this._onCoordInput);
                            this._lngEl.addEventListener('change', this._onCoordInput);
                        }
                        if (this._radiusEl) {
                            this._radiusEl.addEventListener('input', this._onRadiusInput);
                            this._radiusEl.addEventListener('change', this._onRadiusInput);
                        }

                        this.$nextTick(() => {
                            if (this._radiusEl && this._radiusEl.value !== '') {
                                const km = Number(this._radiusEl.value);
                                if (Number.isFinite(km) && km >= 0) {
                                    this.radiusMeters = km > 0 ? Math.min(km, 200) * 1000 : 0;
                                }
                            }
                            if (typeof window.createPortalMap === 'function') {
                                this.mountMap();
                            } else {
                                this._pollTimer = setInterval(() => {
                                    this._pollCount++;
                                    if (typeof window.createPortalMap === 'function') {
                                        this.stopPolling();
                                        this.mountMap();
                                    } else if (this._pollCount >= 55) {
                                        this.stopPolling();
                                        if (!this.$refs.mapContainer?.__portalMapCtrl) {
                                            this.mapError = true;
                                        }
                                    }
                                }, 150);
                            }
                        });
                    },

                    stopPolling() {
                        if (this._pollTimer) {
                            clearInterval(this._pollTimer);
                            this._pollTimer = null;
                        }
                    },

                    destroy() {
                        this.stopPolling();
                        clearTimeout(this._debounceTimer);
                        if (this._onReady) window.removeEventListener('portal-map-picker:ready', this._onReady);
                        if (this._latEl && this._onCoordInput) {
                            this._latEl.removeEventListener('input', this._onCoordInput);
                            this._latEl.removeEventListener('change', this._onCoordInput);
                        }
                        if (this._lngEl && this._onCoordInput) {
                            this._lngEl.removeEventListener('input', this._onCoordInput);
                            this._lngEl.removeEventListener('change', this._onCoordInput);
                        }
                        if (this._radiusEl && this._onRadiusInput) {
                            this._radiusEl.removeEventListener('input', this._onRadiusInput);
                            this._radiusEl.removeEventListener('change', this._onRadiusInput);
                        }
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
                                style: this.mapStyle,
                                lat: this.hasCoord ? Number(this.lat) : null,
                                lng: this.hasCoord ? Number(this.lng) : null,
                                fallbackLat: this.fallbackLat,
                                fallbackLng: this.fallbackLng,
                                radiusMeters: this.radiusMeters > 0 ? this.radiusMeters : null,
                                onPick: (lat, lng) => {
                                    this.applyCoords(lat, lng, false);
                                    this.statusText = 'Koordinat diperbarui dari peta. Klik Simpan untuk menyimpan.';
                                    this.errorText = '';
                                },
                                onReady: () => {
                                    this.mapError = false;
                                    setTimeout(() => window.dispatchEvent(new Event('resize')), 150);
                                },
                                onError: () => {
                                    this.mapError = true;
                                },
                            });
                            setTimeout(() => window.dispatchEvent(new Event('resize')), 250);
                        } catch (err) {
                            this.mapError = true;
                        }
                    },

                    applyCoords(lat, lng, moveMap = true, zoom = null) {
                        const nLat = Number(lat);
                        const nLng = Number(lng);
                        if (!Number.isFinite(nLat) || !Number.isFinite(nLng) || nLat < -90 || nLat > 90 || nLng < -180 || nLng > 180) {
                            return;
                        }

                        const latStr = nLat.toFixed(6);
                        const lngStr = nLng.toFixed(6);
                        this.lat = latStr;
                        this.lng = lngStr;
                        this.hasCoord = true;

                        const ctrl = this.$refs.mapContainer?.__portalMapCtrl;
                        if (moveMap && ctrl) {
                            ctrl.setPosition(nLat, nLng, zoom);
                        }
                        if (ctrl && typeof ctrl.setRadius === 'function') {
                            ctrl.setRadius(this.radiusMeters > 0 ? this.radiusMeters : 0, false);
                        }

                        this._writingFromMap = true;
                        try {
                            if (this._latEl) {
                                this._latEl.value = latStr;
                                this._latEl.dispatchEvent(new Event('input', { bubbles: true }));
                                this._latEl.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                            if (this._lngEl) {
                                this._lngEl.value = lngStr;
                                this._lngEl.dispatchEvent(new Event('input', { bubbles: true }));
                                this._lngEl.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                            if (typeof this.$wire !== 'undefined') {
                                this.$wire.set(this.latStatePath, latStr, false);
                                this.$wire.set(this.lngStatePath, lngStr, false);
                            }
                        } finally {
                            this._writingFromMap = false;
                        }
                    },

                    syncFromInputs() {
                        if (!this._latEl || !this._lngEl) return;
                        const rawLat = String(this._latEl.value ?? '').trim();
                        const rawLng = String(this._lngEl.value ?? '').trim();
                        if (rawLat === '' || rawLng === '') {
                            this.hasCoord = false;
                            return;
                        }
                        const nLat = Number(rawLat);
                        const nLng = Number(rawLng);
                        if (!Number.isFinite(nLat) || !Number.isFinite(nLng) || nLat < -90 || nLat > 90 || nLng < -180 || nLng > 180) {
                            return;
                        }
                        this.lat = nLat.toFixed(6);
                        this.lng = nLng.toFixed(6);
                        this.hasCoord = true;
                        const ctrl = this.$refs.mapContainer?.__portalMapCtrl;
                        if (ctrl) {
                            ctrl.setPosition(nLat, nLng, null);
                            if (typeof ctrl.setRadius === 'function') {
                                ctrl.setRadius(this.radiusMeters > 0 ? this.radiusMeters : 0, false);
                            }
                        }
                    },

                    syncRadiusFromInput() {
                        if (!this._radiusEl) return;
                        const km = Number(this._radiusEl.value);
                        const meters = Number.isFinite(km) && km > 0 ? Math.min(km, 200) * 1000 : 0;
                        this.radiusMeters = meters;
                        this.$refs.mapContainer?.__portalMapCtrl?.setRadius(meters, true);
                    },

                    setMapStyle(mode) {
                        if (mode !== 'street' && mode !== 'satellite') return;
                        if (mode === this.mapStyle) return;
                        this.mapStyle = mode;
                        this.mapError = false;
                        this.$refs.mapContainer?.__portalMapCtrl?.setStyle(mode);
                    },

                    focusPin() {
                        const ctrl = this.$refs.mapContainer?.__portalMapCtrl;
                        if (!ctrl) return;
                        if (this.hasCoord) {
                            ctrl.setPosition(Number(this.lat), Number(this.lng), this.radiusMeters > 0 ? null : 16);
                            if (this.radiusMeters > 0 && typeof ctrl.setRadius === 'function') {
                                ctrl.setRadius(this.radiusMeters, true);
                            }
                        } else {
                            ctrl.setPosition(this.fallbackLat, this.fallbackLng, 13);
                        }
                    },

                    async searchLocation() {
                        const q = this.searchQuery.trim();
                        if (!q) return;
                        this.busy = true;
                        this.errorText = '';
                        this.statusText = 'Mencari lokasi...';
                        try {
                            const res = await fetch(
                                'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=' + encodeURIComponent(q),
                                { headers: { 'Accept-Language': 'id' } }
                            );
                            const data = await res.json();
                            if (Array.isArray(data) && data.length > 0) {
                                this.applyCoords(data[0].lat, data[0].lon, true, this.radiusMeters > 0 ? null : 16);
                                this.statusText = 'Lokasi ditemukan. Geser pin jika titik belum pas, lalu klik Simpan.';
                            } else {
                                this.statusText = '';
                                this.errorText = 'Alamat tidak ditemukan. Coba tambahkan nama kota atau kecamatan.';
                            }
                        } catch (err) {
                            this.statusText = '';
                            this.errorText = 'Gagal mencari alamat. Anda tetap bisa klik peta langsung.';
                        } finally {
                            this.busy = false;
                        }
                    },

                    radiusBadgeText() {
                        if (!this.radiusMeters || this.radiusMeters <= 0) return '';
                        return 'Radius ' + (this.radiusMeters / 1000).toFixed(1).replace(/\.0$/, '') + ' km';
                    },

                    googleMapsUrl() {
                        return this.hasCoord
                            ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(this.lat + ',' + this.lng)
                            : '#';
                    }
                };
            };
        }
    </script>
@endonce

<div
    class="aqila-amp-card"
    x-data="window.aqilaAdminMapPicker(@js($mapConfig))"
>
    <div class="aqila-amp-head">
        <div class="aqila-amp-title-wrap">
            <span class="aqila-amp-title">{{ $label }}</span>
            <span class="aqila-amp-badge" x-show="radiusMeters > 0" x-cloak x-text="radiusBadgeText()"></span>
        </div>
        <div class="aqila-amp-controls">
            <div class="aqila-amp-seg">
                <button
                    type="button"
                    class="aqila-amp-btn"
                    :class="mapStyle === 'street' ? 'is-active' : ''"
                    @click="setMapStyle('street')"
                >Peta Jalan</button>
                <button
                    type="button"
                    class="aqila-amp-btn"
                    :class="mapStyle === 'satellite' ? 'is-active' : ''"
                    @click="setMapStyle('satellite')"
                >Satelit</button>
            </div>
            <button
                type="button"
                class="aqila-amp-btn aqila-amp-btn-outline"
                @click="focusPin()"
            >Fokus ke Pin</button>
        </div>
    </div>

    <div class="aqila-amp-search">
        <input
            type="text"
            class="aqila-amp-input"
            x-model="searchQuery"
            @keydown.enter.prevent="searchLocation()"
            placeholder="Cari jalan, kelurahan, atau kecamatan..."
        />
        <button
            type="button"
            class="aqila-amp-btn aqila-amp-btn-primary"
            :disabled="busy"
            @click="searchLocation()"
            x-text="busy ? 'Mencari...' : 'Cari'"
        ></button>
    </div>

    <div wire:ignore>
        <div
            x-ref="mapContainer"
            class="aqila-amp-canvas"
            style="height: {{ $heightPx }}px;"
            role="region"
            aria-label="{{ $label }}"
        ></div>
    </div>

    <div class="aqila-amp-foot">
        <span>Klik peta atau geser pin ungu. Ubah angka Latitude, Longitude, atau Radius di form untuk sinkron otomatis.</span>
        <div class="aqila-amp-controls">
            <span class="aqila-amp-coords" x-show="hasCoord" x-cloak x-text="lat + ', ' + lng"></span>
            <a
                class="aqila-amp-link"
                x-show="hasCoord"
                x-cloak
                :href="googleMapsUrl()"
                target="_blank"
                rel="noopener noreferrer"
            >Google Maps</a>
        </div>
    </div>

    <div class="aqila-amp-note is-ok" x-show="statusText && !errorText" x-cloak role="status" x-text="statusText"></div>
    <div class="aqila-amp-note is-warn" x-show="errorText" x-cloak role="alert" x-text="errorText"></div>
    <div class="aqila-amp-note is-warn" x-show="mapError" x-cloak role="alert">
        Peta tidak dapat dimuat saat ini. Anda tetap bisa mengisi Latitude dan Longitude secara manual.
    </div>
</div>