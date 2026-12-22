<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Chart from 'chart.js/auto';
import { router } from '@inertiajs/vue3';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import Card from '@/Components/ui/Card.vue';

const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    type: { type: String, default: 'line' },
    labels: { type: Array, default: () => [] },
    values: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
    label: { type: String, default: 'Jumlah' },
    horizontal: { type: Boolean, default: false },
    tone: { type: String, default: 'brand' },
});

const palette = ['#223f37', '#457a68', '#c1842a', '#8fb7a5', '#a5691f', '#5c5446', '#d49a35', '#639582', '#d3cab8', '#1a322c'];

const canvas = ref(null);
let chart = null;

function colors() {
    if (props.tone === 'emerald') {
        return '#457a68';
    }

    if (props.tone === 'amber') {
        return '#c1842a';
    }

    return '#2a4f43';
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
            onClick: (_event, elements) => {
                const href = props.links[elements[0]?.index];
                if (href) router.get(href);
            },
            onHover: (_event, elements, instance) => {
                instance.canvas.style.cursor = props.links[elements[0]?.index] ? 'pointer' : 'default';
            },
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
        <div v-if="links.length" class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs">
            <ResourceLink v-for="(href, index) in links" :key="index" :href="href" :label="labels[index]" />
        </div>
    </Card>
</template>
