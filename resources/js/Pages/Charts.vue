<script setup>
import { Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import Default from '@js/Layouts/Default.vue'
import ApexLineChart from '@js/Components/Charts/ApexLineChart.vue'
import ApexDonutChart from '@js/Components/Charts/ApexDonutChart.vue'
import ApexBarChart from '@js/Components/Charts/ApexBarChart.vue'
import ApexAreaChart from '@js/Components/Charts/ApexAreaChart.vue'

defineOptions({
    layout: Default,
})

const props = defineProps({
    rtlhMetrics: {
        type: Object,
        required: true,
        default: () => ({
            months: [],
            usulan: {},
            realisasi: {},
        }),
    },
})

const months = computed(() => props.rtlhMetrics?.months || [])
const usulanByMonth = month => Number(props.rtlhMetrics?.usulan?.[month] || 0)
const realisasiByMonth = month => Number(props.rtlhMetrics?.realisasi?.[month] || 0)

const lineChartData = computed(() => ({
    labels: months.value,
    datasets: [
        {
            label: 'Usulan RTLH',
            data: months.value.map(usulanByMonth),
            borderColor: '#0d9488',
            backgroundColor: 'rgba(13, 148, 136, 0.1)',
            borderWidth: 1,
            tension: 0.4,
            fill: true,
        },
        {
            label: 'Realisasi Bantuan',
            data: months.value.map(realisasiByMonth),
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            borderWidth: 1,
            tension: 0.4,
            fill: true,
        },
    ],
}))

const doughnutData = computed(() => ({
    labels: ['Total Usulan', 'Total Realisasi'],
    datasets: [
        {
            label: 'Distribusi RTLH',
            data: [
                months.value.reduce((sum, m) => sum + usulanByMonth(m), 0),
                months.value.reduce((sum, m) => sum + realisasiByMonth(m), 0),
            ],
            backgroundColor: ['#0d9488', '#10b981'],
            borderWidth: 1,
        },
    ],
}))

const barChartData = computed(() => ({
    labels: months.value,
    datasets: [
        {
            label: 'Usulan RTLH',
            data: months.value.map(usulanByMonth),
            backgroundColor: '#0d9488',
            borderColor: '#0d9488',
            borderWidth: 1,
        },
        {
            label: 'Realisasi Bantuan',
            data: months.value.map(realisasiByMonth),
            backgroundColor: '#10b981',
            borderColor: '#10b981',
            borderWidth: 1,
        },
    ],
}))

const areaChartData = computed(() => ({
    labels: months.value,
    datasets: [
        {
            label: 'Usulan RTLH',
            data: months.value.map(usulanByMonth),
            borderColor: '#0d9488',
            backgroundColor: 'rgba(13, 148, 136, 0.1)',
            borderWidth: 1,
            tension: 0.4,
            fill: true,
        },
        {
            label: 'Realisasi Bantuan',
            data: months.value.map(realisasiByMonth),
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            borderWidth: 1,
            tension: 0.4,
            fill: true,
        },
    ],
}))
</script>

<template>
    <Head title="Statistik RTLH" />

    <div class="mx-auto max-w-7xl">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-(--color-text)">Statistik RTLH</h1>
            <p class="mt-1 text-sm text-(--color-text-muted)">
                Ringkasan tren usulan dan realisasi bantuan RTLH tahun berjalan
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="card p-5">
                <ApexLineChart
                    :chart-data="lineChartData"
                    title="Usulan vs Realisasi"
                    height="320px" />
            </div>
            <div class="card p-5">
                <ApexDonutChart
                    :chart-data="doughnutData"
                    title="Proporsi Usulan & Realisasi"
                    height="320px" />
            </div>
            <div class="card p-5">
                <ApexBarChart
                    :chart-data="barChartData"
                    title="Perbandingan Bulanan"
                    height="320px" />
            </div>
            <div class="card p-5">
                <ApexAreaChart
                    :chart-data="areaChartData"
                    title="Tren Pendataan RTLH"
                    height="320px" />
            </div>
        </div>
    </div>
</template>
