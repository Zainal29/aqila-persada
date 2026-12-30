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
        { id: 'esri-imagery-layer', type: 'raster', source: 'esri-imagery' },
        { id: 'esri-roads-layer', type: 'raster', source: 'esri-roads' },
        { id: 'esri-labels-layer', type: 'raster', source: 'esri-labels' },
    ],
};

function ensureDynamicStyles() {
    if (document.getElementById('aqila-map-dynamic-css')) return;
    const style = document.createElement('style');
    style.id = 'aqila-map-dynamic-css';
    style.textContent = `
        @keyframes aqila-map-pulse {
            0% { transform: scale(0.9); opacity: 0.72; }
            75% { transform: scale(2.45); opacity: 0; }
            100% { transform: scale(2.45); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
}

function isValidCoord(lat, lng) {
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
}

function createCircleFeature(lng, lat, radiusMeters, steps = 64) {
    const earthRadius = 6371008.8;
    const latRad = (lat * Math.PI) / 180;
    const lngRad = (lng * Math.PI) / 180;
    const angularDist = radiusMeters / earthRadius;
    const coords = [];

    for (let i = 0; i <= steps; i++) {
        const bearing = (i * 2 * Math.PI) / steps;
        const sinLat =
            Math.sin(latRad) * Math.cos(angularDist) +
            Math.cos(latRad) * Math.sin(angularDist) * Math.cos(bearing);
        const destLat = Math.asin(Math.max(-1, Math.min(1, sinLat)));
        const destLng =
            lngRad +
            Math.atan2(
                Math.sin(bearing) * Math.sin(angularDist) * Math.cos(latRad),
                Math.cos(angularDist) - Math.sin(latRad) * Math.sin(destLat),
            );
        coords.push([(destLng * 180) / Math.PI, (destLat * 180) / Math.PI]);
    }

    return {
        type: 'Feature',
        geometry: {
            type: 'Polygon',
            coordinates: [coords],
        },
        properties: {},
    };
}

function extendBoundsWithCircle(bounds, lng, lat, radiusMeters) {
    const circle = createCircleFeature(lng, lat, radiusMeters, 32);
    circle.geometry.coordinates[0].forEach((pt) => bounds.extend(pt));
}

function createPulsingMarkerElement(color = '#16a34a') {
    ensureDynamicStyles();
    const wrap = document.createElement('div');
    wrap.style.cssText = 'position:relative;width:22px;height:22px;display:flex;align-items:center;justify-content:center;';

    const ring = document.createElement('span');
    ring.style.cssText = `position:absolute;inset:0;border-radius:9999px;background:${color};opacity:0.45;animation:aqila-map-pulse 1.6s ease-out infinite;`;

    const dot = document.createElement('span');
    dot.style.cssText = `position:relative;width:14px;height:14px;border-radius:9999px;background:${color};border:2.5px solid #ffffff;box-shadow:0 2px 6px rgba(0,0,0,0.32);`;

    wrap.appendChild(ring);
    wrap.appendChild(dot);
    return wrap;
}

function createPinPopup(lng, lat, text, offset = 38, closeOnClick = false) {
    const labelEl = document.createElement('div');
    labelEl.textContent = String(text).trim();
    labelEl.style.cssText = 'color:#2b1335;font-size:12px;font-weight:700;line-height:1.25;max-width:200px;text-align:center;word-break:break-word;';

    return new Popup({
        offset,
        closeButton: false,
        closeOnClick,
        focusAfterOpen: false,
        maxWidth: '220px',
    })
        .setLngLat([lng, lat])
        .setDOMContent(labelEl);
}

function stylePinPopup(popup, accentColor = '#6b2380') {
    const rootEl = popup.getElement();
    const contentEl = rootEl?.querySelector('.maplibregl-popup-content');
    if (rootEl) {
        rootEl.style.pointerEvents = 'none';
    }
    if (contentEl) {
        contentEl.style.padding = '5px 10px';
        contentEl.style.borderRadius = '10px';
        contentEl.style.backgroundColor = '#ffffff';
        contentEl.style.boxShadow = '0 4px 12px rgba(43, 19, 53, 0.22)';
        if (/^#[0-9a-fA-F]{6}$/.test(accentColor)) {
            contentEl.style.border = `1px solid ${accentColor}44`;
        }
    }
}

