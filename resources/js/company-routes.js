import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { attachRainfallLayer } from './rainfall-layer';

const element = document.getElementById('company-route-map');
if (element) {
    const setup = window.majraRouteMap;
    const editor = document.querySelector('.route-editor');
    const pointsField = document.getElementById('route-points');
    const status = document.getElementById('route-points-status');
    const save = document.getElementById('route-save');
    const latitude = document.getElementById('route-lat');
    const longitude = document.getElementById('route-lng');
    const map = L.map(element, { scrollWheelZoom: false }).setView([31.9539, 35.9106], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    const line = L.polyline([], { color: '#10b9a6', weight: 5 }).addTo(map);
    const nodes = L.layerGroup().addTo(map);
    let points = [];
    try {
        const previous = JSON.parse(pointsField.value || '[]');
        if (Array.isArray(previous)) points = previous.filter(p => p && Number.isFinite(p.lat) && Number.isFinite(p.lng)).slice(0, 80);
    } catch {}

    if (setup.points.length) {
        const saved = L.polyline(setup.points, { color: '#2563eb', weight: 5 }).addTo(map);
        map.fitBounds(saved.getBounds(), { padding: [24, 24], maxZoom: 15 });
    }
    for (const hazard of setup.hazards) {
        const label = document.createElement('span');
        label.textContent = hazard.title;
        L.circleMarker(hazard, { radius: 8, color: hazard.type === 'closure' ? '#7c3aed' : '#dc2626', fillOpacity: .8 }).addTo(map).bindPopup(label);
    }

    function draw() {
        line.setLatLngs(points);
        nodes.clearLayers();
        for (const point of points) L.circleMarker(point, { radius: 4, color: '#0f766e' }).addTo(nodes);
        pointsField.value = JSON.stringify(points);
        status.textContent = 'عدد نقاط المسار: ' + points.length;
        save.disabled = new Set(points.map(p => p.lat + ',' + p.lng)).size < 2;
    }

    function addPoint(lat, lng) {
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < 29 || lat > 33.5 || lng < 34.8 || lng > 39.4) {
            status.textContent = 'اختر نقطة داخل نطاق الأردن.';
            return;
        }
        if (points.length >= 80) {
            status.textContent = 'المسار يستوعب ٨٠ نقطة كحد أقصى.';
            return;
        }
        points.push({ lat: Number(lat.toFixed(6)), lng: Number(lng.toFixed(6)) });
        draw();
    }

    map.on('click', ({ latlng }) => { if (editor.open) addPoint(latlng.lat, latlng.lng); });
    document.getElementById('route-add-point').addEventListener('click', () => addPoint(latitude.valueAsNumber, longitude.valueAsNumber));
    document.getElementById('route-undo').addEventListener('click', () => { points.pop(); draw(); });
    document.getElementById('company-route-form').addEventListener('keydown', event => {
        if (event.key === 'Enter' && [latitude, longitude].includes(event.target)) {
            event.preventDefault();
            addPoint(latitude.valueAsNumber, longitude.valueAsNumber);
        }
    });
    draw();
    attachRainfallLayer(map, document.querySelector('[data-rainfall-endpoint]'));
}
