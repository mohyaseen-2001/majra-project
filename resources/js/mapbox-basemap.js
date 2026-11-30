import L from 'leaflet';
import 'mapbox-gl-leaflet';
import 'mapbox-gl/dist/mapbox-gl.css';

export function addMapboxBasemap(map, accessToken, style) {
    return L.mapboxGL({
        accessToken,
        style,
        attribution: '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);
}
