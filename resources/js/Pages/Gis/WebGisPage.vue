<script setup>
import { Head } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import Default from '@js/Layouts/Default.vue'
import PageHeader from '@js/Components/Common/PageHeader.vue'
import Modal from '@js/Components/Notifications/Modal.vue'
import FormSelect from '@js/Components/Forms/FormSelect.vue'
import { useLeaflet } from '@js/Composables/useLeaflet'
import { ArrowPathIcon, MapIcon } from '@heroicons/vue/24/outline'

defineOptions({
    layout: Default,
})

const props = defineProps({
    summary: { type: Object, default: () => ({}) },
    kecamatan: { type: Array, default: () => [] },
})

const { loadLeaflet } = useLeaflet()

const mapContainer = ref(null)
const mapReady = ref(false)
const loadingPoints = ref(false)
const mapError = ref('')

const basemap = ref('osm')
const selectedKecamatan = ref('')
const selectedKelurahan = ref('')
const kelurahans = ref([])

const activeLayers = ref({
    rtlh: true,
    realisasi: true,
    kecamatan: false,
    kelurahan: false,
    kumuh: false,
    'kumuh-2022': false,
})

const loadingLayer = ref(null)
const showFeatureModal = ref(false)
const selectedFeatureTitle = ref('')
const selectedFeatureRows = ref([])

let LRef = null
let mapInstance = null
let osmTileLayer = null
let satelliteTileLayer = null
let clusterGroup = null
let rtlhPointLayer = null
let realisasiPointLayer = null
const geojsonLayersCache = {}

const kecamatanColors = {
    'Banjarmasin Barat': '#ffb400',
    'Banjarmasin Selatan': '#70a1d7',
    'Banjarmasin Tengah': '#a1de93',
    'Banjarmasin Timur': '#f47c7c',
    'Banjarmasin Utara': '#f7f48b',
}

const kecamatanOptions = computed(() => [
    { value: '', label: 'Semua Kecamatan' },
    ...props.kecamatan.map(k => ({ value: String(k.id), label: k.name })),
])

const kelurahanOptions = computed(() => [
    { value: '', label: 'Semua Kelurahan' },
    ...kelurahans.value.map(v => ({ value: String(v.id), label: v.name })),
])

const createSvgPinIcon = color => {
    if (!LRef) return undefined
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 34" width="24" height="34"><path d="M12 0C5.373 0 0 5.373 0 12c0 8.5 12 22 12 22s12-13.5 12-22C24 5.373 18.627 0 12 0z" fill="${color}" stroke="#ffffff" stroke-width="2"/><circle cx="12" cy="11.5" r="4.5" fill="#ffffff"/></svg>`
    return LRef.divIcon({
        html: svg,
        className: 'bakawan-map-pin',
        iconSize: [24, 34],
        iconAnchor: [12, 34],
        popupAnchor: [0, -30],
    })
}

const buildSafePopupElement = properties => {
    const wrapper = document.createElement('div')
    wrapper.className = 'min-w-[210px] space-y-1.5 text-xs text-slate-800'

    const title = document.createElement('p')
    title.className = 'font-bold text-slate-900'
    title.textContent = properties.nama_lengkap || '-'
    wrapper.appendChild(title)

    const nik = document.createElement('p')
    nik.className = 'font-mono text-[11px] text-slate-500'
    nik.textContent = `NIK: ${properties.nik || '-'}`
    wrapper.appendChild(nik)

    const address = document.createElement('p')
    address.textContent = `${properties.alamat_lengkap || '-'} (${properties.kelurahan || '-'}, ${properties.kecamatan || '-'})`
    wrapper.appendChild(address)

    const status = document.createElement('p')
    status.className = 'font-medium text-teal-700'
    status.textContent = `Verif: ${properties.status_verif || '-'} · Realisasi: ${properties.status_realisasi || '-'}`
    wrapper.appendChild(status)

    if (properties.detail_url) {
        const link = document.createElement('a')
        link.href = properties.detail_url
        link.target = '_blank'
        link.rel = 'noopener noreferrer'
        link.className = 'mt-1 inline-block font-semibold text-teal-700 underline'
        link.textContent = 'Lihat Detail RTLH →'
        wrapper.appendChild(link)
    }

    return wrapper
}

