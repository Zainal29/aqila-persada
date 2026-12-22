import 'maplibre-gl/dist/maplibre-gl.css';
import { Map, Marker, NavigationControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const OPENFREEMAP_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

window.bookingDistanceMap = (config) => ({
    map: null,
    originMarker: null,
    studentMarker: null,
    originLat: config.originLat,
    originLng: config.originLng,
    originLabel: config.originLabel ?? 'Titik asal',
    studentLat: config.studentLat,
    studentLng: config.studentLng,
    mapError: false,
    hasOrigin: false,

    init() {
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        window.addEventListener('booking-origin-updated', (event) => {
            this.updateOrigin(event.detail);
        });

        window.addEventListener('booking-coordinates-updated', (event) => {
            this.updateStudentPin(event.detail.lat, event.detail.lng, true);
        });

        this.$nextTick(() => this.mountMap());
    },

    isValidCoord(lat, lng) {
        return (
            lat !== null &&
            lat !== '' &&
            lng !== null &&
            lng !== '' &&
            Number.isFinite(Number(lat)) &&
            Number.isFinite(Number(lng)) &&
            Number(lat) >= -90 &&
            Number(lat) <= 90 &&
            Number(lng) >= -180 &&
            Number(lng) <= 180
        );
    },

    mountMap() {
        const container = this.$refs.mapContainer;

        if (!container || !this.hasOrigin) {
            return;
        }

        if (this.map) {
            this.map.resize();

            return;
        }

        const initialCenter = this.isValidCoord(this.studentLat, this.studentLng)
            ? [Number(this.studentLng), Number(this.studentLat)]
            : [Number(this.originLng), Number(this.originLat)];

        try {
            this.map = new Map({
                container,
                style: OPENFREEMAP_STYLE,
                center: initialCenter,
                zoom: 13,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');

            this.map.on('load', () => {
                this.mapError = false;
                this.renderOriginMarker();

                if (this.isValidCoord(this.studentLat, this.studentLng)) {
                    this.updateStudentPin(Number(this.studentLat), Number(this.studentLng), false);
                }
            });

            this.map.on('error', () => {
                this.mapError = true;
            });

            this.map.on('click', (event) => {
                const lat = Number(event.lngLat.lat.toFixed(7));
                const lng = Number(event.lngLat.lng.toFixed(7));

                this.updateStudentPin(lat, lng, false);
                this.$wire.setCoordinates(lat, lng);
            });
        } catch {
            this.mapError = true;
        }
    },

    renderOriginMarker() {
        if (!this.map || !this.isValidCoord(this.originLat, this.originLng)) {
            if (this.originMarker) {
                this.originMarker.remove();
                this.originMarker = null;
            }

            return;
        }

        const lngLat = [Number(this.originLng), Number(this.originLat)];

        if (!this.originMarker) {
            this.originMarker = new Marker({ color: '#0f172a' })
                .setLngLat(lngLat)
                .addTo(this.map);
        } else {
            this.originMarker.setLngLat(lngLat);
        }
    },

    updateOrigin(detail) {
        this.originLat = detail.lat ?? null;
        this.originLng = detail.lng ?? null;
        this.originLabel = detail.label ?? 'Titik asal';
        this.hasOrigin = this.isValidCoord(this.originLat, this.originLng);

        if (!this.hasOrigin) {
            return;
        }

        if (!this.map) {
            this.$nextTick(() => this.mountMap());

            return;
        }

        this.renderOriginMarker();

        if (!this.isValidCoord(this.studentLat, this.studentLng)) {
            this.map.flyTo({
                center: [Number(this.originLng), Number(this.originLat)],
                zoom: 13,
            });
        }
    },

    updateStudentPin(lat, lng, centerMap) {
        this.studentLat = lat;
        this.studentLng = lng;

        if (!this.map || !this.isValidCoord(lat, lng)) {
            if (this.studentMarker) {
                this.studentMarker.remove();
                this.studentMarker = null;
            }

            return;
        }

        const lngLat = [Number(lng), Number(lat)];

        if (!this.studentMarker) {
            this.studentMarker = new Marker({
                color: '#d97706',
                draggable: true,
            })
                .setLngLat(lngLat)
                .addTo(this.map);

            this.studentMarker.on('dragend', () => {
                const pos = this.studentMarker.getLngLat();
                const nextLat = Number(pos.lat.toFixed(7));
                const nextLng = Number(pos.lng.toFixed(7));

                this.studentLat = nextLat;
                this.studentLng = nextLng;
                this.$wire.setCoordinates(nextLat, nextLng);
            });
        } else {
            this.studentMarker.setLngLat(lngLat);
        }

        if (centerMap) {
            this.map.flyTo({ center: lngLat, zoom: 14 });
        }
    },

    destroy() {
        if (this.map) {
            this.map.remove();
            this.map = null;
        }
    },
});
