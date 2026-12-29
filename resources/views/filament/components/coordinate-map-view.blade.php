@php
    $latField = $latField ?? 'lat';
    $lngField = $lngField ?? 'lng';
    $radiusField = $radiusField ?? null;
    $popupField = $popupField ?? null;
    $label = $label ?? 'Peta Lokasi';
    $heightPx = isset($heightPx) && is_numeric($heightPx) ? max(220, (int) $heightPx) : 340;
    $defaultStyle = ($defaultStyle ?? 'street') === 'satellite' ? 'satellite' : 'street';

    $rawLat = is_object($record ?? null) ? data_get($record, $latField) : null;
    $rawLng = is_object($record ?? null) ? data_get($record, $lngField) : null;
    $rawRadiusKm = ($radiusField && is_object($record ?? null)) ? data_get($record, $radiusField) : null;
    $popupText = ($popupField && is_object($record ?? null)) ? trim((string) (data_get($record, $popupField) ?? '')) : '';

    $hasCoord = is_numeric($rawLat)
        && is_numeric($rawLng)
        && (float) $rawLat >= -90
        && (float) $rawLat <= 90
        && (float) $rawLng >= -180
        && (float) $rawLng <= 180;

    $formattedLat = $hasCoord ? number_format((float) $rawLat, 6, '.', '') : '';
    $formattedLng = $hasCoord ? number_format((float) $rawLng, 6, '.', '') : '';
    $radiusMeters = (is_numeric($rawRadiusKm) && (float) $rawRadiusKm > 0)
        ? (int) round(min((float) $rawRadiusKm, 200) * 1000)
        : 0;

    $mapConfig = [
        'lat' => $hasCoord ? (float) $rawLat : null,
        'lng' => $hasCoord ? (float) $rawLng : null,
        'latText' => $formattedLat,
        'lngText' => $formattedLng,
        'radiusMeters' => $radiusMeters,
        'popupText' => $popupText,
        'defaultStyle' => $defaultStyle,
    ];
@endphp

