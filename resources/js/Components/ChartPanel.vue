<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Chart from 'chart.js/auto';
import Card from '@/Components/ui/Card.vue';

const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    type: { type: String, default: 'line' },
    labels: { type: Array, default: () => [] },
    values: { type: Array, default: () => [] },
    label: { type: String, default: 'Jumlah' },
    horizontal: { type: Boolean, default: false },
    tone: { type: String, default: 'brand' },
});

const palette = ['#1d4ed8', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316', '#64748b', '#ec4899'];

const canvas = ref(null);
let chart = null;

function colors() {
    if (props.tone === 'emerald') {
        return '#10b981';
    }

    if (props.tone === 'amber') {
        return '#f59e0b';
    }

    return '#1d4ed8';
}

function config() {
    const doughnut = props.type === 'doughnut';
    const base = colors();

    return {
        type: props.type,
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: props.label,
                    data: props.values,
                    backgroundColor: doughnut ? palette : `${base}cc`,
                    borderColor: doughnut ? '#ffffff' : base,
                    borderWidth: doughnut ? 2 : 2,
                    fill: props.type === 'line',
                    tension: 0.35,
                    pointRadius: 2,
                    pointHoverRadius: 4,
                    borderRadius: props.type === 'bar' ? 6 : 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: props.horizontal ? 'y' : 'x',
            plugins: {
                legend: {
                    display: doughnut,
                    position: 'bottom',
                    labels: { boxWidth: 10, boxHeight: 10, font: { size: 11 } },
                },
                tooltip: { displayColors: ! doughnut },
            },
            scales: doughnut
                ? {}
                : {
                      x: {
                          grid: { display: props.type === 'line', color: '#e2e8f0' },
                          ticks: { font: { size: 10 }, maxRotation: 0, autoSkip: true },
                      },
                      y: {
                          beginAtZero: true,
                          grid: { color: '#e2e8f0' },
                          ticks: { font: { size: 10 }, precision: 0 },
                      },
                  },
        },
    };
}

function render() {
    if (! canvas.value) {
        return;
    }

    chart?.destroy();
    chart = new Chart(canvas.value, config());
}

onMounted(render);

watch(() => [props.type, props.labels, props.values, props.horizontal], render, { deep: true });

onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <Card :title="title" :description="description">
        <div class="h-64">
            <canvas ref="canvas" :aria-label="title" role="img"></canvas>
        </div>
    </Card>
</template>
