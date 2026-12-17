<script setup lang="ts">
import RatioHistoryChart from '@/components/Quotes/RatioHistoryChart.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

interface RatioData {
    quote_date: string;
    btc_to_sp500: number;
    ema_90_day: number | null;
}

type RangeKey = '1y' | '3y' | '5y' | '10y' | 'all';

const ranges: { key: RangeKey; label: string; years: number | null }[] = [
    { key: '1y', label: '1Y', years: 1 },
    { key: '3y', label: '3Y', years: 3 },
    { key: '5y', label: '5Y', years: 5 },
    { key: '10y', label: '10Y', years: 10 },
    { key: 'all', label: 'All', years: null },
];

const selectedRange = ref<RangeKey>('5y');

const ratioHistory = ref<RatioData[]>([]);
const isLoading = ref(true);
const error = ref<string | null>(null);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Ratio Graph',
        href: '/ratio-graph',
    },
];

const parseQuoteDate = (value: string) => {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
};

const formatMonth = (value: string) =>
    parseQuoteDate(value).toLocaleDateString('en-US', {
        month: 'short',
        year: 'numeric',
    });

const activeRange = computed(() => ranges.find((range) => range.key === selectedRange.value) ?? ranges[2]);

/**
 * The window is anchored to the newest stored quote rather than today, so a
 * temporarily stale series still shows a complete 1/3/5/10 year window.
 */
const visibleRatios = computed<RatioData[]>(() => {
    const all = ratioHistory.value;

    if (all.length === 0 || activeRange.value.years === null) {
        return all;
    }

    const latest = parseQuoteDate(all[all.length - 1].quote_date);
    const cutoff = new Date(latest);
    cutoff.setFullYear(cutoff.getFullYear() - activeRange.value.years);

    return all.filter((item) => parseQuoteDate(item.quote_date) >= cutoff);
});

/**
 * The 90-day EMA comes from the server and stays continuous across the whole
 * series; only the reference average follows the selected window.
 */
const windowAverage = computed<number | null>(() => {
    if (visibleRatios.value.length === 0) {
        return null;
    }

    const total = visibleRatios.value.reduce((sum, item) => sum + Number(item.btc_to_sp500), 0);

    return total / visibleRatios.value.length;
});

const averageLabel = computed(() => (selectedRange.value === 'all' ? 'All-time average' : `${activeRange.value.label} average`));

const rangeSummary = computed(() => {
    const points = visibleRatios.value;

    if (points.length === 0) {
        return '';
    }

    const months = points.length === 1 ? '1 month' : `${points.length} months`;
    const first = formatMonth(points[0].quote_date);
    const last = formatMonth(points[points.length - 1].quote_date);

    return `${months} · ${first} – ${last}`;
});

const fetchRatioHistory = async () => {
    try {
        const response = await axios.get(route('api.ratio.history'));
        ratioHistory.value = response.data.ratios;
    } catch (e: any) {
        error.value = e.message || 'Failed to fetch ratio history';
        console.error('Error fetching ratio history:', e);
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchRatioHistory();
});
</script>

<template>
    <Head title="BTC:SP500 Ratio Graph" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-2xl font-semibold">BTC:SP500 Ratio Over Time</h2>

                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Chart timescale">
                                <Button
                                    v-for="range in ranges"
                                    :key="range.key"
                                    size="sm"
                                    :variant="selectedRange === range.key ? 'default' : 'outline'"
                                    :aria-pressed="selectedRange === range.key"
                                    @click="selectedRange = range.key"
                                >
                                    {{ range.label }}
                                </Button>
                            </div>
                        </div>

                        <div v-if="isLoading" class="py-8 text-center">Loading graph data...</div>
                        <div v-else-if="error" class="py-8 text-center text-red-500">Error: {{ error }}</div>
                        <template v-else-if="ratioHistory.length > 0">
                            <p class="mb-3 text-sm text-muted-foreground">{{ rangeSummary }}</p>
                            <div class="h-96">
                                <RatioHistoryChart :data="visibleRatios" :historicalAverage="windowAverage" :averageLabel="averageLabel" />
                            </div>
                        </template>
                        <div v-else class="py-8 text-center">No ratio data available.</div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