const loadMarkers = async () => {
    if (!mapInstance || !LRef || !clusterGroup) return
    loadingPoints.value = true

    const params = {
        id_kecamatan: selectedKecamatan.value || undefined,
        id_kelurahan: selectedKelurahan.value || undefined,
    }

    try {
        clusterGroup.clearLayers()

        if (activeLayers.value.rtlh) {
            const res = await axios.get(route('webgis.map.rtlh'), { params })
            if (rtlhPointLayer) clusterGroup.removeLayer(rtlhPointLayer)
            const icon = createSvgPinIcon('#10b981')
            rtlhPointLayer = LRef.geoJSON(res.data?.data || { type: 'FeatureCollection', features: [] }, {
                pointToLayer: (_, latlng) => LRef.marker(latlng, { icon }),
                onEachFeature: (feature, layer) => {
                    layer.bindPopup(buildSafePopupElement(feature.properties || {}))
                },
            })
            clusterGroup.addLayer(rtlhPointLayer)
        }

        if (activeLayers.value.realisasi) {
            const res = await axios.get(route('webgis.map.realisasi'), { params })
            if (realisasiPointLayer) clusterGroup.removeLayer(realisasiPointLayer)
            const icon = createSvgPinIcon('#2563eb')
            realisasiPointLayer = LRef.geoJSON(
                res.data?.data || { type: 'FeatureCollection', features: [] },
                {
                    pointToLayer: (_, latlng) => LRef.marker(latlng, { icon }),
                    onEachFeature: (feature, layer) => {
                        layer.bindPopup(buildSafePopupElement(feature.properties || {}))
                    },
                }
            )
            clusterGroup.addLayer(realisasiPointLayer)
        }
    } finally {
        loadingPoints.value = false
    }
}

const openPolygonModal = (layerKey, properties) => {
    if (layerKey === 'kecamatan') {
        selectedFeatureTitle.value = properties.KECAMATAN || 'Kecamatan'
        selectedFeatureRows.value = [
            ['Kode Kecamatan', properties.KODE_KEC],
            ['Luas (km²)', properties.LUAS],
            ['Jumlah Kelurahan', properties.JUMLAH_KEL],
            ['Jumlah Penduduk', properties.JUMLAH_JIWA],
            ['Kepadatan (jiwa/km²)', properties.KEPADATAN],
        ]
    } else if (layerKey === 'kelurahan') {
        selectedFeatureTitle.value = properties.KELURAHAN || properties.NAMOBJ || 'Kelurahan'
        selectedFeatureRows.value = Object.entries(properties)
            .slice(0, 8)
            .map(([k, v]) => [k, v])
    } else {
        selectedFeatureTitle.value = properties.KATEGORI || 'Deliniasi Kawasan Kumuh'
        selectedFeatureRows.value = [
            ['Kriteria Kumuh', properties.KRITERIA_KUMUH],
            ['Luasan (m²)', properties.LUAS],
            ['Kelurahan', properties.KELURAHAN],
            ['RT', properties.RT],
        ]
    }
    showFeatureModal.value = true
}

const createGeoJsonLayer = (layerKey, data) => {
    if (layerKey === 'kelurahan') {
        return LRef.geoJson(data, {
            style: () => ({
                color: '#38bdf8',
                weight: 1.5,
                fillColor: '#38bdf8',
                fillOpacity: 0.06,
                opacity: 0.7,
            }),
            onEachFeature: (feature, layer) => {
                layer.on('click', () => openPolygonModal(layerKey, feature.properties || {}))
            },
        })
    }

    if (layerKey === 'kecamatan') {
        const layerObj = LRef.geoJson(data, {
            style: feature => ({
                color: '#ffffff',
                weight: 2,
                dashArray: '3',
                fillColor: kecamatanColors[feature.properties?.KECAMATAN] || '#14b8a6',
                fillOpacity: 0.45,
                opacity: 1,
            }),
            onEachFeature: (feature, layer) => {
                layer.on('click', () => openPolygonModal(layerKey, feature.properties || {}))
                layer.on('mouseover', e => {
                    e.target.setStyle({ weight: 3, color: '#0f172a', fillOpacity: 0.25 })
                })
                layer.on('mouseout', e => {
                    layerObj.resetStyle(e.target)
                })
            },
        })
        return layerObj
    }

    const is2022 = layerKey === 'kumuh-2022'
    const kumuhObj = LRef.geoJson(data, {
        style: () => ({
            color: is2022 ? '#ea580c' : '#c026d3',
            weight: 1.5,
            fillColor: is2022 ? '#f97316' : '#d946ef',
            fillOpacity: 0.4,
            opacity: 0.85,
        }),
        onEachFeature: (feature, layer) => {
            layer.on('click', () => openPolygonModal(layerKey, feature.properties || {}))
            layer.on('mouseover', e => {
                e.target.setStyle({ weight: 3, color: '#06b6d4', opacity: 1 })
            })
            layer.on('mouseout', e => {
                kumuhObj.resetStyle(e.target)
            })
        },
    })
    return kumuhObj
}

