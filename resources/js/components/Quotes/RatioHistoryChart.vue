<script setup lang="ts">
import { CategoryScale, Chart as ChartJS, Legend, LineElement, LinearScale, PointElement, Title, Tooltip } from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';

ChartJS.register(Title, Tooltip, Legend, LineElement, LinearScale, CategoryScale, PointElement);

interface RatioData {
    quote_date: string;
    btc_to_sp500: number;
    ema_90_day: number | null;
}

const props = defineProps({
    data: {
        type: Array as () => RatioData[],
        required: true,
    },
    historicalAverage: {
        type: [Number, null],
        required: false,
        default: null,
    },
    averageLabel: {
        type: String,
        required: false,
        default: 'Historical Average',
    },
});

const parseQuoteDate = (value: string) => {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
};

const formatMonth = (value: string) =>
    parseQuoteDate(value).toLocaleDateString('en-US', {
        month: 'short',
        year: 'numeric',
    });

// Dense views read better as a line; short views keep a dot per month.
const showPoints = computed(() => props.data.length <= 36);

const chartData = computed(() => {
    const pointRadius = showPoints.value ? 3 : 0;

    return {
        labels: props.data.map((item) => formatMonth(item.quote_date)),
        datasets: [
            {
                label: 'BTC:SP500 Ratio',
                backgroundColor: '#f87979',
                borderColor: '#f87979',
                data: props.data.map((item) => item.btc_to_sp500),
                fill: false,
                tension: 0.1,
                pointRadius,
                pointHoverRadius: 4,
            },
            {
                label: '90-Day EMA',
                backgroundColor: '#4CAF50', // Green color for EMA
                borderColor: '#4CAF50',
                data: props.data.map((item) => item.ema_90_day),
                fill: false,
                tension: 0.1,
                borderDash: [5, 5], // Dashed line for EMA
                pointRadius,
                pointHoverRadius: 4,
            },
            ...(props.historicalAverage !== null
                ? [
                      {
                          label: props.averageLabel,
                          backgroundColor: '#FFC107', // Amber color for average
                          borderColor: '#FFC107',
                          data: props.data.map(() => props.historicalAverage),
                          fill: false,
                          tension: 0,
                          pointRadius: 0,
                          borderWidth: 2,
                      },
                  ]
                : []),
        ],
    };
});

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index' as const,
        intersect: false,
    },
    scales: {
        x: {
            title: {
                display: true,
                text: 'Date',
            },
        },
        y: {
            title: {
                display: true,
                text: 'Ratio',
            },
        },
    },
}));
</script>

<template>
    <Line :data="chartData" :options="chartOptions" />
</template>
