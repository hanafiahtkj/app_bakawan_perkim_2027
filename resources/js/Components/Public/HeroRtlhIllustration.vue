<template>
    <svg
        viewBox="0 0 460 270"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        role="img"
        aria-label="Ilustrasi BAKAWAN RTLH - Banjarmasin Aplikasi Wadah Pendataan Rumah Tidak Layak Huni"
        class="mx-auto h-auto max-h-56 w-full select-none">
        <defs>
            <linearGradient id="heroCardSky" x1="230" y1="12" x2="230" y2="258" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38BDF8" stop-opacity="0.22" />
                <stop offset="100%" stop-color="#1E3A8A" stop-opacity="0.06" />
            </linearGradient>
            <linearGradient id="heroRoofGrad" x1="230" y1="62" x2="230" y2="128" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38BDF8" />
                <stop offset="100%" stop-color="#2563EB" />
            </linearGradient>
            <linearGradient id="heroWallGrad" x1="230" y1="122" x2="230" y2="210" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF" />
                <stop offset="100%" stop-color="#E0F2FE" />
            </linearGradient>
            <linearGradient id="heroRiverGrad" x1="40" y1="226" x2="420" y2="252" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38BDF8" stop-opacity="0.45" />
                <stop offset="50%" stop-color="#60A5FA" stop-opacity="0.7" />
                <stop offset="100%" stop-color="#38BDF8" stop-opacity="0.45" />
            </linearGradient>
            <pattern id="heroGrid" width="24" height="24" patternUnits="userSpaceOnUse">
                <path d="M 24 0 L 0 0 0 24" stroke="#93C5FD" stroke-opacity="0.12" stroke-width="1" />
            </pattern>
        </defs>

        <!-- Latar Peta Grid Halus -->
        <rect x="16" y="14" width="428" height="242" rx="20" fill="url(#heroCardSky)" />
        <rect x="16" y="14" width="428" height="242" rx="20" fill="url(#heroGrid)" />

        <!-- Lingkaran Radar / Pemetaan Wilayah -->
        <circle cx="230" cy="146" r="88" stroke="#93C5FD" stroke-opacity="0.2" stroke-dasharray="5 5" stroke-width="1.25" />
        <circle cx="230" cy="146" r="62" stroke="#BAE6FD" stroke-opacity="0.22" stroke-width="1" />

        <!-- Aksen Matahari / Cahaya Cerah -->
        <circle cx="352" cy="64" r="22" fill="#FBBF24" fill-opacity="0.22" />
        <circle cx="352" cy="64" r="13" fill="#FCD34D" fill-opacity="0.88" />

        <!-- Garis Sungai Kota Seribu Sungai -->
        <path
            d="M36 226C78 214 114 236 156 226C198 216 238 236 280 226C322 216 364 236 424 224"
            stroke="url(#heroRiverGrad)"
            stroke-width="3.5"
            stroke-linecap="round" />
        <path
            d="M66 240C106 232 142 248 184 240C226 232 266 248 310 240C346 233 376 244 402 238"
            stroke="#BAE6FD"
            stroke-opacity="0.35"
            stroke-width="2"
            stroke-linecap="round" />

        <!-- Rumah Layak Huni Utama -->
        <g>
            <!-- Bayangan Fondasi -->
            <ellipse cx="230" cy="212" rx="92" ry="9" fill="#0F172A" fill-opacity="0.28" />

            <!-- Dinding Utama -->
            <rect x="158" y="122" width="144" height="86" rx="8" fill="url(#heroWallGrad)" />
            <!-- Teras Samping -->
            <rect x="252" y="138" width="58" height="70" rx="6" fill="#DBEAFE" />

            <!-- Atap Utama -->
            <path
                d="M140 128L230 62L320 128H140Z"
                fill="url(#heroRoofGrad)"
                stroke="#FFFFFF"
                stroke-width="3"
                stroke-linejoin="round" />
            <!-- Atap Teras -->
            <path
                d="M250 142L284 116L320 142H250Z"
                fill="#1D4ED8"
                stroke="#BAE6FD"
                stroke-width="2"
                stroke-linejoin="round" />

            <!-- Pintu Rumah -->
            <rect x="184" y="156" width="32" height="52" rx="5" fill="#1E3A8A" />
            <circle cx="210" cy="183" r="2.2" fill="#FCD34D" />

            <!-- Jendela Terang -->
            <rect x="226" y="152" width="20" height="22" rx="4" fill="#38BDF8" fill-opacity="0.35" stroke="#2563EB" stroke-width="2" />
            <line x1="236" y1="152" x2="236" y2="174" stroke="#2563EB" stroke-width="1.5" />
            <rect x="266" y="154" width="28" height="24" rx="4" fill="#38BDF8" fill-opacity="0.3" stroke="#1D4ED8" stroke-width="2" />
            <line x1="280" y1="154" x2="280" y2="178" stroke="#1D4ED8" stroke-width="1.5" />

            <!-- Ventilasi Loteng / Ikon Rumah BAKAWAN -->
            <circle cx="230" cy="100" r="9" fill="#0F172A" fill-opacity="0.22" stroke="#E0F2FE" stroke-width="1.5" />
            <path d="M225.5 100.5L228.5 103.5L234.5 97" stroke="#34D399" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
        </g>

        <!-- Kartu Mengambang 1: WebGIS RTLH (Kiri Atas) -->
        <g>
            <rect x="28" y="34" width="132" height="44" rx="12" fill="#0F172A" fill-opacity="0.72" stroke="#93C5FD" stroke-opacity="0.45" />
            <circle cx="50" cy="56" r="11" fill="#2563EB" />
            <path
                d="M50 49.5C47.5 49.5 45.5 51.4 45.5 53.9C45.5 57.2 50 62 50 62C50 62 54.5 57.2 54.5 53.9C54.5 51.4 52.5 49.5 50 49.5ZM50 55.4C49.1 55.4 48.4 54.7 48.4 53.8C48.4 52.9 49.1 52.2 50 52.2C50.9 52.2 51.6 52.9 51.6 53.8C51.6 54.7 50.9 55.4 50 55.4Z"
                fill="#FFFFFF" />
            <text x="68" y="53" fill="#FFFFFF" font-family="Inter, sans-serif" font-size="11" font-weight="700">WebGIS RTLH</text>
            <text x="68" y="66" fill="#BAE6FD" font-family="Inter, sans-serif" font-size="9.5" font-weight="500">5 Kecamatan</text>
        </g>

        <!-- Kartu Mengambang 2: Status Layak Huni (Kanan Atas) -->
        <g>
            <rect x="304" y="96" width="132" height="44" rx="12" fill="#FFFFFF" fill-opacity="0.96" />
            <circle cx="325" cy="118" r="11" fill="#D1FAE5" />
            <path d="M320.5 118.5L323.5 121.5L329.5 115" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
            <text x="342" y="115" fill="#0F172A" font-family="Inter, sans-serif" font-size="10.5" font-weight="700">Terverifikasi</text>
            <text x="342" y="128" fill="#059669" font-family="Inter, sans-serif" font-size="9.5" font-weight="600">Layak Huni</text>
        </g>

        <!-- Kartu Mengambang 3: Progres Data & Sanitasi (Kiri Bawah) -->
        <g>
            <rect x="28" y="148" width="116" height="56" rx="12" fill="#FFFFFF" fill-opacity="0.96" />
            <text x="40" y="166" fill="#1E3A8A" font-family="Inter, sans-serif" font-size="9.5" font-weight="700">Data Realisasi</text>
            <rect x="40" y="185" width="12" height="11" rx="3" fill="#93C5FD" />
            <rect x="56" y="181" width="12" height="15" rx="3" fill="#3B82F6" />
            <rect x="72" y="177" width="12" height="19" rx="3" fill="#1D4ED8" />
            <rect x="88" y="173" width="12" height="23" rx="3" fill="#10B981" />
            <text x="107" y="195" fill="#059669" font-family="Inter, sans-serif" font-size="10" font-weight="800">↑</text>
        </g>
    </svg>
</template>
