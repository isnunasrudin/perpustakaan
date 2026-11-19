import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import circulationLookup from './circulation';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('circulationLookup', circulationLookup);

Alpine.start();