const toggleOverlayLayer = async layerKey => {
    const nextState = !activeLayers.value[layerKey]
    activeLayers.value[layerKey] = nextState

    if (layerKey === 'rtlh' || layerKey === 'realisasi') {
        await loadMarkers()
        return
    }

    if (!mapInstance || !LRef) return

    if (!nextState) {
        if (geojsonLayersCache[layerKey]) {
            mapInstance.removeLayer(geojsonLayersCache[layerKey])
        }
        return
    }

    if (!geojsonLayersCache[layerKey]) {
        loadingLayer.value = layerKey
        try {
            const res = await axios.get(route('webgis.geojson', layerKey))
            geojsonLayersCache[layerKey] = createGeoJsonLayer(layerKey, res.data)
        } finally {
            loadingLayer.value = null
        }
    }

    geojsonLayersCache[layerKey].addTo(mapInstance)
}

const switchBasemap = next => {
    basemap.value = next
    if (!mapInstance || !osmTileLayer || !satelliteTileLayer) return
    if (next === 'satellite') {
        mapInstance.removeLayer(osmTileLayer)
        satelliteTileLayer.addTo(mapInstance)
    } else {
        mapInstance.removeLayer(satelliteTileLayer)
        osmTileLayer.addTo(mapInstance)
    }
}

watch(selectedKecamatan, async districtId => {
    selectedKelurahan.value = ''
    if (!districtId) {
        kelurahans.value = []
        await loadMarkers()
        return
    }
    try {
        const response = await axios.get(route('wilayah.kelurahan', districtId))
        kelurahans.value = response.data || []
    } catch {
        kelurahans.value = []
    }
    await loadMarkers()
})

watch(selectedKelurahan, async () => {
    await loadMarkers()
})

onMounted(async () => {
    try {
        LRef = await loadLeaflet()
        if (!mapContainer.value) return

        osmTileLayer = LRef.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        })

        satelliteTileLayer = LRef.tileLayer(
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            {
                maxZoom: 19,
                attribution: 'Tiles &copy; Esri',
            }
        )

        clusterGroup = LRef.markerClusterGroup({
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            disableClusteringAtZoom: 17,
        })

        mapInstance = LRef.map(mapContainer.value, {
            center: [-3.3186, 114.5944],
            zoom: 13,
            layers: [osmTileLayer, clusterGroup],
        })

        mapReady.value = true
        await loadMarkers()
    } catch (err) {
        mapError.value = err?.message || 'Gagal menginisialisasi peta WebGIS.'
    }
})

onUnmounted(() => {
    if (mapInstance) {
        mapInstance.remove()
        mapInstance = null
    }
})

const overlayButtons = [
    { key: 'rtlh', label: 'RTLH Terverifikasi', dot: '#10b981' },
    { key: 'realisasi', label: 'Penerima Bantuan', dot: '#2563eb' },
    { key: 'kecamatan', label: 'Batas Kecamatan', dot: '#14b8a6' },
    { key: 'kelurahan', label: 'Batas Kelurahan', dot: '#38bdf8' },
    { key: 'kumuh', label: 'Deliniasi Kumuh', dot: '#d946ef' },
    { key: 'kumuh-2022', label: 'Deliniasi Kumuh 2022', dot: '#f97316' },
]
</script>

