import axios from 'axios';
import L from 'leaflet';

function rainfallDetails(rain, forecast, stale) {
    const english = document.documentElement.lang === 'en';
    const locale = english ? 'en-GB' : 'ar-JO';
    const formatTime = new Intl.DateTimeFormat(locale, {
        dateStyle: 'short', timeStyle: 'short', timeZone: 'Asia/Amman',
    });
    const formatNumber = new Intl.NumberFormat(locale, { maximumFractionDigits: 1 });
    const unavailable = english ? 'Unavailable' : 'غير متاح';
    const amount = value => value == null ? unavailable : formatNumber.format(value) + (english ? ' mm' : ' ملم');
    const period = data => data?.period_starts_at && data.period_ends_at
        ? ' (' + formatTime.format(new Date(data.period_starts_at)) + ' – ' + formatTime.format(new Date(data.period_ends_at)) + ')'
        : '';

    return [
        (english ? 'Last complete hour: ' : 'آخر ساعة مكتملة: ') + amount(rain?.hour_1_mm),
        (english ? 'Estimated for the last 3 hours: ' : 'الهطول المقدّر لآخر ٣ ساعات: ') + amount(rain?.hours_3_mm) + period(rain),
        (english ? 'Forecast for the next 3 full hours: ' : 'الهطول المتوقّع للـ٣ ساعات الكاملة القادمة: ') + amount(forecast?.hours_3_mm) + period(forecast),
        'Open-Meteo' + (stale ? (english ? ' · Last saved data' : ' · آخر بيانات محفوظة') : ''),
    ];
}

function showDetails(target, lines) {
    target.replaceChildren();
    for (const [index, line] of lines.entries()) {
        if (index) target.append(document.createElement('br'));
        target.append(document.createTextNode(line));
    }
}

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
            const forecast = data.upcoming_precipitation;
            if (rain?.hour_1_mm == null && rain?.hours_3_mm == null && forecast?.hours_3_mm == null) {
                rainStatus.textContent = 'تقدير الهطول غير متاح لهذه النقطة.';
                return;
            }
            const latitude = rain?.grid_latitude ?? lat;
            const longitude = rain?.grid_longitude ?? lng;
            const key = latitude.toFixed(3) + ',' + longitude.toFixed(3);
            if (rainPoints.has(key)) rainLayer.removeLayer(rainPoints.get(key));
            if (!rainPoints.has(key) && rainPoints.size >= 8) {
                const first = rainPoints.keys().next().value;
                rainLayer.removeLayer(rainPoints.get(first));
                rainPoints.delete(first);
            }
            const block = document.createElement('div');
            const lines = rainfallDetails(rain, forecast, data.stale);
            showDetails(block, lines);
            const point = L.circleMarker([latitude, longitude], { radius: 11, color: '#075985', fillColor: '#38bdf8', fillOpacity: .85, weight: 3 })
                .addTo(rainLayer).bindPopup(block).openPopup();
            rainPoints.set(key, point);
            showDetails(rainStatus, lines);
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
