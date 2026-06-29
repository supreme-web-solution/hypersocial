import { computed, onMounted, onUnmounted, ref } from 'vue';

function readCssVar(name: string): string {
    if (typeof window === 'undefined') {
        return '';
    }

    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

export function useChartTheme() {
    const tick = ref(0);

    let observer: MutationObserver | undefined;

    onMounted(() => {
        observer = new MutationObserver(() => {
            tick.value += 1;
        });
        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
    });

    onUnmounted(() => {
        observer?.disconnect();
    });

    const colors = computed(() => {
        void tick.value;

        return {
            chart1: readCssVar('--chart-1'),
            chart2: readCssVar('--chart-2'),
            chart3: readCssVar('--chart-3'),
            chart4: readCssVar('--chart-4'),
            chart5: readCssVar('--chart-5'),
            foreground: readCssVar('--foreground'),
            mutedForeground: readCssVar('--muted-foreground'),
            border: readCssVar('--border'),
        };
    });

    return { colors };
}
