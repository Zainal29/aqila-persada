import 'maplibre-gl/dist/maplibre-gl.css';
import { Map, Marker, NavigationControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

setWorkerUrl(workerUrl);

const OPENFREEMAP_STYLE = 'https://tiles.openfreemap.org/styles/liberty';

window.studentTrackingMap = (config) => ({
    map: null,
    mentorMarker: null,
    studentMarker: null,
    mentorLat: config.mentorLat ?? null,
    mentorLng: config.mentorLng ?? null,
    studentLat: config.studentLat ?? null,
    studentLng: config.studentLng ?? null,
    mapError: false,

    init() {
        window.addEventListener('tracking-position-updated', (event) => {
            this.mentorLat = event.detail.mentorLat ?? null;
            this.mentorLng = event.detail.mentorLng ?? null;
            this.studentLat = event.detail.studentLat ?? null;
            this.studentLng = event.detail.studentLng ?? null;

            if (!this.map) {
                this.$nextTick(() => this.mountMap());

                return;
            }

            this.renderMarkers();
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
            this.map = new Map({
                container,
                style: OPENFREEMAP_STYLE,
                center,
                zoom: 14,
                attributionControl: true,
            });

            this.map.addControl(new NavigationControl(), 'top-right');

            this.map.on('load', () => {
                this.mapError = false;
                this.renderMarkers();
            });

            this.map.on('error', () => {
                this.mapError = true;
            });
        } catch {
            this.mapError = true;
        }
    },

    renderMarkers() {
        if (!this.map) {
            return;
        }

        if (this.isValidCoord(this.studentLat, this.studentLng)) {
            const studentLngLat = [Number(this.studentLng), Number(this.studentLat)];

            if (!this.studentMarker) {
                this.studentMarker = new Marker({ color: '#0f172a' })
                    .setLngLat(studentLngLat)
                    .addTo(this.map);
            } else {
                this.studentMarker.setLngLat(studentLngLat);
            }
        }

        if (this.isValidCoord(this.mentorLat, this.mentorLng)) {
            const mentorLngLat = [Number(this.mentorLng), Number(this.mentorLat)];

            if (!this.mentorMarker) {
                this.mentorMarker = new Marker({ color: '#d97706' })
                    .setLngLat(mentorLngLat)
                    .addTo(this.map);
            } else {
                this.mentorMarker.setLngLat(mentorLngLat);
            }

            this.map.panTo(mentorLngLat);
        }
    },

    destroy() {
        if (this.map) {
            this.map.remove();
            this.map = null;
        }
    },
});
