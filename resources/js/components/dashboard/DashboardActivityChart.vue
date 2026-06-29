<script setup lang="ts">
import {
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';
import { useChartTheme } from '@/composables/useChartTheme';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Filler, Tooltip, Legend);

type ActivityPoint = {
    label: string;
    date: string;
    created: number;
    published: number;
};

const props = defineProps<{
    data: ActivityPoint[];
}>();

const { colors } = useChartTheme();

const chartData = computed(() => ({
    labels: props.data.map((d) => d.label),
    datasets: [
        {
            label: 'Created',
            data: props.data.map((d) => d.created),
            borderColor: colors.value.chart1,
            backgroundColor: `${colors.value.chart1}33`,
            fill: true,
            tension: 0.35,
            pointRadius: 3,
            pointHoverRadius: 5,
        },
        {
            label: 'Published',
            data: props.data.map((d) => d.published),
            borderColor: colors.value.chart2,
            backgroundColor: `${colors.value.chart2}22`,
            fill: true,
            tension: 0.35,
            pointRadius: 3,
            pointHoverRadius: 5,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index' as const, intersect: false },
    plugins: {
        legend: {
            position: 'bottom' as const,
            labels: {
                color: colors.value.mutedForeground,
                boxWidth: 10,
                boxHeight: 10,
                usePointStyle: true,
                padding: 16,
            },
        },
        tooltip: {
            backgroundColor: colors.value.foreground,
            titleColor: colors.value.border,
            bodyColor: colors.value.border,
            padding: 10,
            cornerRadius: 8,
        },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: { color: colors.value.mutedForeground },
            border: { display: false },
        },
        y: {
            beginAtZero: true,
            ticks: {
                color: colors.value.mutedForeground,
                stepSize: 1,
                precision: 0,
            },
            grid: { color: `${colors.value.border}80` },
            border: { display: false },
        },
    },
}));
</script>

<template>
    <div class="h-[220px]">
        <Line :data="chartData" :options="chartOptions" />
    </div>
</template>
