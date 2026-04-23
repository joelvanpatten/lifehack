<script setup lang="ts">
import { Line } from "vue-chartjs";
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    LineElement,
    LinearScale,
    CategoryScale,
    PointElement,
} from "chart.js";

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    LineElement,
    LinearScale,
    CategoryScale,
    PointElement
);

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
});

const chartData = {
    labels: props.data.map((item) => item.quote_date),
    datasets: [
        {
            label: "BTC:SP500 Ratio",
            backgroundColor: "#f87979",
            borderColor: "#f87979",
            data: props.data.map((item) => item.btc_to_sp500),
            fill: false,
            tension: 0.1,
        },
        {
            label: "90-Day EMA",
            backgroundColor: "#4CAF50", // Green color for EMA
            borderColor: "#4CAF50",
            data: props.data.map((item) => item.ema_90_day),
            fill: false,
            tension: 0.1,
            borderDash: [5, 5], // Dashed line for EMA
        },
        ...(props.historicalAverage !== null
            ? [
                  {
                      label: "Historical Average",
                      backgroundColor: "#FFC107", // Amber color for average
                      borderColor: "#FFC107",
                      data: props.data.map(() => props.historicalAverage),
                      fill: false,
                      tension: 0,
                      pointRadius: 0,
                      borderWidth: 2,
                  },
              ]
            : []
        ),
    ],
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
        x: {
            title: {
                display: true,
                text: "Date",
            },
        },
        y: {
            title: {
                display: true,
                text: "Ratio",
            },
        },
    },
};
</script>

<template>
    <Line :data="chartData" :options="chartOptions" />
</template>
