import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.Alpine = Alpine;
window.Chart = Chart;
window.L = L;

window.createLokaMarkerIcon = function (variant = 'active') {
    const palette = {
        anomaly: {
            core: '#be123c',
            ring: 'rgba(190, 18, 60, 0.22)',
        },
        completed: {
            core: '#15803d',
            ring: 'rgba(21, 128, 61, 0.20)',
        },
        active: {
            core: '#0f2d52',
            ring: 'rgba(15, 45, 82, 0.20)',
        },
    };

    const style = palette[variant] || palette.active;

    return L.divIcon({
        className: 'loka-div-icon',
        html: `
            <div class="relative flex items-center justify-center w-7 h-7">
                <span class="absolute inset-0 rounded-full" style="background:${style.ring};"></span>
                <span class="relative w-4 h-4 rounded-full border-2 border-white shadow-md" style="background:${style.core};"></span>
            </div>
        `,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
        popupAnchor: [0, -14],
    });
};

Alpine.start();
