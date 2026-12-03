import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import apiFetch from '@js/utils/apiFetch'

const SYNC_STORAGE_KEY = 'bakawan_fcm_synced'

const pushStatus = ref('idle') // unsupported | unconfigured | default | registering | active | denied | error
const pushError = ref('')

let firebaseAppInstance = null
let swRegistration = null
let activeUserId = null
let messageUnsubscribe = null
let initPromise = null

const getFirebaseApp = async config => {
    const { initializeApp, getApps } = await import('firebase/app')
    const existing = getApps()
    if (existing.length > 0) {
        return existing[0]
    }

    const { vapidKey: _vapidKey, ...firebaseConfig } = config
    firebaseAppInstance = initializeApp(firebaseConfig)
    return firebaseAppInstance
}

const showForegroundBrowserNotification = async (title, body, url) => {
    if (typeof window === 'undefined' || !('Notification' in window) || Notification.permission !== 'granted') {
        return
    }

    const options = {
        body: body || '',
        icon: '/images/bakawan-logo-light.png',
        badge: '/images/bakawan-logo-light.png',
        data: { url: url || '/dashboard' },
    }

    try {
        if (swRegistration && 'showNotification' in swRegistration) {
            await swRegistration.showNotification(title, options)
            return
        }
    } catch {
        // Fallback ke Notification API standar di bawah
    }

    try {
        const notif = new Notification(title, options)
        notif.onclick = () => {
            window.focus()
            if (url) {
                window.location.href = url
            }
            notif.close()
        }
    } catch {
        // Abaikan jika browser menolak Notification constructor langsung
    }
}

const syncTokenWithServer = async (userId, token) => {
    if (!userId || !token) return

    const signature = `${userId}:${token}`
    try {
        if (window.localStorage.getItem(SYNC_STORAGE_KEY) === signature) {
            return
        }
    } catch {
        // Lanjutkan jika localStorage tidak tersedia
    }

    const response = await apiFetch('/simpan-token', {
        method: 'POST',
        body: JSON.stringify({ token }),
    })

    if (!response.ok) {
        throw new Error('Gagal menyimpan token FCM perangkat ke server.')
    }

    try {
        window.localStorage.setItem(SYNC_STORAGE_KEY, signature)
    } catch {
        // Abaikan error penyimpanan lokal
    }
}

const registerAndSubscribe = async (userId, config) => {
    pushStatus.value = 'registering'
    pushError.value = ''

    try {
        const { getMessaging, getToken, onMessage, isSupported } = await import('firebase/messaging')
        const supported = await isSupported()
        if (!supported) {
            pushStatus.value = 'unsupported'
            return
        }

        const app = await getFirebaseApp(config)
        swRegistration = await navigator.serviceWorker.register('/firebase-messaging-sw.js', {
            scope: '/',
        })

        const messaging = getMessaging(app)
        const token = await getToken(messaging, {
            vapidKey: config.vapidKey,
            serviceWorkerRegistration: swRegistration,
        })

        if (!token) {
            throw new Error('Token FCM browser tidak tersedia.')
        }

        await syncTokenWithServer(userId, token)

        if (!messageUnsubscribe) {
            messageUnsubscribe = onMessage(messaging, payload => {
                window.dispatchEvent(new CustomEvent('app-notifications:refresh'))

                const title = payload?.notification?.title || payload?.data?.title || 'BAKAWAN RTLH'
                const body = payload?.notification?.body || payload?.data?.body || ''
                const url = payload?.data?.url || '/dashboard'
                showForegroundBrowserNotification(title, body, url)
            })
        }

        pushStatus.value = 'active'
    } catch (err) {
        pushStatus.value = 'error'
        pushError.value = err?.message || 'Gagal mengaktifkan notifikasi browser.'
    }
}

export function useWebPushFcm() {
    const page = usePage()
    const fcmWebConfig = computed(() => page.props?.fcmWeb ?? null)

    const isBrowserSupported = () =>
        typeof window !== 'undefined' &&
        'Notification' in window &&
        'serviceWorker' in navigator &&
        window.isSecureContext

    const initWebPush = async userId => {
        if (!userId) return

        if (initPromise && activeUserId === userId && pushStatus.value === 'active') {
            return initPromise
        }

        activeUserId = userId

        if (!fcmWebConfig.value) {
            pushStatus.value = 'unconfigured'
            return
        }

        if (!isBrowserSupported()) {
            pushStatus.value = 'unsupported'
            return
        }

        const permission = Notification.permission
        if (permission === 'denied') {
            pushStatus.value = 'denied'
            return
        }

        if (permission === 'default') {
            pushStatus.value = 'default'
            return
        }

        if (!initPromise) {
            initPromise = registerAndSubscribe(userId, fcmWebConfig.value).finally(() => {
                initPromise = null
            })
        }

        return initPromise
    }

    const enableWebPush = async userId => {
        const targetUserId = userId || activeUserId
        if (!targetUserId || !fcmWebConfig.value || !isBrowserSupported()) {
            return
        }

        try {
            const permission = await Notification.requestPermission()
            if (permission === 'granted') {
                await registerAndSubscribe(targetUserId, fcmWebConfig.value)
            } else if (permission === 'denied') {
                pushStatus.value = 'denied'
            } else {
                pushStatus.value = 'default'
            }
        } catch (err) {
            pushStatus.value = 'error'
            pushError.value = err?.message || 'Gagal meminta izin notifikasi browser.'
        }
    }

    return {
        fcmWebConfig,
        pushStatus,
        pushError,
        initWebPush,
        enableWebPush,
    }
}