<template>
    <Head title="Peta WebGIS RTLH Banjarmasin" />

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <PageHeader
            title="WebGIS Sebaran RTLH Kota Banjarmasin"
            description="Peta interaktif titik RTLH terverifikasi, penerima bantuan, batas administrasi, dan kawasan deliniasi kumuh."
            :breadcrumbs="[
                { label: 'Dashboard', href: route('dashboard') },
                { label: 'WebGIS & Pemukiman' },
                { label: 'Peta WebGIS RTLH' },
            ]" />

        <!-- Ringkasan Peta -->
        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">
                    RTLH Terverifikasi (Menunggu Realisasi)
                </p>
                <p class="mt-1 text-xl font-bold text-emerald-600">{{ summary.rtlh_terverifikasi ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">
                    Penerima Bantuan (Realisasi)
                </p>
                <p class="mt-1 text-xl font-bold text-blue-600">{{ summary.penerima_bantuan ?? 0 }}</p>
            </div>
            <div class="rounded-xl border border-(--card-border) bg-(--color-surface) p-3.5">
                <p class="text-[11px] font-medium text-(--color-text-muted) uppercase">
                    Total Titik Berkoordinat
                </p>
                <p class="mt-1 text-xl font-bold text-(--color-text)">{{ summary.total_berkoordinat ?? 0 }}</p>
            </div>
        </div>

        <!-- Kontrol Filter & Layer -->
        <div class="mb-4 space-y-3 rounded-xl border border-(--card-border) bg-(--color-surface) p-4 shadow-xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <FormSelect
                    v-model="selectedKecamatan"
                    label="Filter Kecamatan"
                    :options="kecamatanOptions" />

                <FormSelect
                    v-model="selectedKelurahan"
                    label="Filter Kelurahan"
                    :disabled="!selectedKecamatan"
                    :options="kelurahanOptions" />

                <div class="flex items-end justify-between gap-2">
                    <div class="flex rounded-lg border border-(--card-border) p-1">
                        <button
                            type="button"
                            class="cursor-pointer rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                basemap === 'osm'
                                    ? 'bg-(--primary-color) text-white'
                                    : 'text-(--color-text-muted) hover:text-(--color-text)'
                            "
                            @click="switchBasemap('osm')">
                            Peta Jalan
                        </button>
                        <button
                            type="button"
                            class="cursor-pointer rounded-md px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                basemap === 'satellite'
                                    ? 'bg-(--primary-color) text-white'
                                    : 'text-(--color-text-muted) hover:text-(--color-text)'
                            "
                            @click="switchBasemap('satellite')">
                            Satelit
                        </button>
                    </div>

                    <button
                        type="button"
                        class="btn-secondary inline-flex items-center gap-1.5 px-3 py-2 text-xs"
                        :disabled="loadingPoints"
                        @click="loadMarkers">
                        <ArrowPathIcon class="h-4 w-4" :class="{ 'animate-spin': loadingPoints }" />
                        Muat Ulang
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-(--card-border) pt-3">
                <span class="mr-1 flex items-center gap-1 text-xs font-semibold text-(--color-text-muted)">
                    <MapIcon class="h-3.5 w-3.5" />
                    Layer:
                </span>
                <button
                    v-for="btn in overlayButtons"
                    :key="btn.key"
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors"
                    :class="
                        activeLayers[btn.key]
                            ? 'border-(--primary-color) bg-(--color-surface-muted) text-(--color-text)'
                            : 'border-(--card-border) text-(--color-text-muted) opacity-70 hover:opacity-100'
                    "
                    @click="toggleOverlayLayer(btn.key)">
                    <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: btn.dot }" />
                    <span>{{ btn.label }}</span>
                    <span v-if="loadingLayer === btn.key" class="text-[10px]">...</span>
                </button>
            </div>
        </div>

        <!-- Kontainer Peta -->
        <div class="relative z-0 overflow-hidden rounded-xl border border-(--card-border) bg-(--color-surface) shadow-xs">
            <div v-if="mapError" class="p-8 text-center text-sm text-red-600">
                {{ mapError }}
            </div>
            <div ref="mapContainer" class="h-[580px] w-full" />
        </div>
    </div>

    <!-- Modal Info Fitur GeoJSON -->
    <Modal :show="showFeatureModal" size="md" @close="showFeatureModal = false">
        <template #title>{{ selectedFeatureTitle }}</template>

        <dl class="space-y-2 text-xs">
            <div
                v-for="[key, val] in selectedFeatureRows"
                :key="key"
                class="flex justify-between gap-4 border-b border-(--card-border) pb-1.5">
                <dt class="font-medium text-(--color-text-muted)">{{ key }}</dt>
                <dd class="text-right font-semibold text-(--color-text)">{{ val ?? '-' }}</dd>
            </div>
        </dl>

        <template #footer>
            <div class="flex justify-end">
                <button type="button" class="btn-secondary px-3.5 py-1.5 text-xs" @click="showFeatureModal = false">
                    Tutup
                </button>
            </div>
        </template>
    </Modal>
</template>