window.createPortalMap = (container, config = {}) => {
    let currentStyle = config.style === 'satellite' ? 'satellite' : 'street';
    let mapLoaded = false;
    const isReadonly = Boolean(config.readonly);

    const hasInitial = isValidCoord(config.lat, config.lng);
    const hasSecondary = isValidCoord(config.secondaryLat, config.secondaryLng);
    const hasFixedRadiusCenter = isValidCoord(config.radiusCenterLat, config.radiusCenterLng);

    const startLat = hasInitial ? Number(config.lat) : Number(config.fallbackLat ?? -6.9932);
    const startLng = hasInitial ? Number(config.lng) : Number(config.fallbackLng ?? 110.4203);
    const initialZoom = Number.isFinite(Number(config.zoom)) ? Number(config.zoom) : (hasInitial ? 16 : 13);

    const primaryColor = config.markerColor || '#6b2380';
    const secondaryPulse = Boolean(config.secondaryPulse);
    const secondaryColor = config.secondaryColor || (secondaryPulse ? '#16a34a' : '#276318');
    const showRouteLine = config.showRouteLine !== false;

    let currentRadius = Number.isFinite(Number(config.radiusMeters)) && Number(config.radiusMeters) > 0
        ? Number(config.radiusMeters)
        : 0;
    let radiusCenterLat = hasFixedRadiusCenter ? Number(config.radiusCenterLat) : startLat;
    let radiusCenterLng = hasFixedRadiusCenter ? Number(config.radiusCenterLng) : startLng;

    const secLat = hasSecondary ? Number(config.secondaryLat) : null;
    const secLng = hasSecondary ? Number(config.secondaryLng) : null;
    const samePoint = hasSecondary && Math.abs(startLat - secLat) < 1e-6 && Math.abs(startLng - secLng) < 1e-6;

    const map = new Map({
        container,
        style: currentStyle === 'satellite' ? SATELLITE_STYLE : STREET_STYLE,
        center: [startLng, startLat],
        zoom: initialZoom,
        maxZoom: 19,
        attributionControl: true,
    });

    map.addControl(new NavigationControl(), 'top-right');

    const marker = new Marker({ color: primaryColor, draggable: !isReadonly })
        .setLngLat([startLng, startLat])
        .addTo(map);

    let primaryPopup = null;
    if (config.popupText && String(config.popupText).trim() !== '') {
        primaryPopup = createPinPopup(startLng, startLat, config.popupText, 38, !isReadonly);
        if (isReadonly) {
            primaryPopup.addTo(map);
            stylePinPopup(primaryPopup, primaryColor);
        } else {
            marker.setPopup(primaryPopup);
        }
    }

    let secondaryPopup = null;
    if (hasSecondary) {
        const secondaryMarker = secondaryPulse
            ? new Marker({ element: createPulsingMarkerElement(secondaryColor), anchor: 'center', draggable: false })
            : new Marker({ color: secondaryColor, draggable: false });

        secondaryMarker.setLngLat([secLng, secLat]).addTo(map);

        if (config.secondaryPopupText && String(config.secondaryPopupText).trim() !== '') {
            const secOffset = secondaryPulse ? (samePoint ? 56 : 18) : (samePoint ? 62 : 38);
            secondaryPopup = createPinPopup(
                secLng,
                secLat,
                config.secondaryPopupText,
                secOffset,
                !isReadonly || samePoint,
            );

            if (isReadonly && !samePoint) {
                secondaryPopup.addTo(map);
                stylePinPopup(secondaryPopup, secondaryColor);
            } else {
                secondaryMarker.setPopup(secondaryPopup);
            }
        }
    }

    function syncOverlays() {
        const isSat = currentStyle === 'satellite';

        if (currentRadius > 0 && isValidCoord(radiusCenterLat, radiusCenterLng)) {
            const circleData = createCircleFeature(radiusCenterLng, radiusCenterLat, currentRadius);
            const fillColor = isSat ? '#a855f7' : '#6b2380';
            const fillOpacity = isSat ? 0.2 : 0.12;
            const lineColor = isSat ? '#d8b4fe' : '#6b2380';

            const existingRadius = map.getSource('aqila-radius-source');
            if (existingRadius) {
                existingRadius.setData(circleData);
                if (map.getLayer('aqila-radius-fill')) {
                    map.setPaintProperty('aqila-radius-fill', 'fill-color', fillColor);
                    map.setPaintProperty('aqila-radius-fill', 'fill-opacity', fillOpacity);
                }
                if (map.getLayer('aqila-radius-line')) {
                    map.setPaintProperty('aqila-radius-line', 'line-color', lineColor);
                }
            } else {
                map.addSource('aqila-radius-source', {
                    type: 'geojson',
                    data: circleData,
                });
                map.addLayer({
                    id: 'aqila-radius-fill',
                    type: 'fill',
                    source: 'aqila-radius-source',
                    paint: {
                        'fill-color': fillColor,
                        'fill-opacity': fillOpacity,
                    },
                });
                map.addLayer({
                    id: 'aqila-radius-line',
                    type: 'line',
                    source: 'aqila-radius-source',
                    paint: {
                        'line-color': lineColor,
                        'line-width': 2.5,
                        'line-dasharray': [2, 2],
                        'line-opacity': 0.92,
                    },
                });
            }
        } else {
            if (map.getLayer('aqila-radius-fill')) map.removeLayer('aqila-radius-fill');
            if (map.getLayer('aqila-radius-line')) map.removeLayer('aqila-radius-line');
            if (map.getSource('aqila-radius-source')) map.removeSource('aqila-radius-source');
        }

        if (showRouteLine && hasSecondary && !samePoint) {
            const routeData = {
                type: 'Feature',
                geometry: {
                    type: 'LineString',
                    coordinates: [
                        [secLng, secLat],
                        [startLng, startLat],
                    ],
                },
                properties: {},
            };
            const routeColor = isSat
                ? (secondaryPulse ? '#4ade80' : '#86efac')
                : (secondaryPulse ? '#16a34a' : '#276318');

            const existingRoute = map.getSource('aqila-route-source');
            if (existingRoute) {
                existingRoute.setData(routeData);
                if (map.getLayer('aqila-route-line')) {
                    map.setPaintProperty('aqila-route-line', 'line-color', routeColor);
                }
            } else {
                map.addSource('aqila-route-source', {
                    type: 'geojson',
                    data: routeData,
                });
                map.addLayer({
                    id: 'aqila-route-line',
                    type: 'line',
                    source: 'aqila-route-source',
                    layout: {
                        'line-cap': 'round',
                        'line-join': 'round',
                    },
                    paint: {
                        'line-color': routeColor,
                        'line-width': 3,
                        'line-dasharray': [2, 1.5],
                        'line-opacity': 0.95,
                    },
                });
            }
        }
    }

    function fitToContent(duration = 0) {
        const shouldFitBounds = (hasSecondary && !samePoint) || currentRadius > 0;
        if (!shouldFitBounds) return;

        const bounds = new LngLatBounds();
        bounds.extend([startLng, startLat]);
        if (hasSecondary && !samePoint) {
            bounds.extend([secLng, secLat]);
        }
        if (currentRadius > 0 && isValidCoord(radiusCenterLat, radiusCenterLng)) {
            extendBoundsWithCircle(bounds, radiusCenterLng, radiusCenterLat, currentRadius);
        }

        map.fitBounds(bounds, {
            padding: hasSecondary && !samePoint ? 70 : 48,
            maxZoom: 16,
            duration,
        });
    }

    map.on('style.load', () => {
        try {
            syncOverlays();
        } catch (err) { console.warn('Gagal menyinkronkan overlay peta:', err); }
    });

    if (hasInitial || hasSecondary) {
        fitToContent(0);
    }

    if (!isReadonly) {
        const syncDraggableRadius = (lat, lng) => {
            if (!hasFixedRadiusCenter) {
                radiusCenterLat = lat;
                radiusCenterLng = lng;
                try {
                    syncOverlays();
                } catch (err) { console.warn('Gagal menyinkronkan overlay peta:', err); }
            }
        };

        marker.on('dragend', () => {
            const pos = marker.getLngLat();
            primaryPopup?.setLngLat([pos.lng, pos.lat]);
            syncDraggableRadius(pos.lat, pos.lng);
            config.onPick?.(pos.lat, pos.lng, true);
        });

        map.on('click', (event) => {
            if (!event?.lngLat) return;
            marker.setLngLat([event.lngLat.lng, event.lngLat.lat]);
            primaryPopup?.setLngLat([event.lngLat.lng, event.lngLat.lat]);
            syncDraggableRadius(event.lngLat.lat, event.lngLat.lng);
            config.onPick?.(event.lngLat.lat, event.lngLat.lng, true);
        });
    }

    map.on('load', () => {
        mapLoaded = true;
        try {
            syncOverlays();
        } catch (err) { console.warn('Gagal menyinkronkan overlay peta:', err); }
        config.onReady?.();
    });

    map.on('error', (event) => {
        const isSingleTileError = mapLoaded && Boolean(event?.tile || event?.sourceId);
        if (isSingleTileError) return;
        config.onError?.();
    });

    const resizeObserver = typeof ResizeObserver !== 'undefined'
        ? new ResizeObserver(() => map.resize())
        : null;
    resizeObserver?.observe(container);

    return {
        setStyle(mode) {
            if (!['street', 'satellite'].includes(mode) || mode === currentStyle) return;
            currentStyle = mode;
            map.setStyle(mode === 'satellite' ? SATELLITE_STYLE : STREET_STYLE);
        },
        setPosition(lat, lng, zoom = null) {
            if (!isValidCoord(lat, lng)) return;
            const nLat = Number(lat);
            const nLng = Number(lng);
            marker.setLngLat([nLng, nLat]);
            primaryPopup?.setLngLat([nLng, nLat]);
            if (!hasFixedRadiusCenter) {
                radiusCenterLat = nLat;
                radiusCenterLng = nLng;
                try {
                    syncOverlays();
                } catch (err) { console.warn('Gagal menyinkronkan overlay peta:', err); }
            }
            if (currentRadius > 0 && zoom === null) {
                const b = new LngLatBounds();
                extendBoundsWithCircle(b, radiusCenterLng, radiusCenterLat, currentRadius);
                map.fitBounds(b, { padding: 48, maxZoom: 16, duration: 350 });
                return;
            }
            map.flyTo({
                center: [nLng, nLat],
                zoom: zoom !== null ? zoom : Math.max(map.getZoom(), 15),
                duration: 450,
            });
        },
        setRadius(meters, shouldFit = true) {
            const parsed = Number(meters);
            currentRadius = Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
            try {
                syncOverlays();
            } catch (err) { console.warn('Gagal menyinkronkan overlay peta:', err); }
            if (shouldFit && currentRadius > 0 && isValidCoord(radiusCenterLat, radiusCenterLng)) {
                const b = new LngLatBounds();
                extendBoundsWithCircle(b, radiusCenterLng, radiusCenterLat, currentRadius);
                map.fitBounds(b, { padding: 48, maxZoom: 16, duration: 300 });
            }
        },
        resize() {
            map.resize();
        },
        destroy() {
            resizeObserver?.disconnect();
            primaryPopup?.remove();
            secondaryPopup?.remove();
            map.remove();
        },
    };
};

window.dispatchEvent(new Event('portal-map-picker:ready'));