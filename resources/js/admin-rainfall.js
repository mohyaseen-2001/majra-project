import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { attachRainfallLayer } from './rainfall-layer';

const element = document.getElementById('admin-rainfall-map');
if (element) {
    const map = L.map(element, { scrollWheelZoom: false }).setView([31.9539, 35.9106], 8);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    for (const marker of window.majraRainfallMarkers) {
        const popup = document.createElement(marker.url ? 'a' : 'span');
        popup.textContent = marker.title;
        if (marker.url) popup.href = marker.url;
        const color = marker.type === 'closure' ? '#7c3aed' : '#dc2626';
        L.circleMarker(marker, { color, radius: 7, fillOpacity: .8 }).addTo(map).bindPopup(popup);
    }
    attachRainfallLayer(map, document.querySelector('[data-rainfall-endpoint]'));
}
