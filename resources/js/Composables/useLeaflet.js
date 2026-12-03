let loadPromise = null

const ensureStylesheet = (id, href) => {
    if (document.getElementById(id)) return
    const link = document.createElement('link')
    link.id = id
    link.rel = 'stylesheet'
    link.href = href
    document.head.appendChild(link)
}

const loadScript = (id, src) =>
    new Promise((resolve, reject) => {
        const existing = document.getElementById(id)
        if (existing) {
            if (existing.dataset.loaded === '1') {
                resolve()
                return
            }
            existing.addEventListener('load', () => resolve(), { once: true })
            existing.addEventListener('error', () => reject(new Error(`Gagal memuat ${src}`)), {
                once: true,
            })
            return
        }

        const script = document.createElement('script')
        script.id = id
        script.src = src
        script.async = false
        script.addEventListener(
            'load',
            () => {
                script.dataset.loaded = '1'
                resolve()
            },
            { once: true }
        )
        script.addEventListener('error', () => reject(new Error(`Gagal memuat ${src}`)), {
            once: true,
        })
        document.body.appendChild(script)
    })

export function useLeaflet() {
    const loadLeaflet = async () => {
        if (typeof window === 'undefined') {
            throw new Error('Leaflet hanya dapat dijalankan di browser.')
        }

        if (window.L && typeof window.L.markerClusterGroup === 'function') {
            return window.L
        }

        if (!loadPromise) {
            loadPromise = (async () => {
                ensureStylesheet('bakawan-leaflet-css', '/vendor/leaflet/leaflet.css')
                ensureStylesheet('bakawan-markercluster-css', '/vendor/leaflet/MarkerCluster.css')
                ensureStylesheet(
                    'bakawan-markercluster-default-css',
                    '/vendor/leaflet/MarkerCluster.Default.css'
                )

                await loadScript('bakawan-leaflet-js', '/vendor/leaflet/leaflet.js')
                await loadScript('bakawan-markercluster-js', '/vendor/leaflet/leaflet.markercluster.js')

                if (!window.L) {
                    throw new Error('Objek window.L tidak tersedia setelah pemuatan Leaflet.')
                }

                return window.L
            })()
        }

        return loadPromise
    }

    return { loadLeaflet }
}
