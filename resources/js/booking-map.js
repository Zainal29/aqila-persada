import 'maplibre-gl/dist/maplibre-gl.css';
import { FullscreenControl, LngLatBounds, Map, Marker, NavigationControl, Popup, ScaleControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const STREET_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
    glyphs: 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
    sources: {
        'esri-imagery': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, Vantor, Earthstar Geographics, and the GIS User Community',
        },
        openmaptiles: {
            type: 'vector',
            url: 'https://tiles.openfreemap.org/planet',
            attribution: 'OpenFreeMap © OpenMapTiles, data from OpenStreetMap',
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
        },
        {
            id: 'sat-road-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'transportation_name',
            minzoom: 13,
            filter: ['has', 'name'],
            layout: {
                'symbol-placement': 'line',
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 13, 10, 17, 13],
                'text-max-angle': 30,
            },
            paint: {
                'text-color': '#ffffff',
                'text-halo-color': 'rgba(15, 23, 42, 0.9)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-place-labels',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'place',
            minzoom: 9,
            filter: ['has', 'name'],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Bold'],
                'text-size': [
                    'match',
                    ['get', 'class'],
                    ['city', 'town'], 14,
                    ['suburb', 'village'], 12.5,
                    11.5,
                ],
                'text-max-width': 9,
            },
            paint: {
                'text-color': '#f8fafc',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.8,
            },
        },
        {
            id: 'sat-poi-dots-major',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 4,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.5,
            },
        },
        {
            id: 'sat-poi-labels-major',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 14,
            filter: ['all', ['has', 'name'], ['<=', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': ['interpolate', ['linear'], ['zoom'], 14, 10.5, 17, 12],
                'text-offset': [0, 0.65],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#fef08a',
                'text-halo-color': 'rgba(15, 23, 42, 0.95)',
                'text-halo-width': 1.6,
            },
        },
        {
            id: 'sat-poi-dots-detail',
            type: 'circle',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            paint: {
                'circle-radius': 3.5,
                'circle-color': [
                    'match',
                    ['get', 'class'],
                    ['school', 'college', 'library'], '#a855f7',
                    'hospital', '#ef4444',
                    ['park', 'cemetery'], '#22c55e',
                    ['shop', 'grocery', 'fast_food', 'cafe', 'bar'], '#f97316',
                    ['bus', 'railway', 'lodging', 'fuel'], '#38bdf8',
                    '#facc15',
                ],
                'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 1.2,
            },
        },
        {
            id: 'sat-poi-labels-detail',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'poi',
            minzoom: 16,
            filter: ['all', ['has', 'name'], ['>', ['coalesce', ['get', 'rank'], 99], 10]],
            layout: {
                'text-field': ['get', 'name'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 11,
                'text-offset': [0, 0.6],
                'text-anchor': 'top',
                'text-max-width': 10,
            },
            paint: {
                'text-color': '#f1f5f9',
                'text-halo-color': 'rgba(15, 23, 42, 0.92)',
                'text-halo-width': 1.5,
            },
        },
        {
            id: 'sat-housenumber',
            type: 'symbol',
            source: 'openmaptiles',
            'source-layer': 'housenumber',
            minzoom: 17,
            filter: ['has', 'housenumber'],
            layout: {
                'text-field': ['get', 'housenumber'],
                'text-font': ['Noto Sans Regular'],
                'text-size': 9.5,
            },
            paint: {
                'text-color': 'rgba(255, 255, 255, 0.85)',
                'text-halo-color': 'rgba(15, 23, 42, 0.85)',
                'text-halo-width': 1.2,
            },
        },
    ],
};

