import 'maplibre-gl/dist/maplibre-gl.css';
import { GeolocateControl, Map, Marker, NavigationControl, Popup, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const OPENFREEMAP_LIBERTY_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

// TODO: Geser koordinat sementara Pedurungan Tengah ke titik gerbang No. 2 lewat Google Maps sebelum rilis produksi.
const FALLBACK_LNG = 110.4785;
const FALLBACK_LAT = -7.001;

function parseCoord(value, min, max, fallback) {
    const num = Number(value);

    if (Number.isFinite(num) && num >= min && num <= max) {
        return num;
    }

    return fallback;
}

function buildMarkerElement(label) {
    const wrapper = document.createElement('div');
    wrapper.className = 'ap-map-marker';
    wrapper.style.display = 'flex';
    wrapper.style.flexDirection = 'column';
    wrapper.style.alignItems = 'center';
    wrapper.style.gap = '4px';
    wrapper.style.cursor = 'pointer';

    const tag = document.createElement('span');
    tag.textContent = label;
    tag.style.padding = '3px 9px';
    tag.style.borderRadius = '9999px';
    tag.style.backgroundColor = '#6b2380';
    tag.style.color = '#ffffff';
    tag.style.border = '2px solid #ffffff';
    tag.style.fontSize = '11px';
    tag.style.fontWeight = '700';
    tag.style.lineHeight = '1.2';
    tag.style.whiteSpace = 'nowrap';
    tag.style.boxShadow = '0 4px 12px rgba(43, 19, 53, 0.25)';

    const pin = document.createElement('span');
    pin.style.width = '14px';
    pin.style.height = '14px';
    pin.style.borderRadius = '9999px';
    pin.style.backgroundColor = '#6b2380';
    pin.style.border = '3px solid #ffffff';
    pin.style.boxShadow = '0 2px 8px rgba(43, 19, 53, 0.32)';

    wrapper.append(tag, pin);

    return wrapper;
}

function buildPopupContent(title, address, mapsUrl) {
    const container = document.createElement('div');
    container.style.fontFamily = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    container.style.fontSize = '12px';
    container.style.lineHeight = '1.5';
    container.style.maxWidth = '230px';
    container.style.color = '#1e1b24';

    const heading = document.createElement('p');
    heading.style.fontWeight = '700';
    heading.style.fontSize = '13px';
    heading.style.margin = '0 0 4px';
    heading.style.color = '#6b2380';
    heading.textContent = title;

    const desc = document.createElement('p');
    desc.style.margin = '0 0 10px';
    desc.style.color = '#1e1b24';
    desc.textContent = address;

    container.append(heading, desc);

    if (mapsUrl) {
        const link = document.createElement('a');
        link.href = mapsUrl;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = 'Buka Rute Google Maps';
        link.style.display = 'inline-flex';
        link.style.alignItems = 'center';
        link.style.padding = '6px 10px';
        link.style.borderRadius = '8px';
        link.style.backgroundColor = '#6b2380';
        link.style.color = '#ffffff';
        link.style.fontSize = '11px';
        link.style.fontWeight = '700';
        link.style.textDecoration = 'none';
        container.append(link);
    }

    return container;
}

window.aqilaLocationMap = (config = {}) => ({
    map: null,
    mapLoaded: false,
    mapError: false,
    resizeObserver: null,

    init() {
        this.$nextTick(() => this.mount());
    },

    mount() {
        const container = this.$refs.mapContainer;
        if (!container || this.map) {
            return;
        }

        const lng = parseCoord(config.lng, -180, 180, FALLBACK_LNG);
        const lat = parseCoord(config.lat, -90, 90, FALLBACK_LAT);
        const label = config.label || 'Bimbel Aqila';
        const title = config.title || 'Bimbel Aqila Semarang';
        const address = config.address || 'Jl. Taman Tlogomulyo No.2, Pedurungan Tengah, Kec. Pedurungan, Kota Semarang, Jawa Tengah 50192';
        const mapsUrl = config.mapsUrl || `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${lat},${lng}`)}`;

        try {
            this.mapError = false;
            this.map = new Map({
                container,
                style: OPENFREEMAP_LIBERTY_STYLE,
                center: [lng, lat],
                zoom: Number(config.zoom) || 15,
                maxZoom: 19,
                attributionControl: true,
            });

            this.map.addControl(
                new NavigationControl({ showCompass: true, showZoom: true }),
                'top-right',
            );

            this.map.addControl(
                new GeolocateControl({
                    positionOptions: { enableHighAccuracy: true },
                    trackUserLocation: false,
                }),
                'top-right',
            );

            const popup = new Popup({ offset: 32, maxWidth: '260px' }).setDOMContent(
                buildPopupContent(title, address, mapsUrl),
            );

            new Marker({ element: buildMarkerElement(label), anchor: 'bottom' })
                .setLngLat([lng, lat])
                .setPopup(popup)
                .addTo(this.map);

            if (typeof ResizeObserver !== 'undefined') {
                this.resizeObserver = new ResizeObserver(() => {
                    this.map?.resize();
                });
                this.resizeObserver.observe(container);
            }

            this.map.on('load', () => {
                this.mapLoaded = true;
                this.mapError = false;
            });

            this.map.on('error', (event) => {
                const isSingleTileError = this.mapLoaded && Boolean(event?.tile || event?.sourceId);
                if (isSingleTileError) {
                    return;
                }

                this.mapError = true;
            });
        } catch {
            this.mapError = true;
        }
    },

    destroy() {
        if (this.resizeObserver) {
            this.resizeObserver.disconnect();
            this.resizeObserver = null;
        }

        if (this.map) {
            this.map.remove();
            this.map = null;
        }

        this.mapLoaded = false;
    },
});

window.dispatchEvent(new CustomEvent('aqila-location-map:ready'));
