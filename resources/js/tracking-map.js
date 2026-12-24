import 'maplibre-gl/dist/maplibre-gl.css';
import { LngLatBounds, Map, Marker, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const STREET_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

const SATELLITE_STYLE = {
    version: 8,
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
        'esri-roads': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors',
        },
        'esri-labels': {
            type: 'raster',
            tiles: [
                'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            ],
            tileSize: 256,
            maxzoom: 19,
            attribution: 'Esri, HERE, Garmin, © OpenStreetMap contributors, and the GIS User Community',
        },
    },
    layers: [
        {
            id: 'esri-imagery-layer',
            type: 'raster',
            source: 'esri-imagery',
        },
        {
            id: 'esri-roads-layer',
            type: 'raster',
            source: 'esri-roads',
        },
        {
            id: 'esri-labels-layer',
            type: 'raster',
            source: 'esri-labels',
        },
    ],
};

window.studentTrackingMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapStyle: config.defaultStyle === 'street' ? 'street' : 'satellite',
    mentorMarker: null,
    studentMarker: null,
    mentorLat: config.mentorLat ?? null,
    mentorLng: config.mentorLng ?? null,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,
    _onPositionUpdated: null,
    _resizeObserver: null,
    _hasFitted: false,

    init() {
        this._onPositionUpdated = (event) => {
            const detail = event.detail ?? {};
            this.mentorLat = detail.mentorLat ?? null;
            this.mentorLng = detail.mentorLng ?? null;
            this.studentLat = detail.studentLat ?? null;
            this.studentLng = detail.studentLng ?? null;

            if (!this.map) {
                this.$nextTick(() => this.mountMap());

                return;
            }

            this.renderMarkers();
        };

        window.addEventListener('tracking-position-updated', this._onPositionUpdated);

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
            this.map.setStyle(this.getActiveStyle());
        }
    },

    mountMap() {
        const container = this.$refs.mapContainer;
        const hasMentor = this.isValidCoord(this.mentorLat, this.mentorLng);
        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);

        if (!container || (!hasMentor && !hasStudent)) {
            return;
        }

        if (this.map) {
            this.map.resize();
            this.renderMarkers();

            return;
        }

        const center = hasMentor
            ? [Number(this.mentorLng), Number(this.mentorLat)]
            : [Number(this.studentLng), Number(this.studentLat)];

        try {
            this.mapLoaded = false;
            this.map = new Map({
                container,
                style: this.getActiveStyle(),
                center,
                zoom: 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');

            if (typeof ResizeObserver !== 'undefined') {
                this._resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this._resizeObserver.observe(container);
            }

            this.map.on('load', () => {
                this.mapLoaded = true;
                this.mapError = false;
                this.renderMarkers();
            });

            this.map.on('error', (event) => {
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);

                if (isSingleTileError) {
                    console.warn('Tracking map tile error:', event);

                    return;
                }

                this.mapError = true;
            });
        } catch {
            this.mapError = true;
        }
    },

    buildGoogleMapsUrl(lat, lng, mode = 'search', originLat = null, originLng = null) {
        const coords = `${Number(lat).toFixed(7)},${Number(lng).toFixed(7)}`;
        const encoded = encodeURIComponent(coords);

        if (mode === 'dir') {
            if (this.isValidCoord(originLat, originLng)) {
                const originEncoded = encodeURIComponent(
                    `${Number(originLat).toFixed(7)},${Number(originLng).toFixed(7)}`,
                );

                return `https://www.google.com/maps/dir/?api=1&origin=${originEncoded}&destination=${encoded}&travelmode=two-wheeler`;
            }

            return `https://www.google.com/maps/dir/?api=1&destination=${encoded}&travelmode=two-wheeler`;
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

        const openLink = document.createElement('a');
        openLink.href = this.buildGoogleMapsUrl(lat, lng, 'search');
        openLink.target = '_blank';
        openLink.rel = 'noopener noreferrer';
        openLink.style.color = '#6d28d9';
        openLink.style.fontWeight = '700';
        openLink.style.textDecoration = 'none';
        openLink.textContent = 'Buka Maps ↗';

        const routeLink = document.createElement('a');
        routeLink.href = this.buildGoogleMapsUrl(
            lat,
            lng,
            'dir',
            options.originLat ?? null,
            options.originLng ?? null,
        );
        routeLink.target = '_blank';
        routeLink.rel = 'noopener noreferrer';
        routeLink.style.color = '#334155';
        routeLink.style.fontWeight = '600';
        routeLink.style.textDecoration = 'none';
        routeLink.textContent = options.routeLabel || 'Rute ↗';

        links.append(openLink, routeLink);
        wrap.append(label, coordText, links);

        return wrap;
    },

    renderMarkers() {
        if (!this.map) {
            return;
        }

        const hasStudent = this.isValidCoord(this.studentLat, this.studentLng);
        const hasMentor = this.isValidCoord(this.mentorLat, this.mentorLng);

        if (hasStudent) {
            const studentLngLat = [Number(this.studentLng), Number(this.studentLat)];
            const studentContent = this.buildMarkerPopupContent(
                'Lokasi belajar',
                this.studentLat,
                this.studentLng,
                hasMentor
                    ? {
                        originLat: this.mentorLat,
                        originLng: this.mentorLng,
                        routeLabel: 'Rute dari mentor ↗',
                    }
                    : {},
            );

            if (!this.studentMarker) {
                this.studentMarker = new Marker({ color: '#0f172a' })
                    .setLngLat(studentLngLat)
                    .setPopup(new Popup({ offset: 25 }).setDOMContent(studentContent))
                    .addTo(this.map);
            } else {
                this.studentMarker.setLngLat(studentLngLat);
                this.studentMarker.getPopup()?.setDOMContent(studentContent);
            }
        }

        if (hasMentor) {
            const mentorLngLat = [Number(this.mentorLng), Number(this.mentorLat)];
            const mentorContent = this.buildMarkerPopupContent(
                'Posisi mentor',
                this.mentorLat,
                this.mentorLng,
            );

            if (!this.mentorMarker) {
                this.mentorMarker = new Marker({ color: '#d97706' })
                    .setLngLat(mentorLngLat)
                    .setPopup(new Popup({ offset: 25 }).setDOMContent(mentorContent))
                    .addTo(this.map);
            } else {
                this.mentorMarker.setLngLat(mentorLngLat);
                this.mentorMarker.getPopup()?.setDOMContent(mentorContent);
            }
        }

        if (hasMentor && hasStudent && !this._hasFitted) {
            const bounds = new LngLatBounds()
                .extend([Number(this.studentLng), Number(this.studentLat)])
                .extend([Number(this.mentorLng), Number(this.mentorLat)]);
            this.map.fitBounds(bounds, { padding: 60, maxZoom: 16 });
            this._hasFitted = true;
        } else if (hasMentor) {
            this.map.panTo([Number(this.mentorLng), Number(this.mentorLat)]);
        }
    },

    destroy() {
        if (this._onPositionUpdated) {
            window.removeEventListener('tracking-position-updated', this._onPositionUpdated);
            this._onPositionUpdated = null;
        }

        if (this._resizeObserver) {
            this._resizeObserver.disconnect();
            this._resizeObserver = null;
        }

        if (this.mentorMarker) {
            this.mentorMarker.remove();
            this.mentorMarker = null;
        }

        if (this.studentMarker) {
            this.studentMarker.remove();
            this.studentMarker = null;
        }

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
        this._hasFitted = false;
    },
});