window.bookingDistanceMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapStyle: config.defaultStyle === 'street' ? 'street' : 'satellite',
    originMarker: null,
    studentMarker: null,
    userLocationMarker: null,
    originLat: config.originLat ?? null,
    originLng: config.originLng ?? null,
    originLabel: config.originLabel ?? 'Titik asal',
    originMapsUrl: config.originMapsUrl ?? null,
    distanceBadgeMarker: null,
    isDraggingPin: false,
    _styleReady: false,
    _overlayTopEl: null,
    _overlayBottomEl: null,
    _hudTextEl: null,
    _hudBadgeEl: null,
    _hudCopyBtn: null,
    _copyLiveEl: null,
    _fitBtn: null,
    _homeBtn: null,
    _copyTimer: null,
    _hasInitialFitted: false,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,
    hasOrigin: false,
    locating: false,
    locationError: '',
    locationStatus: '',
    _onOriginUpdated: null,
    _onCoordinatesUpdated: null,
    _resizeObserver: null,
    _destroyed: false,

    init() {
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        this._onOriginUpdated = (event) => {
            this.updateOrigin(event.detail ?? {});
        };

        this._onCoordinatesUpdated = (event) => {
            const detail = event.detail ?? {};
            this.updateStudentPin(detail.lat ?? null, detail.lng ?? null, true);
        };

        window.addEventListener('booking-origin-updated', this._onOriginUpdated);
        window.addEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);

        this.$nextTick(() => this.mountMap());
    },

    isValidCoord(lat, lng) {
        if (
            lat === null ||
            lat === undefined ||
            lng === null ||
            lng === undefined ||
            typeof lat === 'boolean' ||
            typeof lng === 'boolean' ||
            String(lat).trim() === '' ||
            String(lng).trim() === ''
        ) {
            return false;
        }

        const numLat = Number(lat);
        const numLng = Number(lng);

        return (
            Number.isFinite(numLat) &&
            Number.isFinite(numLng) &&
            numLat >= -90 &&
            numLat <= 90 &&
            numLng >= -180 &&
            numLng <= 180
        );
    },

    getActiveStyle() {
        return this.mapStyle === 'satellite' ? SATELLITE_STYLE : STREET_STYLE;
    },

    setMapStyle(mode) {
        if (!['satellite', 'street'].includes(mode) || mode === this.mapStyle) {
            return;
        }

        this.mapStyle = mode;
        this.mapError = false;

        if (this.map) {
            this._styleReady = false;
            this.map.setStyle(this.getActiveStyle());
        }
    },

    mountMap() {
        this.ensureMarkerLayerStyles();
        const container = this.$refs.mapContainer;

        if (!container || !this.hasOrigin) {
            return;
        }

        container.style.isolation = 'isolate';

        if (this.map) {
            this.map.resize();

            return;
        }

        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);
        const initialCenter = hasStudent
            ? [Number(this.studentLng), Number(this.studentLat)]
            : [Number(this.originLng), Number(this.originLat)];

        try {
            this.mapLoaded = false;
            this.map = new Map({
                container,
                style: this.getActiveStyle(),
                center: initialCenter,
                zoom: hasStudent ? 16 : 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');
            this.map.addControl(new FullscreenControl({ container }), 'top-right');
            this.map.addControl(new ScaleControl({ maxWidth: 110, unit: 'metric' }), 'bottom-right');
            this.mountMapOverlay(container);

            if (typeof ResizeObserver !== 'undefined') {
                this._resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this._resizeObserver.observe(container);
            }

            this.map.on('style.load', () => {
                if (this._destroyed) {
                    return;
                }

                this._styleReady = true;
                this.renderRouteLine();
            });

            this.map.on('load', () => {
                if (this._destroyed) {
                    return;
                }

                this.mapLoaded = true;
                this._styleReady = true;
                this.mapError = false;
                this.renderOriginMarker();

                if (this.isValidCoord(this.studentLat, this.studentLng)) {
                    this.updateStudentPin(Number(this.studentLat), Number(this.studentLng), false);

                    if (!this._hasInitialFitted) {
                        const dist = this.computeStraightDistanceMeters(
                            this.originLat,
                            this.originLng,
                            this.studentLat,
                            this.studentLng,
                        );
                        if (dist > 400) {
                            this.fitAllPoints(false);
                        }
                        this._hasInitialFitted = true;
                    }
                }

                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.map.on('error', (event) => {
                if (this._destroyed) {
                    return;
                }

                const errMsg = String(event?.error?.message || '').toLowerCase();
                const isGlyphOrSpriteError = errMsg.includes('glyph')
                    || errMsg.includes('sprite')
                    || errMsg.includes('font')
                    || errMsg.includes('pbf')
                    || errMsg.includes('abort');
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);
                const isSatelliteOverlayError = this.mapStyle === 'satellite'
                    && (event?.sourceId === 'openmaptiles' || isGlyphOrSpriteError);

                if (isSingleTileError || isGlyphOrSpriteError || isSatelliteOverlayError) {
                    console.warn('Map non-fatal error:', event);

                    return;
                }

                this.mapError = true;
            });

            this.map.on('click', (event) => {
                if (event.originalEvent?.target?.closest?.('.maplibregl-marker') || event.originalEvent?.target?.closest?.('.maplibregl-popup') || event.originalEvent?.target?.closest?.('.aqila-map-overlay')) {
                    return;
                }

                const lat = Number(event.lngLat.lat.toFixed(7));
                const lng = Number(event.lngLat.lng.toFixed(7));

                this.locationError = '';
                this.locationStatus = 'Pin rumah ditempatkan. Geser pin oranye jika perlu penyesuaian.';
                this.updateStudentPin(lat, lng, false);
                Promise.resolve(this.$wire.setCoordinates(lat, lng)).catch(() => {
                    if (!this._destroyed) {
                        this.locationError = 'Gagal mengirim koordinat ke server. Coba lagi.';
                    }
                });
            });
        } catch {
            this.mapError = true;
        }
    },

    useCurrentLocation() {
        this.locationError = '';
        this.locationStatus = '';

        if (!navigator.geolocation) {
            this.locationError = 'Browser ini tidak mendukung deteksi lokasi GPS. Klik peta atau isi koordinat manual.';

            return;
        }

        if (!window.isSecureContext) {
            this.locationError = 'Deteksi lokasi butuh HTTPS atau localhost. Buka lewat HTTPS/localhost atau klik peta manual.';

            return;
        }

        this.locating = true;

        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                const lat = Number(position.coords.latitude.toFixed(7));
                const lng = Number(position.coords.longitude.toFixed(7));

                if (!this.isValidCoord(lat, lng)) {
                    this.locationError = 'Koordinat dari perangkat tidak valid. Silakan klik peta manual.';

                    return;
                }

                const accuracy = Number.isFinite(position.coords.accuracy)
                    ? Math.round(position.coords.accuracy)
                    : null;

                this.renderUserLocationMarker(lat, lng);
                this.updateStudentPin(lat, lng, true, 16);
                Promise.resolve(this.$wire.setCoordinates(lat, lng)).catch(() => {
                    if (!this._destroyed) {
                        this.locationError = 'Gagal mengirim koordinat ke server. Coba lagi.';
                    }
                });

                this.locationStatus = accuracy !== null
                    ? `Lokasi terdeteksi (±${accuracy} m). Geser pin oranye jika titik rumah perlu disesuaikan.`
                    : 'Lokasi terdeteksi. Geser pin oranye jika titik rumah perlu disesuaikan.';
            },
            (error) => {
                if (this._destroyed) {
                    return;
                }

                this.locating = false;

                if (error.code === error.PERMISSION_DENIED) {
                    this.locationError = 'Izin lokasi ditolak di browser. Aktifkan izin lokasi lalu coba lagi.';
                } else if (error.code === error.TIMEOUT) {
                    this.locationError = 'Waktu pencarian lokasi habis. Pastikan GPS aktif lalu coba lagi.';
                } else {
                    this.locationError = 'Lokasi saat ini belum bisa dideteksi. Klik peta atau isi koordinat manual.';
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 30000,
            },
        );
    },

    isSafeHttpUrl(url) {
        if (typeof url !== 'string' || url.trim() === '') {
            return false;
        }

        try {
            const parsed = new URL(url, window.location.origin);

            return parsed.protocol === 'https:' || parsed.protocol === 'http:';
        } catch {
            return false;
        }
    },

    buildGoogleMapsUrl(lat, lng, mode = 'search') {
        const coords = `${Number(lat).toFixed(7)},${Number(lng).toFixed(7)}`;
        const encoded = encodeURIComponent(coords);

        if (mode === 'dir') {
            return `https://www.google.com/maps/dir/?api=1&destination=${encoded}&travelmode=two-wheeler`;
        }

        if (mode === 'dir-from-origin' && this.isValidCoord(this.originLat, this.originLng)) {
            const originEncoded = encodeURIComponent(
                `${Number(this.originLat).toFixed(7)},${Number(this.originLng).toFixed(7)}`,
            );

            return `https://www.google.com/maps/dir/?api=1&origin=${originEncoded}&destination=${encoded}&travelmode=two-wheeler`;
        }

        return `https://www.google.com/maps/search/?api=1&query=${encoded}`;
    },

    buildMarkerPopupContent(title, lat, lng, options = {}) {
        const wrap = document.createElement('div');
        wrap.style.fontSize = '12px';
        wrap.style.lineHeight = '1.5';
        wrap.style.minWidth = '155px';

        const label = document.createElement('div');
        label.style.fontWeight = '700';
        label.style.color = '#0f172a';
        label.style.marginBottom = '2px';
        label.textContent = title;

        const coordText = document.createElement('div');
        coordText.style.fontSize = '11px';
        coordText.style.color = '#64748b';
        coordText.style.marginBottom = '6px';
        coordText.textContent = `${Number(lat).toFixed(7)}, ${Number(lng).toFixed(7)}`;

        const links = document.createElement('div');
        links.style.display = 'flex';
        links.style.flexWrap = 'wrap';
        links.style.gap = '10px';

        const primaryUrl = this.isSafeHttpUrl(options.customUrl)
            ? options.customUrl
            : this.buildGoogleMapsUrl(lat, lng, 'search');

        const openLink = document.createElement('a');
        openLink.href = primaryUrl;
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.style.color = '#6d28d9';
        openLink.style.fontWeight = '700';
        openLink.style.textDecoration = 'none';
        openLink.textContent = 'Buka Maps ↗';

        const routeMode = options.routeFromOrigin ? 'dir-from-origin' : 'dir';
        const routeLink = document.createElement('a');
        routeLink.href = this.buildGoogleMapsUrl(lat, lng, routeMode);
        routeLink.target = '_blank';
        routeLink.rel = 'noopener noreferrer';
        routeLink.style.color = '#334155';
        routeLink.style.fontWeight = '600';
        routeLink.style.textDecoration = 'none';
        routeLink.textContent = options.routeFromOrigin ? 'Rute dari asal ↗' : 'Rute ↗';

        links.append(openLink, routeLink);
        wrap.append(label, coordText, links);

        return wrap;
    },

    ensureMarkerLayerStyles() {
        const styleId = 'aqila-map-popup-zfix';
        let style = document.getElementById(styleId);

        if (!style) {
            style = document.createElement('style');
            style.id = styleId;
            document.head.appendChild(style);
        }

        style.textContent = [
            '.maplibregl-popup { z-index: 40 !important; }',
            '.maplibregl-marker:hover, .maplibregl-marker:focus-within { z-index: 20 !important; }',
            '.aqila-pin-dragging { z-index: 22 !important; }',
            '.aqila-pin-dragging svg { transform: translateY(-4px) scale(1.07); transition: transform 120ms ease; }',
            '.aqila-map-overlay-top { position: absolute; top: 10px; left: 10px; z-index: 30; pointer-events: none; max-width: calc(100% - 64px); }',
            '.aqila-map-overlay-bottom { position: absolute; bottom: 10px; left: 10px; z-index: 30; display: flex; flex-wrap: wrap; gap: 6px; pointer-events: none; max-width: calc(100% - 170px); }',
            '.aqila-map-btn { min-height: 32px; padding: 5px 10px; font-size: 11px; }',
            '.aqila-map-copy-btn { min-height: 24px; padding: 2px 8px; font-size: 10px; }',
            '.aqila-map-btn:hover:not(:disabled) { background-color: #f8fafc !important; }',
            '.aqila-map-btn:disabled { opacity: 0.45; cursor: not-allowed !important; }',
            '.aqila-map-btn:focus-visible, .aqila-map-copy-btn:focus-visible { outline: 2px solid #7c3aed; outline-offset: 2px; }',
            '.aqila-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }',
            '@media (max-width: 560px) {',
            '  .aqila-map-overlay-bottom { bottom: 36px; max-width: calc(100% - 20px); }',
            '  [data-pin-badge] { max-width: 145px !important; }',
            '}',
            '@media (pointer: coarse) {',
            '  .aqila-map-btn { min-height: 44px; min-width: 44px; padding: 8px 12px; font-size: 12px; }',
            '  .aqila-map-copy-btn { min-height: 36px; min-width: 44px; padding: 4px 10px; font-size: 11px; }',
            '}',
        ].join('\n');
    },

    parsePinLabel(rawLabel) {
        const text = String(rawLabel || 'Titik asal').trim();
        const colonIdx = text.indexOf(':');

        if (colonIdx > 0 && colonIdx < text.length - 1) {
            return {
                subtitle: text.slice(0, colonIdx).trim(),
                title: text.slice(colonIdx + 1).trim(),
            };
        }

        return {
            subtitle: 'Titik asal',
            title: text,
        };
    },

    createLabeledPinElement({
        color = '#0f172a',
        badgeBg = '#0f172a',
        badgeText = '#ffffff',
        badgeAccent = '#c4b5fd',
        title = '',
        subtitle = '',
        placement = 'top',
        zIndex = '20',
        draggable = false,
    } = {}) {
        const wrapper = document.createElement('div');
        wrapper.style.width = '28px';
        wrapper.style.height = '36px';
        wrapper.style.cursor = draggable ? 'grab' : 'pointer';
        wrapper.style.userSelect = 'none';
        wrapper.style.zIndex = zIndex;
        wrapper.title = subtitle ? `${subtitle}: ${title}` : title;

        const svgNS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('width', '28');
        svg.setAttribute('height', '36');
        svg.setAttribute('viewBox', '0 0 28 36');
        svg.style.display = 'block';
        svg.style.filter = 'drop-shadow(0 2px 5px rgba(15, 23, 42, 0.55))';

        const pinPath = document.createElementNS(svgNS, 'path');
        pinPath.setAttribute('d', 'M14 1.5C7.1 1.5 1.5 7.1 1.5 14c0 9.1 12.5 20.5 12.5 20.5S26.5 23.1 26.5 14C26.5 7.1 20.9 1.5 14 1.5z');
        pinPath.setAttribute('fill', color);
        pinPath.setAttribute('stroke', '#ffffff');
        pinPath.setAttribute('stroke-width', '2.2');
        pinPath.setAttribute('stroke-linejoin', 'round');

        const innerDot = document.createElementNS(svgNS, 'circle');
        innerDot.setAttribute('cx', '14');
        innerDot.setAttribute('cy', '14');
        innerDot.setAttribute('r', '5.2');
        innerDot.setAttribute('fill', '#ffffff');

        svg.append(pinPath, innerDot);

        const badge = document.createElement('div');
        badge.setAttribute('data-pin-badge', '1');
        badge.style.position = 'absolute';
        badge.style.backgroundColor = badgeBg;
        badge.style.color = badgeText;
        badge.style.border = '2px solid #ffffff';
        badge.style.borderRadius = '8px';
        badge.style.padding = subtitle ? '3px 8px' : '2px 7px';
        badge.style.boxShadow = '0 3px 10px rgba(15, 23, 42, 0.4)';
        badge.style.whiteSpace = 'nowrap';
        badge.style.maxWidth = '210px';
        badge.style.overflow = 'hidden';
        badge.style.textOverflow = 'ellipsis';
        badge.style.lineHeight = '1.2';

        if (placement === 'right') {
            badge.style.left = 'calc(100% + 5px)';
            badge.style.top = '38%';
            badge.style.transform = 'translateY(-50%)';
        } else {
            badge.style.bottom = 'calc(100% + 4px)';
            badge.style.left = '50%';
            badge.style.transform = 'translateX(-50%)';
            badge.style.textAlign = 'center';
        }

        const subEl = document.createElement('div');
        subEl.setAttribute('data-pin-subtitle', '1');
        subEl.style.fontSize = '9px';
        subEl.style.fontWeight = '700';
        subEl.style.letterSpacing = '0.04em';
        subEl.style.textTransform = 'uppercase';
        subEl.style.color = badgeAccent;
        subEl.style.display = subtitle ? 'block' : 'none';
        subEl.textContent = subtitle;

        const titleEl = document.createElement('div');
        titleEl.setAttribute('data-pin-title', '1');
        titleEl.style.fontSize = '11px';
        titleEl.style.fontWeight = '700';
        titleEl.style.overflow = 'hidden';
        titleEl.style.textOverflow = 'ellipsis';
        titleEl.textContent = title;

        badge.append(subEl, titleEl);
        wrapper.append(badge, svg);

        return wrapper;
    },

    updateLabeledPinText(marker, title, subtitle = '') {
        const el = marker?.getElement?.();

        if (!el) {
            return;
        }

        el.title = subtitle ? `${subtitle}: ${title}` : title;

        const subEl = el.querySelector('[data-pin-subtitle]');
        const titleEl = el.querySelector('[data-pin-title]');

        if (subEl) {
            subEl.textContent = subtitle;
            subEl.style.display = subtitle ? 'block' : 'none';
        }

        if (titleEl) {
            titleEl.textContent = title;
        }
    },

    findCoordinateInput(axis) {
        const targets = axis === 'lat'
            ? ['studentLat', 'student_lat', 'latitude']
            : ['studentLng', 'student_lng', 'longitude'];
        const inputs = Array.from(document.querySelectorAll('input'));

        const byWire = inputs.find((input) =>
            Array.from(input.attributes).some(
                (attr) => attr.name.startsWith('wire:model') && targets.includes(attr.value.trim()),
            ),
        );

        if (byWire) {
            return byWire;
        }

        const token = axis === 'lat' ? /(?:^|[_-])(lat|latitude)(?:$|[_-])|Lat(?:$|[_-])/ : /(?:^|[_-])(lng|lon|longitude)(?:$|[_-])|(Lng|Lon|Longitude)(?:$|[_-])/;

        return inputs.find((input) =>
            (input.type === 'number' || input.type === 'text') &&
            (token.test(input.id || '') || token.test(input.name || '')),
        ) || null;
    },

    syncLiveCoordinateInputs(lat, lng, dispatch = false) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const latStr = Number(lat).toFixed(7);
        const lngStr = Number(lng).toFixed(7);
        const latInput = this.findCoordinateInput('lat');
        const lngInput = this.findCoordinateInput('lng');

        const updateInput = (input, value) => {
            if (!input || document.activeElement === input) {
                return;
            }

            input.value = value;

            if (dispatch) {
                const hasLiveModel = Array.from(input.attributes).some(
                    (attr) => attr.name.startsWith('wire:model') && attr.name.includes('.live'),
                );
                if (!hasLiveModel) {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        };

        updateInput(latInput, latStr);
        updateInput(lngInput, lngStr);
    },

    syncLiveGoogleMapsLinks(lat, lng) {
        if (!this.isValidCoord(lat, lng)) {
            return;
        }

        const studentUrl = this.buildGoogleMapsUrl(lat, lng, 'search');
        const routeUrl = this.isValidCoord(this.originLat, this.originLng)
            ? this.buildGoogleMapsUrl(lat, lng, 'dir-from-origin')
            : null;

        document.querySelectorAll('a[href^="https://www.google.com/maps/"]').forEach((link) => {
            if (link.closest('.maplibregl-popup')) {
                return;
            }

            const role = link.getAttribute('data-booking-map-link');
            if (role === 'student') {
                link.href = studentUrl;

                return;
            }
            if (role === 'route' && routeUrl) {
                link.href = routeUrl;

                return;
            }

            const text = (link.textContent || '').toLowerCase();

            if (link.href.includes('/maps/search/') && text.includes('rumah')) {
                link.href = studentUrl;
            } else if (routeUrl && link.href.includes('/maps/dir/') && text.includes('rute motor')) {
                link.href = routeUrl;
            }
        });
    },

    computeStraightDistanceMeters(lat1, lng1, lat2, lng2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const earthRadius = 6371000;
        const dLat = toRad(Number(lat2) - Number(lat1));
        const dLng = toRad(Number(lng2) - Number(lng1));
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(toRad(Number(lat1))) *
                Math.cos(toRad(Number(lat2))) *
                Math.sin(dLng / 2) *
                Math.sin(dLng / 2);
        const clamped = Math.min(1, Math.max(0, a));

        return earthRadius * 2 * Math.atan2(Math.sqrt(clamped), Math.sqrt(1 - clamped));
    },

    formatDistanceLabel(meters) {
        if (meters < 1000) {
            return `${Math.round(meters)} m lurus`;
        }

        return `${(meters / 1000).toFixed(2).replace('.', ',')} km lurus`;
    },

    clearRouteLine() {
        if (this.distanceBadgeMarker) {
            this.distanceBadgeMarker.remove();
            this.distanceBadgeMarker = null;
        }

        try {
            const source = this.map?.getSource?.('aqila-route-source');
            if (source) {
                source.setData({ type: 'FeatureCollection', features: [] });
            }
        } catch {
            // Abaikan jika style peta belum siap
        }
    },

    renderRouteLine() {
        if (!this.map || !this._styleReady) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (!hasOrigin || !hasStudent) {
            this.clearRouteLine();

            return;
        }

        const oLat = Number(this.originLat);
        const oLng = Number(this.originLng);
        const sLat = Number(this.studentLat);
        const sLng = Number(this.studentLng);

        const lineData = {
            type: 'Feature',
            geometry: {
                type: 'LineString',
                coordinates: [
                    [oLng, oLat],
                    [sLng, sLat],
                ],
            },
        };

        try {
            const existingSource = this.map.getSource('aqila-route-source');

            if (existingSource) {
                existingSource.setData(lineData);
            } else {
                this.map.addSource('aqila-route-source', {
                    type: 'geojson',
                    data: lineData,
                });

                this.map.addLayer({
                    id: 'aqila-route-line-casing',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#ffffff',
                        'line-width': 6,
                        'line-opacity': 0.88,
                    },
                });

                this.map.addLayer({
                    id: 'aqila-route-line',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': '#6d28d9',
                        'line-width': 3.5,
                        'line-dasharray': [2, 1.5],
                    },
                });
            }
        } catch {
            return;
        }

        const distanceMeters = this.computeStraightDistanceMeters(oLat, oLng, sLat, sLng);

        if (distanceMeters < 30) {
            if (this.distanceBadgeMarker) {
                this.distanceBadgeMarker.remove();
                this.distanceBadgeMarker = null;
            }

            return;
        }

        const midLngLat = [(oLng + sLng) / 2, (oLat + sLat) / 2];
        const distanceText = this.formatDistanceLabel(distanceMeters);

        if (!this.distanceBadgeMarker) {
            const badge = document.createElement('div');
            badge.style.pointerEvents = 'none';
            badge.style.backgroundColor = '#5b21b6';
            badge.style.color = '#ffffff';
            badge.style.fontSize = '10px';
            badge.style.fontWeight = '700';
            badge.style.lineHeight = '1.2';
            badge.style.padding = '3px 8px';
            badge.style.borderRadius = '9999px';
            badge.style.border = '2px solid #ffffff';
            badge.style.boxShadow = '0 2px 8px rgba(15, 23, 42, 0.4)';
            badge.style.whiteSpace = 'nowrap';
            badge.style.zIndex = '8';
            badge.textContent = distanceText;

            this.distanceBadgeMarker = new Marker({ element: badge, anchor: 'center' })
                .setLngLat(midLngLat)
                .addTo(this.map);
        } else {
            this.distanceBadgeMarker.setLngLat(midLngLat);
            this.distanceBadgeMarker.getElement().textContent = distanceText;
        }
    },

    mountMapOverlay(container) {
        if (this._overlayTopEl) {
            return;
        }

        const topWrap = document.createElement('div');
        topWrap.className = 'aqila-map-overlay aqila-map-overlay-top';

        const hud = document.createElement('div');
        hud.style.display = 'inline-flex';
        hud.style.flexWrap = 'wrap';
        hud.style.alignItems = 'center';
        hud.style.gap = '6px';
        hud.style.pointerEvents = 'auto';
        hud.style.backgroundColor = 'rgba(15, 23, 42, 0.88)';
        hud.style.color = '#f8fafc';
        hud.style.border = '1px solid rgba(255, 255, 255, 0.22)';
        hud.style.borderRadius = '10px';
        hud.style.padding = '5px 9px';
        hud.style.boxShadow = '0 4px 12px rgba(15, 23, 42, 0.35)';
        hud.style.backdropFilter = 'blur(6px)';
        hud.style.fontSize = '11px';
        hud.style.lineHeight = '1.2';

        const statusBadge = document.createElement('span');
        statusBadge.style.padding = '2px 6px';
        statusBadge.style.borderRadius = '6px';
        statusBadge.style.fontSize = '9.5px';
        statusBadge.style.fontWeight = '700';
        statusBadge.style.textTransform = 'uppercase';
        statusBadge.style.letterSpacing = '0.04em';
        statusBadge.style.backgroundColor = '#6d28d9';
        statusBadge.style.color = '#ffffff';
        statusBadge.textContent = 'Rumah';

        const hudText = document.createElement('span');
        hudText.style.fontFamily = 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace';
        hudText.style.fontVariantNumeric = 'tabular-nums';
        hudText.style.fontWeight = '600';
        hudText.textContent = 'Klik peta untuk taruh pin';

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'aqila-map-copy-btn';
        copyBtn.textContent = 'Salin';
        copyBtn.setAttribute('aria-label', 'Salin koordinat titik rumah');
        copyBtn.style.backgroundColor = 'rgba(255, 255, 255, 0.16)';
        copyBtn.style.color = '#ffffff';
        copyBtn.style.border = 'none';
        copyBtn.style.borderRadius = '6px';
        copyBtn.style.fontWeight = '700';
        copyBtn.style.cursor = 'pointer';
        copyBtn.style.display = 'none';
        copyBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            this.copyStudentCoords();
        });

        const copyLive = document.createElement('span');
        copyLive.className = 'aqila-sr-only';
        copyLive.setAttribute('aria-live', 'polite');

        hud.append(statusBadge, hudText, copyBtn, copyLive);
        topWrap.appendChild(hud);

        const bottomWrap = document.createElement('div');
        bottomWrap.className = 'aqila-map-overlay aqila-map-overlay-bottom';

        const makeActionBtn = (label, ariaLabel, onClick) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'aqila-map-btn';
            btn.textContent = label;
            btn.setAttribute('aria-label', ariaLabel);
            btn.style.pointerEvents = 'auto';
            btn.style.backgroundColor = '#ffffff';
            btn.style.color = '#0f172a';
            btn.style.border = '1px solid #cbd5e1';
            btn.style.borderRadius = '8px';
            btn.style.fontWeight = '700';
            btn.style.lineHeight = '1.15';
            btn.style.cursor = 'pointer';
            btn.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.22)';
            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                onClick();
            });

            return btn;
        };

        const fitBtn = makeActionBtn('Pas-kan', 'Tampilkan kedua titik di peta', () => this.fitAllPoints(true));
        const originBtn = makeActionBtn('Pusat', 'Fokus ke titik asal', () => this.focusOrigin());
        const homeBtn = makeActionBtn('Rumah', 'Fokus ke titik rumah siswa', () => this.focusStudent());

        bottomWrap.append(fitBtn, originBtn, homeBtn);
        container.append(topWrap, bottomWrap);

        this._overlayTopEl = topWrap;
        this._overlayBottomEl = bottomWrap;
        this._hudBadgeEl = statusBadge;
        this._hudTextEl = hudText;
        this._hudCopyBtn = copyBtn;
        this._copyLiveEl = copyLive;
        this._fitBtn = fitBtn;
        this._homeBtn = homeBtn;

        this.updateCoordHud();
    },

    updateCoordHud() {
        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (this._hudTextEl && this._hudBadgeEl && this._hudCopyBtn) {
            if (hasStudent) {
                this._hudTextEl.textContent = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
                this._hudCopyBtn.style.display = 'inline-block';

                if (this.isDraggingPin) {
                    this._hudBadgeEl.textContent = 'Menggeser';
                    this._hudBadgeEl.style.backgroundColor = '#d97706';
                } else {
                    this._hudBadgeEl.textContent = 'Rumah';
                    this._hudBadgeEl.style.backgroundColor = '#6d28d9';
                }
            } else {
                this._hudBadgeEl.textContent = 'Siap';
                this._hudBadgeEl.style.backgroundColor = '#334155';
                this._hudTextEl.textContent = 'Klik peta untuk taruh pin';
                this._hudCopyBtn.style.display = 'none';
            }
        }

        if (this._fitBtn) {
            this._fitBtn.disabled = !(hasOrigin && hasStudent);
        }

        if (this._homeBtn) {
            this._homeBtn.disabled = !hasStudent;
        }
    },

    copyStudentCoords() {
        if (!this.isValidCoord(this.studentLat, this.studentLng) || !this._hudCopyBtn) {
            return;
        }

        const text = `${Number(this.studentLat).toFixed(7)}, ${Number(this.studentLng).toFixed(7)}`;
        const showDone = (label, liveMsg) => {
            this._hudCopyBtn.textContent = label;
            if (this._copyLiveEl) {
                this._copyLiveEl.textContent = liveMsg;
            }
            clearTimeout(this._copyTimer);
            this._copyTimer = setTimeout(() => {
                if (this._hudCopyBtn) {
                    this._hudCopyBtn.textContent = 'Salin';
                }
                if (this._copyLiveEl) {
                    this._copyLiveEl.textContent = '';
                }
            }, 1500);
        };

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text)
                .then(() => showDone('Tersalin', 'Koordinat berhasil disalin'))
                .catch(() => showDone('Gagal', 'Gagal menyalin koordinat'));
        } else {
            showDone('Salin manual', 'Clipboard tidak tersedia, salin koordinat secara manual');
        }
    },

    focusOrigin() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.originLng), Number(this.originLat)],
            zoom: 17,
            duration: 500,
        });
    },

    focusStudent() {
        if (!this.map || !this.isValidCoord(this.studentLat, this.studentLng)) {
            return;
        }

        this.map.flyTo({
            center: [Number(this.studentLng), Number(this.studentLat)],
            zoom: 17,
            duration: 500,
        });
    },

    fitAllPoints(animate = true) {
        if (!this.map) {
            return;
        }

        const hasOrigin = this.isValidCoord(this.originLat, this.originLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (hasOrigin && hasStudent) {
            const bounds = new LngLatBounds()
                .extend([Number(this.originLng), Number(this.originLat)])
                .extend([Number(this.studentLng), Number(this.studentLat)]);

            const container = this.map.getContainer();
            const width = container?.clientWidth || 360;
            const height = container?.clientHeight || 320;
            const isCompact = width < 560;

            const topHudHeight = this._overlayTopEl?.offsetHeight || (isCompact ? 46 : 42);
            const bottomBarHeight = this._overlayBottomEl?.offsetHeight || (isCompact ? 44 : 40);

            const desiredTop = isCompact ? Math.max(58, topHudHeight + 20) : Math.max(76, topHudHeight + 32);
            const desiredBottom = isCompact ? Math.max(58, bottomBarHeight + 44) : Math.max(56, bottomBarHeight + 20);
            const desiredLeft = isCompact ? 34 : 52;
            const desiredRight = isCompact ? 50 : 76;

            const maxVertPad = Math.max(16, Math.floor((height - 60) / 2));
            const maxHorizPad = Math.max(16, Math.floor((width - 60) / 2));

            this.map.fitBounds(bounds, {
                padding: {
                    top: Math.min(desiredTop, maxVertPad),
                    bottom: Math.min(desiredBottom, maxVertPad),
                    left: Math.min(desiredLeft, maxHorizPad),
                    right: Math.min(desiredRight, maxHorizPad),
                },
                maxZoom: 17,
                duration: animate ? 550 : 0,
            });
        } else if (hasStudent) {
            this.focusStudent();
        } else if (hasOrigin) {
            this.focusOrigin();
        }
    },

    clearUserLocationMarker() {
        if (this.userLocationMarker) {
            this.userLocationMarker.remove();
            this.userLocationMarker = null;
        }
    },

    renderUserLocationMarker(lat, lng) {
        if (!this.map || !this.isValidCoord(lat, lng)) {
            return;
        }

        const lngLat = [Number(lng), Number(lat)];

        if (!this.userLocationMarker) {
            const el = document.createElement('div');
            el.title = 'Lokasi Anda saat ini';
            el.style.width = '18px';
            el.style.height = '18px';
            el.style.borderRadius = '9999px';
            el.style.backgroundColor = '#2563eb';
            el.style.border = '3px solid #ffffff';
            el.style.boxShadow = '0 0 0 6px rgba(37, 99, 235, 0.25), 0 2px 6px rgba(15, 23, 42, 0.35)';
            el.style.cursor = 'pointer';
            el.style.zIndex = '5';

            const gpsBadge = document.createElement('div');
            gpsBadge.textContent = 'Lokasi Anda';
            gpsBadge.style.position = 'absolute';
            gpsBadge.style.top = 'calc(100% + 7px)';
            gpsBadge.style.left = '50%';
            gpsBadge.style.transform = 'translateX(-50%)';
            gpsBadge.style.backgroundColor = '#1d4ed8';
            gpsBadge.style.color = '#ffffff';
            gpsBadge.style.fontSize = '10px';
            gpsBadge.style.fontWeight = '700';
            gpsBadge.style.lineHeight = '1.15';
            gpsBadge.style.padding = '2px 6px';
            gpsBadge.style.borderRadius = '6px';
            gpsBadge.style.border = '1.5px solid #ffffff';
            gpsBadge.style.whiteSpace = 'nowrap';
            gpsBadge.style.boxShadow = '0 2px 6px rgba(15, 23, 42, 0.38)';
            el.appendChild(gpsBadge);

            this.userLocationMarker = new Marker({ element: el, anchor: 'center' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -14], top: [0, 38], left: [14, 0], right: [-14, 0] },
                }).setDOMContent(
                    this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
                ))
                .addTo(this.map);
        } else {
            this.userLocationMarker.setLngLat(lngLat);
            this.userLocationMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent('Lokasi Anda saat ini', lat, lng),
            );
        }
    },

    clearOriginMarker() {
        if (this.originMarker) {
            this.originMarker.remove();
            this.originMarker = null;
        }
    },

    renderOriginMarker() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            this.clearOriginMarker();

            return;
        }

        const lngLat = [Number(this.originLng), Number(this.originLat)];
        const label = this.originLabel || 'Titik asal';
        const parsedLabel = this.parsePinLabel(label);
        const popupContent = this.buildMarkerPopupContent(
            label,
            this.originLat,
            this.originLng,
            { customUrl: this.originMapsUrl },
        );

        if (!this.originMarker) {
            const originEl = this.createLabeledPinElement({
                color: '#0f172a',
                badgeBg: '#0f172a',
                badgeAccent: '#c4b5fd',
                title: parsedLabel.title,
                subtitle: parsedLabel.subtitle,
                placement: 'top',
                zIndex: '10',
            });

            this.originMarker = new Marker({ element: originEl, anchor: 'bottom' })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -78], top: [0, 8], left: [20, -24], right: [-20, -24] },
                }).setDOMContent(popupContent))
                .addTo(this.map);
        } else {
            this.originMarker.setLngLat(lngLat);
            this.updateLabeledPinText(this.originMarker, parsedLabel.title, parsedLabel.subtitle);
            this.originMarker.getPopup()?.setDOMContent(popupContent);
        }
    },

    updateOrigin(detail = {}) {
        this.originLat = detail.lat ?? null;
        this.originLng = detail.lng ?? null;
        this.originLabel = detail.label ?? 'Titik asal';
        this.originMapsUrl = detail.mapsUrl ?? null;
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        if (!this.hasOrigin) {
            this.clearOriginMarker();
            this.clearRouteLine();
            this.updateCoordHud();

            return;
        }

        if (!this.map) {
            this.$nextTick(() => this.mountMap());

            return;
        }

        this.renderOriginMarker();

        if (this.studentMarker && this.isValidCoord(this.studentLat, this.studentLng)) {
            this.studentMarker.getPopup()?.setDOMContent(
                this.buildMarkerPopupContent(
                    'Titik rumah belajar (geser untuk pindah)',
                    this.studentLat,
                    this.studentLng,
                    { routeFromOrigin: true },
                ),
            );
            this.syncLiveGoogleMapsLinks(this.studentLat, this.studentLng);
        }

        this.renderRouteLine();
        this.updateCoordHud();

        if (!this.isValidCoord(this.studentLat, this.studentLng)) {
            this.map.flyTo({
                center: [Number(this.originLng), Number(this.originLat)],
                zoom: 15,
            });
        }
    },

    updateStudentPin(lat, lng, centerMap, zoomLevel = 16) {
        this.studentLat = lat;
        this.studentLng = lng;

        if (!this.map || !this.isValidCoord(lat, lng)) {
            if (this.studentMarker) {
                this.studentMarker.remove();
                this.studentMarker = null;
            }
            this.clearUserLocationMarker();
            this.clearRouteLine();
            this.updateCoordHud();

            return;
        }

        const lngLat = [Number(lng), Number(lat)];
        const studentPopupContent = this.buildMarkerPopupContent(
            'Titik rumah belajar (geser untuk pindah)',
            lat,
            lng,
            { routeFromOrigin: true },
        );

        if (!this.studentMarker) {
            const studentEl = this.createLabeledPinElement({
                color: '#d97706',
                badgeBg: '#b45309',
                badgeText: '#ffffff',
                title: 'Titik Rumah',
                placement: 'right',
                zIndex: '15',
                draggable: true,
            });

            this.studentMarker = new Marker({
                element: studentEl,
                anchor: 'bottom',
                draggable: true,
            })
                .setLngLat(lngLat)
                .setPopup(new Popup({
                    offset: { bottom: [0, -40], top: [0, 8], left: [18, -18], right: [-18, -18] },
                }).setDOMContent(studentPopupContent))
                .addTo(this.map);

            const el = this.studentMarker.getElement();
            el.style.cursor = 'grab';
            el.title = 'Geser pin untuk menyesuaikan titik rumah';

            this.studentMarker.on('dragstart', () => {
                el.style.cursor = 'grabbing';
                el.classList.add('aqila-pin-dragging');
                this.isDraggingPin = true;
                if (this.studentMarker.getPopup()?.isOpen()) {
                    this.studentMarker.togglePopup();
                }
                this.updateCoordHud();
            });

            this.studentMarker.on('drag', () => {
                const pos = this.studentMarker.getLngLat();
                const liveLat = Number(pos.lat.toFixed(7));
                const liveLng = Number(pos.lng.toFixed(7));

                this.studentLat = liveLat;
                this.studentLng = liveLng;
                this.syncLiveCoordinateInputs(liveLat, liveLng, false);
                this.syncLiveGoogleMapsLinks(liveLat, liveLng);
                this.renderRouteLine();
                this.updateCoordHud();
            });

            this.studentMarker.on('dragend', () => {
                el.style.cursor = 'grab';
                el.classList.remove('aqila-pin-dragging');
                this.isDraggingPin = false;
                const pos = this.studentMarker.getLngLat();
                const nextLat = Number(pos.lat.toFixed(7));
                const nextLng = Number(pos.lng.toFixed(7));

                this.studentLat = nextLat;
                this.studentLng = nextLng;
                this.syncLiveCoordinateInputs(nextLat, nextLng, true);
                this.syncLiveGoogleMapsLinks(nextLat, nextLng);
                this.renderRouteLine();
                this.updateCoordHud();
                this.locationError = '';
                this.locationStatus = `Pin dipindahkan ke ${nextLat}, ${nextLng}.`;
                this.studentMarker.getPopup()?.setDOMContent(
                    this.buildMarkerPopupContent(
                        'Titik rumah belajar (geser untuk pindah)',
                        nextLat,
                        nextLng,
                        { routeFromOrigin: true },
                    ),
                );
                Promise.resolve(this.$wire.setCoordinates(nextLat, nextLng)).catch(() => {
                    if (!this._destroyed) {
                        this.locationError = 'Gagal mengirim koordinat ke server. Coba lagi.';
                    }
                });
            });
        } else {
            this.studentMarker.setLngLat(lngLat);
            this.studentMarker.getPopup()?.setDOMContent(studentPopupContent);
        }

        this.syncLiveCoordinateInputs(lat, lng);
        this.syncLiveGoogleMapsLinks(lat, lng);
        this.renderRouteLine();
        this.updateCoordHud();

        if (centerMap) {
            this.map.flyTo({ center: lngLat, zoom: zoomLevel });
        }
    },

    destroy() {
        this.clearUserLocationMarker();
        this._copyLiveEl = null;
        this._destroyed = true;

        if (this._onOriginUpdated) {
            window.removeEventListener('booking-origin-updated', this._onOriginUpdated);
            this._onOriginUpdated = null;
        }

        if (this._onCoordinatesUpdated) {
            window.removeEventListener('booking-coordinates-updated', this._onCoordinatesUpdated);
            this._onCoordinatesUpdated = null;
        }

        if (this._resizeObserver) {
            this._resizeObserver.disconnect();
            this._resizeObserver = null;
        }

        this.clearOriginMarker();

        if (this.studentMarker) {
            this.studentMarker.remove();
            this.studentMarker = null;
        }

        if (this.userLocationMarker) {
            this.userLocationMarker.remove();
            this.userLocationMarker = null;
        }

        this.clearRouteLine();
        clearTimeout(this._copyTimer);
        this._overlayTopEl?.remove();
        this._overlayBottomEl?.remove();
        this._overlayTopEl = null;
        this._overlayBottomEl = null;
        this._hudTextEl = null;
        this._hudBadgeEl = null;
        this._hudCopyBtn = null;
        this._fitBtn = null;
        this._homeBtn = null;
        this._styleReady = false;
        this._hasInitialFitted = false;

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
    },
});