@if ($hasCoord)
    @once
        @vite(['resources/js/portal-map-picker.js'])
        <style>
            .aqila-amv-card [x-cloak] {
                display: none !important;
            }
            .aqila-amv-card {
                border: 1px solid #d9d1e0;
                border-radius: 12px;
                background: #f8f6fa;
                padding: 14px;
                color: #2b1335;
            }
            .aqila-amv-head {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 10px;
            }
            .aqila-amv-title-wrap {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .aqila-amv-title {
                font-size: 0.875rem;
                font-weight: 700;
                line-height: 1.3;
            }
            .aqila-amv-badge {
                display: inline-flex;
                align-items: center;
                border-radius: 9999px;
                border: 1px solid rgba(107, 35, 128, 0.28);
                background: #efe6f6;
                color: #4f1d62;
                padding: 2px 10px;
                font-size: 0.75rem;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
            }
            .aqila-amv-controls {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .aqila-amv-seg {
                display: inline-flex;
                border: 1px solid #d9d1e0;
                border-radius: 10px;
                background: #ffffff;
                padding: 2px;
            }
            .aqila-amv-btn {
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
            .aqila-amv-btn:hover {
                background: #efe6f6;
            }
            .aqila-amv-btn.is-active {
                background: #4f1d62;
                color: #ffffff;
            }
            .aqila-amv-btn-outline {
                border-color: rgba(107, 35, 128, 0.35);
                background: #ffffff;
                color: #4f1d62;
            }
            .aqila-amv-canvas {
                position: relative;
                width: 100%;
                border-radius: 12px;
                border: 1px solid #d9d1e0;
                overflow: hidden;
                background: #e9e4ee;
            }
            .aqila-amv-foot {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-top: 8px;
                font-size: 0.75rem;
                color: #5c5166;
            }
            .aqila-amv-coords {
                font-weight: 700;
                font-variant-numeric: tabular-nums;
                color: #2b1335;
            }
            .aqila-amv-link {
                font-weight: 700;
                color: #4f1d62;
                text-decoration: none;
            }
            .aqila-amv-link:hover {
                text-decoration: underline;
            }
            .aqila-amv-warn {
                margin-top: 8px;
                border-radius: 8px;
                padding: 8px 12px;
                font-size: 0.75rem;
                font-weight: 600;
                background: #fffbeb;
                color: #78350f;
                border: 1px solid #fcd34d;
            }
            .dark .aqila-amv-card {
                background: #18181b;
                border-color: #3f3f46;
                color: #f4f4f5;
            }
            .dark .aqila-amv-seg,
            .dark .aqila-amv-btn-outline {
                background: #27272a;
                border-color: #3f3f46;
                color: #f4f4f5;
            }
            .dark .aqila-amv-btn {
                color: #e4e4e7;
            }
            .dark .aqila-amv-btn:hover {
                background: #3f3f46;
            }
            .dark .aqila-amv-btn.is-active {
                background: #7e22ce;
                border-color: #7e22ce;
                color: #ffffff;
            }
            .dark .aqila-amv-badge {
                background: rgba(126, 34, 206, 0.25);
                border-color: rgba(192, 132, 252, 0.35);
                color: #e9d5ff;
            }
            .dark .aqila-amv-canvas {
                border-color: #3f3f46;
                background: #27272a;
            }
            .dark .aqila-amv-foot {
                color: #a1a1aa;
            }
            .dark .aqila-amv-coords {
                color: #f4f4f5;
            }
            .dark .aqila-amv-link {
                color: #d8b4fe;
            }
        </style>
        <script>
            if (typeof window.aqilaAdminMapView !== 'function') {
                window.aqilaAdminMapView = function (cfg) {
                    return {
                        lat: Number(cfg.lat),
                        lng: Number(cfg.lng),
                        latText: cfg.latText,
                        lngText: cfg.lngText,
                        radiusMeters: Number(cfg.radiusMeters || 0),
                        popupText: cfg.popupText || '',
                        mapStyle: cfg.defaultStyle === 'satellite' ? 'satellite' : 'street',
                        mapError: false,
                        _onReady: null,
                        _pollTimer: null,
                        _pollCount: 0,

                        init() {
                            this._onReady = () => {
                                this.stopPolling();
                                this.mountMap();
                            };
                            window.addEventListener('portal-map-picker:ready', this._onReady);

                            this.$nextTick(() => {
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
                            if (this._onReady) window.removeEventListener('portal-map-picker:ready', this._onReady);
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
                                    radiusMeters: this.radiusMeters > 0 ? this.radiusMeters : null,
                                    popupText: this.popupText,
                                    onReady: () => {
                                        this.mapError = false;
                                        setTimeout(() => el.__portalMapCtrl?.resize(), 150);
                                    },
                                    onError: () => {
                                        this.mapError = true;
                                    },
                                });
                                setTimeout(() => el.__portalMapCtrl?.resize(), 250);
                            } catch (err) {
                                this.mapError = true;
                            }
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
                            if (this.radiusMeters > 0) {
                                ctrl.setRadius(this.radiusMeters, true);
                            } else {
                                ctrl.setPosition(this.lat, this.lng, 16);
                            }
                        },

                        radiusBadgeText() {
                            if (!this.radiusMeters || this.radiusMeters <= 0) return '';
                            return 'Radius ' + (this.radiusMeters / 1000).toFixed(1).replace(/\.0$/, '') + ' km';
                        },

                        googleMapsUrl() {
                            return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(this.latText + ',' + this.lngText);
                        }
                    };
                };
            }
        </script>
    @endonce

    <div
        class="aqila-amv-card"
        x-data="window.aqilaAdminMapView(@js($mapConfig))"
    >
        <div class="aqila-amv-head">
            <div class="aqila-amv-title-wrap">
                <span class="aqila-amv-title">{{ $label }}</span>
                <span class="aqila-amv-badge" x-show="radiusMeters > 0" x-cloak x-text="radiusBadgeText()"></span>
            </div>
            <div class="aqila-amv-controls">
                <div class="aqila-amv-seg">
                    <button
                        type="button"
                        class="aqila-amv-btn"
                        :class="mapStyle === 'street' ? 'is-active' : ''"
                        @click="setMapStyle('street')"
                    >Peta Jalan</button>
                    <button
                        type="button"
                        class="aqila-amv-btn"
                        :class="mapStyle === 'satellite' ? 'is-active' : ''"
                        @click="setMapStyle('satellite')"
                    >Satelit</button>
                </div>
                <button
                    type="button"
                    class="aqila-amv-btn aqila-amv-btn-outline"
                    @click="focusPin()"
                >{{ $radiusMeters > 0 ? 'Lihat Radius' : 'Fokus ke Pin' }}</button>
            </div>
        </div>

        <div wire:ignore>
            <div
                x-ref="mapContainer"
                class="aqila-amv-canvas"
                style="height: {{ $heightPx }}px;"
                role="region"
                aria-label="{{ $label }}"
            ></div>
        </div>

        <div class="aqila-amv-foot">
            <span class="aqila-amv-coords">{{ $formattedLat }}, {{ $formattedLng }}</span>
            <a
                class="aqila-amv-link"
                :href="googleMapsUrl()"
                target="_blank"
                rel="noopener noreferrer"
            >Buka di Google Maps</a>
        </div>

        <div class="aqila-amv-warn" x-show="mapError" x-cloak role="alert">
            Peta tidak dapat dimuat saat ini. Koordinat tetap tersedia di atas.
        </div>
    </div>
@else
    <div style="border: 1px dashed #d9d1e0; border-radius: 12px; padding: 14px; font-size: 0.875rem; color: #5c5166;">
        Koordinat lokasi belum diisi.
    </div>
@endif