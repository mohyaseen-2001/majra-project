import axios from 'axios';
import L from 'leaflet';

export function attachRainfallLayer(map, controls) {
    const rainLayer = L.layerGroup().addTo(map);
    const rainPoints = new Map();
    const rainButton = controls.querySelector('[data-rain-add]');
    const rainStatus = controls.querySelector('[data-rain-status]');
    const clearButton = controls.querySelector('[data-rain-clear]');
    clearButton.addEventListener('click', () => {
        rainLayer.clearLayers();
        rainPoints.clear();
        rainStatus.textContent = '';
    });
    rainButton.addEventListener('click', async () => {
        const { lat, lng } = map.getCenter();
        rainButton.disabled = true;
        clearButton.disabled = true;
        rainStatus.textContent = 'جاري جلب تقدير الهطول…';
        try {
            const { data } = await axios.get(controls.dataset.rainfallEndpoint, { params: { latitude: lat, longitude: lng } });
            const rain = data.recent_precipitation;
            if (!rain || rain.hour_1_mm === null) {
                rainStatus.textContent = 'تقدير الهطول غير متاح لهذه النقطة.';
                return;
            }
            const latitude = rain.grid_latitude ?? lat;
            const longitude = rain.grid_longitude ?? lng;
            const key = latitude.toFixed(3) + ',' + longitude.toFixed(3);
            if (rainPoints.has(key)) rainLayer.removeLayer(rainPoints.get(key));
            if (!rainPoints.has(key) && rainPoints.size >= 8) {
                const first = rainPoints.keys().next().value;
                rainLayer.removeLayer(rainPoints.get(first));
                rainPoints.delete(first);
            }
            const block = document.createElement('div');
            const label = 'آخر ساعة مكتملة: ' + rain.hour_1_mm + ' ملم · آخر ٣ ساعات: ' + (rain.hours_3_mm === null ? 'غير متاح' : rain.hours_3_mm + ' ملم');
            block.textContent = label + ' · نهاية الفترة: ' + new Intl.DateTimeFormat('ar-JO', {
                dateStyle: 'short', timeStyle: 'short', timeZone: 'Asia/Amman',
            }).format(new Date(rain.period_ends_at)) + ' · Open-Meteo' + (data.stale ? ' · آخر بيانات محفوظة' : '');
            const point = L.circleMarker([latitude, longitude], { radius: 11, color: '#075985', fillColor: '#38bdf8', fillOpacity: .85, weight: 3 })
                .addTo(rainLayer).bindPopup(block).openPopup();
            rainPoints.set(key, point);
            rainStatus.textContent = label + (data.stale ? ' · آخر بيانات محفوظة' : '');
        } catch (error) {
            rainStatus.textContent = error.response?.status === 422
                ? 'حرّك مركز الخريطة إلى نطاق الأردن.'
                : 'تعذّر جلب تقدير الهطول.';
        } finally {
            rainButton.disabled = false;
            clearButton.disabled = false;
        }
    });
}
