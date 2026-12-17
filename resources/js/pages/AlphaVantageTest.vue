<script setup lang="ts">
import AppLayout from "@/layouts/AppLayout.vue";
import { type BreadcrumbItem } from "@/types";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted } from "vue";
import axios from "axios";
import AlphaVantageQuote from "@/components/Quotes/AlphaVantageQuote.vue";


const isLoading = ref(true);
const error = ref<string | null>(null);
const btcMonthlyPrice = ref(null);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: "Dashboard",
        href: "/dashboard",
    }
];

const initializeComponent = async () => {
}

const getBtcMonthly = async () => {
    try {
        // const response = await fetch(route('alpha.test', { symbol: "BTC" }));
        // const response = await fetch(route('alpha.test', { symbol: "IBM" }));
        const response = await fetch(route('alpha.test', {}));
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();
        if (data.error) {
            throw new Error(data.error);
        }
        btcMonthlyPrice.value = data.price;
    } catch (e) {
        error.value = e.message;
        console.error(`Failed to fetch stock price for BTC Monthly Close from AlphaVantage:`, e);
    }
}

onMounted(() => {
    initializeComponent();
});

</script>

<template>
    <Head title="BTC:SP500 Ratio Graph" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h2 class="text-2xl font-semibold mb-4">Testy Test Test</h2>
                        <div v-if="isLoading" class="text-center py-8">Loading data...</div>
                        <div v-else-if="error" class="text-center py-8 text-red-500">Error: {{ error }}</div>
                        <div>
                            <AlphaVantageQuote />
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h2 class="text-2xl font-semibold mb-4">Monthly Test</h2>
                        <div v-if="isLoading" class="text-center py-8">Loading data...</div>
                        <div v-else-if="error" class="text-center py-8 text-red-500">Error: {{ error }}</div>
                        <div class="h-96">
                            <p>Test</p>
                            <button @click="getBtcMonthly" class="px-4 py-2 bg-blue-500 text-white rounded-md text-sm">
                                Fetch
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
