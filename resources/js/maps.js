import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import jordan from '../data/jordan-boundary.json';

window.L = L;

// Simplified Jordan ADM0 geometry by geoBoundaries (CC BY 4.0), rounded for this display.
const boundary = jordan.coordinates[0].map(([longitude, latitude]) => [latitude, longitude]);
const jordanBounds = L.latLngBounds(boundary);

export function withinJordan(latitude, longitude) {
    if (!jordanBounds.contains([latitude, longitude])) return false;
    let inside = false;
    for (let i = 0, previous = boundary.length - 1; i < boundary.length; previous = i++) {
        const [lat, lng] = boundary[i];
        const [oldLat, oldLng] = boundary[previous];
        if ((lat > latitude) !== (oldLat > latitude)
            && longitude < (oldLng - lng) * (latitude - lat) / (oldLat - lat) + lng) inside = !inside;
    }
    return inside;
}

const maskStyle = () => ({
    color: getComputedStyle(document.documentElement).getPropertyValue('--atlas-mask').trim() || '#e9e0cf',
    fillOpacity: 1,
});

function addOpenStreetMap(map) {
    return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, noWrap: true, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
    }).addTo(map);
}

function mapboxStyle() {
    return document.documentElement.dataset.theme === 'light'
        ? import.meta.env.VITE_MAPBOX_STYLE_LIGHT || 'mapbox://styles/mapbox/light-v11'
        : import.meta.env.VITE_MAPBOX_STYLE_DARK || 'mapbox://styles/mapbox/dark-v11';
}

export function createJordanMap(element, { center, zoom } = {}) {
    const map = L.map(element, {
        scrollWheelZoom: false,
        minZoom: 6,
        maxZoom: 18,
        maxBounds: jordanBounds.pad(.22),
        maxBoundsViscosity: 1,
    });
    map.getContainer().classList.add('atlas-map');
    if (center) map.setView(center, zoom);
    else map.fitBounds(jordanBounds, { padding: [12, 12] });

    map.createPane('jordanMask').style.zIndex = 350;
    const mask = L.polygon([[[-85, -180], [85, -180], [85, 180], [-85, 180]], boundary], {
        pane: 'jordanMask', interactive: false, stroke: false, fillRule: 'evenodd', ...maskStyle(),
    }).addTo(map);
    L.polyline(boundary, { pane: 'jordanMask', interactive: false, weight: 1, color: '#5a7f80', opacity: .85 }).addTo(map);
    map.attributionControl.addAttribution('<a href="https://www.geoboundaries.org/">geoBoundaries</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>');

    let mapboxLayer;
    let openStreetMap;
    const fallback = () => {
        if (mapboxLayer) {
            if (map.hasLayer(mapboxLayer)) map.removeLayer(mapboxLayer);
            mapboxLayer = undefined;
        }
        openStreetMap ??= addOpenStreetMap(map);
    };
    const token = import.meta.env.VITE_MAPBOX_TOKEN;
    if (!token?.startsWith('pk.')) {
        fallback();
    } else {
        import('./mapbox-basemap').then(({ addMapboxBasemap }) => {
            if (!map.getContainer().isConnected) return;
            mapboxLayer = addMapboxBasemap(map, token, mapboxStyle());
            const gl = mapboxLayer.getMapboxMap();
            gl.on('error', ({ error }) => {
                if ([401, 403, 404].includes(error?.status)) fallback();
            });
        }).catch(fallback);
    }

    const theme = new MutationObserver(() => {
        mask.setStyle(maskStyle());
        mapboxLayer?.getMapboxMap().setStyle(mapboxStyle());
    });
    theme.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    map.once('unload', () => theme.disconnect());

    return map;
}

export function alertCluster(map) {
    return new MarkerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 45,
        animate: !matchMedia('(prefers-reduced-motion: reduce)').matches,
        iconCreateFunction: (cluster) => L.divIcon({
            className: 'atlas-cluster',
            html: String(cluster.getChildCount()),
            iconSize: [42, 42],
        }),
    }).addTo(map);
}

window.majraMaps = { createJordanMap, alertCluster, withinJordan };
