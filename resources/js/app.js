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
            core: '#f43f5e',
            ring: 'rgba(244, 63, 94, 0.35)',
            pulse: 'loka-marker-pulse',
        },
        completed: {
            core: '#10b981',
            ring: 'rgba(16, 185, 129, 0.3)',
            pulse: '',
        },
        active: {
            core: '#06b6d4',
            ring: 'rgba(6, 182, 212, 0.32)',
            pulse: '',
        },
    };

    const style = palette[variant] || palette.active;

    return L.divIcon({
        className: 'loka-div-icon',
        html: `
            <div class="relative flex items-center justify-center w-7 h-7">
                <span class="absolute inset-0 rounded-full ${style.pulse}" style="background:${style.ring};"></span>
                <span class="relative w-3.5 h-3.5 rounded-full border-2 border-slate-950 shadow-lg" style="background:${style.core};"></span>
            </div>
        `,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
        popupAnchor: [0, -14],
    });
};

Alpine.start();
