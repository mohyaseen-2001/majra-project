import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { attachRainfallLayer } from './rainfall-layer';
import { createJordanMap, withinJordan } from './maps';

const element = document.getElementById('admin-rainfall-map');
if (element) {
    const map = createJordanMap(element, { center: [31.9539, 35.9106], zoom: 8 });
    for (const marker of window.majraRainfallMarkers) {
        if (!withinJordan(marker.lat, marker.lng)) continue;
        const popup = document.createElement(marker.url ? 'a' : 'span');
        popup.textContent = marker.title;
        if (marker.url) popup.href = marker.url;
        const color = marker.type === 'closure' ? '#7c3aed' : '#dc2626';
        L.circleMarker(marker, { color, radius: 7, fillOpacity: .8 }).addTo(map).bindPopup(popup);
    }
    attachRainfallLayer(map, document.querySelector('[data-rainfall-endpoint]'));
}
