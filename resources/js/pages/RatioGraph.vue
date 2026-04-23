<script setup lang="ts">
import AppLayout from "@/layouts/AppLayout.vue";
import { type BreadcrumbItem } from "@/types";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted } from "vue";
import axios from "axios";
import RatioHistoryChart from "@/components/Quotes/RatioHistoryChart.vue";

interface RatioData {
    quote_date: string;
    btc_to_sp500: number;
    ema_90_day: number | null;
}

const ratioHistory = ref<RatioData[]>([]);
const historicalAverage = ref<number | null>(null);
const isLoading = ref(true);
const error = ref<string | null>(null);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Dashboard",
        href: "/dashboard",
    },
    {
        title: "Ratio Graph",
        href: "/ratio-graph",
    },
];

const fetchRatioHistory = async () => {
    try {
        const response = await axios.get(route("api.ratio.history"));
        ratioHistory.value = response.data.ratios;
        historicalAverage.value = response.data.historicalAverage;
    } catch (e: any) {
        error.value = e.message || "Failed to fetch ratio history";
        console.error("Error fetching ratio history:", e);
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
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h2 class="text-2xl font-semibold mb-4">BTC:SP500 Ratio Over Time</h2>
                        <div v-if="isLoading" class="text-center py-8">Loading graph data...</div>
                        <div v-else-if="error" class="text-center py-8 text-red-500">Error: {{ error }}</div>
                        <div v-else-if="ratioHistory.length > 0" class="h-96">
                            <RatioHistoryChart :data="ratioHistory" :historicalAverage="historicalAverage" />
                        </div>
                        <div v-else class="text-center py-8">No ratio data available.</div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
