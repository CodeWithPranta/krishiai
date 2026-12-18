import { api } from './api'

export const pushSupported = () =>
  typeof window !== 'undefined' &&
  'serviceWorker' in navigator &&
  'PushManager' in window &&
  'Notification' in window

const urlBase64ToUint8Array = (base64String) => {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4)
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/')
  const raw = window.atob(base64)

  return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)))
}

const activeRegistration = async () => {
  if (!pushSupported()) {
    return null
  }

  const existing = await navigator.serviceWorker.getRegistration()

  if (existing) {
    return existing
  }

  // The worker may still be installing on the first visit.
  return Promise.race([
    navigator.serviceWorker.ready,
    new Promise((resolve) => window.setTimeout(() => resolve(null), 5000)),
  ])
}

/**
 * The push subscription of this browser, if the user enabled notifications.
 */
export const existingPushSubscription = async () => {
  const registration = await activeRegistration()

  return registration ? registration.pushManager.getSubscription() : null
}

/**
 * Ask for permission and subscribe this browser to push notifications.
 * Returns `{ ok: true, subscription }` or `{ ok: false, reason }` where reason
 * is one of "unsupported", "no-service-worker", "denied" or "no-key".
 */
export const enablePush = async () => {
  if (!pushSupported()) {
    return { ok: false, reason: 'unsupported' }
  }

  const registration = await activeRegistration()

  if (!registration) {
    return { ok: false, reason: 'no-service-worker' }
  }

  const permission =
    window.Notification.permission === 'granted'
      ? 'granted'
      : await window.Notification.requestPermission()

  if (permission !== 'granted') {
    return { ok: false, reason: 'denied' }
  }

  const { data } = await api.get('/push/public-key')
  const publicKey = data.data?.public_key

  if (!publicKey) {
    return { ok: false, reason: 'no-key' }
  }

  const subscription =
    (await registration.pushManager.getSubscription()) ??
    (await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(publicKey),
    }))

  await api.post('/push/subscriptions', subscription.toJSON())

  return { ok: true, subscription }
}

/**
 * Forget this browser's subscription on the server and in the browser.
 */
export const disablePush = async () => {
  const subscription = await existingPushSubscription()

  if (!subscription) {
    return false
  }

  await api.delete('/push/subscriptions', {
    data: { endpoint: subscription.endpoint },
  })

  return subscription.unsubscribe()
}
