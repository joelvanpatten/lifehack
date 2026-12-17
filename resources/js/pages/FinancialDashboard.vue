<script setup lang="ts">
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Leaf } from 'lucide-vue-next';
import { computed } from 'vue';

type QuotePoint = {
    quote_date: string;
    as_of_date: string | null;
    close: number;
};

type RatioPoint = {
    quote_date: string;
    btc_to_sp500: number;
};

const props = defineProps<{
    btcSeries: QuotePoint[];
    vooSeries: QuotePoint[];
    ratios: RatioPoint[];
    lastSyncedAt: {
        btc: string | null;
        voo: string | null;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const latestBtc = computed(() => props.btcSeries[props.btcSeries.length - 1] ?? null);
const latestVoo = computed(() => props.vooSeries[props.vooSeries.length - 1] ?? null);
const latestRatio = computed(() => props.ratios[props.ratios.length - 1] ?? null);
const recentRatios = computed(() => props.ratios.slice(-12).reverse());

const formatMoney = (value: number | undefined) =>
    value === undefined
        ? '-'
        : new Intl.NumberFormat('en-US', {
              style: 'currency',
              currency: 'USD',
              maximumFractionDigits: 2,
          }).format(value);

const formatNumber = (value: number | undefined) =>
    value === undefined ? '-' : new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(value);

const formatMonth = (value: string) => {
    const [year, month] = value.split('-');

    return new Date(Number(year), Number(month) - 1, 1).toLocaleDateString('en-US', {
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="BTC:VOO Monthly Ratio" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
            <div>
                <h2 class="text-2xl font-semibold">BTC to VOO Monthly Ratio</h2>
                <p class="text-sm text-muted-foreground">
                    Read from stored monthly closes. Bitcoin last synced
                    {{ props.lastSyncedAt.btc ?? 'never' }}, VOO last synced {{ props.lastSyncedAt.voo ?? 'never' }}.
                </p>
            </div>

            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Bitcoin Close</CardTitle>
                        <Leaf class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ formatMoney(latestBtc?.close) }}</div>
                        <p class="text-xs text-muted-foreground">
                            <template v-if="latestBtc"> {{ formatMonth(latestBtc.quote_date) }} · observed {{ latestBtc.as_of_date }} </template>
                            <template v-else>No monthly data stored</template>
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">VOO Close</CardTitle>
                        <Leaf class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ formatMoney(latestVoo?.close) }}</div>
                        <p class="text-xs text-muted-foreground">
                            <template v-if="latestVoo"> {{ formatMonth(latestVoo.quote_date) }} · observed {{ latestVoo.as_of_date }} </template>
                            <template v-else>No monthly data stored</template>
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">BTC / VOO</CardTitle>
                        <Leaf class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ formatNumber(latestRatio?.btc_to_sp500) }}</div>
                        <p class="text-xs text-muted-foreground">
                            <template v-if="latestRatio">
                                {{ formatMonth(latestRatio.quote_date) }}
                            </template>
                            <template v-else>No ratios stored</template>
                        </p>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Recent Months</CardTitle>
                    <CardDescription>The twelve most recent stored ratios.</CardDescription>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-muted-foreground">
                                <th class="py-2 font-medium">Month</th>
                                <th class="py-2 text-right font-medium">BTC / VOO</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="ratio in recentRatios" :key="ratio.quote_date" class="border-b last:border-0">
                                <td class="py-2">{{ formatMonth(ratio.quote_date) }}</td>
                                <td class="py-2 text-right">{{ formatNumber(ratio.btc_to_sp500) }}</td>
                            </tr>
                            <tr v-if="recentRatios.length === 0">
                                <td class="py-2 text-muted-foreground" colspan="2">No ratios stored yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
