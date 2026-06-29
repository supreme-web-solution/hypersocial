<script setup lang="ts">
import { ArcElement, Chart as ChartJS, Legend, Tooltip } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { useChartTheme } from '@/composables/useChartTheme';

ChartJS.register(ArcElement, Tooltip, Legend);

type StatusSlice = {
    key: string;
    label: string;
    count: number;
};

const props = defineProps<{
    data: StatusSlice[];
}>();

const { colors } = useChartTheme();

const palette = computed(() => [
    colors.value.chart2,
    colors.value.chart1,
    colors.value.chart4,
    colors.value.chart3,
    colors.value.chart5,
]);

const chartData = computed(() => ({
    labels: props.data.map((d) => d.label),
    datasets: [
        {
            data: props.data.map((d) => d.count),
            backgroundColor: props.data.map((_, i) => palette.value[i % palette.value.length]),
            borderWidth: 0,
            hoverOffset: 6,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    cutout: '68%',
    plugins: {
        legend: {
            position: 'bottom' as const,
            labels: {
                color: colors.value.mutedForeground,
                boxWidth: 10,
                boxHeight: 10,
                usePointStyle: true,
                padding: 14,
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
}));

const total = computed(() => props.data.reduce((sum, item) => sum + item.count, 0));
</script>

<template>
    <div class="relative h-[260px]">
        <Doughnut :data="chartData" :options="chartOptions" />
        <div
            v-if="total > 0"
            class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center pb-10"
        >
            <span class="text-3xl font-bold tabular-nums">{{ total }}</span>
            <span class="text-muted-foreground text-xs">total posts</span>
        </div>
        <div
            v-else
            class="pointer-events-none absolute inset-0 flex items-center justify-center pb-10"
        >
            <span class="text-muted-foreground text-sm">No posts yet</span>
        </div>
    </div>
</template>
