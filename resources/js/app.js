import Chart from 'chart.js/auto';
import { initCirculation } from './vue/circulation';
import { initWidgets } from './vue/widgets';

window.Chart = Chart;

function boot() {
    initWidgets();
    initCirculation();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
