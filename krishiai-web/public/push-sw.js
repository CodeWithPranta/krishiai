/* Push notification handlers, imported by the generated service worker. */

self.addEventListener('push', (event) => {
  const readPayload = () => {
    if (!event.data) {
      return {}
    }

    try {
      return event.data.json()
    } catch {
      return { body: event.data.text() }
    }
  }

  const payload = readPayload()
  const title = payload.title || 'KrishiAI'

  event.waitUntil(
    self.registration.showNotification(title, {
      body: payload.body || '',
      icon: '/pwa-192x192.png',
      badge: '/pwa-192x192.png',
      tag: payload.tag,
      data: { url: payload.url || '/' },
    }),
  )
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()

  const target = new URL(
    event.notification.data?.url || '/',
    self.location.origin,
  ).href

  event.waitUntil(
    self.clients
      .matchAll({ type: 'window', includeUncontrolled: true })
      .then((windows) => {
        for (const client of windows) {
          if (client.url === target && 'focus' in client) {
            return client.focus()
          }
        }

        for (const client of windows) {
          if ('navigate' in client) {
            client.navigate(target)

            return client.focus()
          }
        }

        return self.clients.openWindow(target)
      }),
  )
})
