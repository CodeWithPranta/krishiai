import { useCallback, useEffect, useState } from 'react'

const LEGACY_INSTALLED_KEY = 'krishiai.pwa-installed'
const DISPLAY_MODES = [
  'standalone',
  'fullscreen',
  'minimal-ui',
  'window-controls-overlay',
]

const isStandalone = () => {
  if (typeof window === 'undefined') {
    return false
  }

  if (window.navigator.standalone === true) {
    return true
  }

  return DISPLAY_MODES.some((mode) =>
    window.matchMedia(`(display-mode: ${mode})`).matches,
  )
}

const readEarlyPrompt = () => {
  if (typeof window === 'undefined') {
    return null
  }

  return window.__KRISHIAI_PWA__?.promptEvent ?? null
}

const readEarlyInstalled = () => {
  if (typeof window === 'undefined') {
    return false
  }

  return window.__KRISHIAI_PWA__?.installed === true
}

const clearEarlyPrompt = () => {
  if (typeof window !== 'undefined' && window.__KRISHIAI_PWA__) {
    window.__KRISHIAI_PWA__.promptEvent = null
  }
}

/**
 * Capture Chrome's install prompt so the app can offer its own install option.
 *
 * The option is suppressed while the app runs standalone or is detected as
 * installed on the device. Installed state is never persisted in localStorage,
 * so uninstalling the PWA allows the prompt to appear again on the next visit.
 */
export const useInstallPrompt = () => {
  const [promptEvent, setPromptEvent] = useState(readEarlyPrompt)
  const [standalone, setStandalone] = useState(() => isStandalone())
  const [installed, setInstalled] = useState(
    () => isStandalone() || readEarlyInstalled(),
  )

  useEffect(() => {
    try {
      window.localStorage.removeItem(LEGACY_INSTALLED_KEY)
    } catch {
      // Storage can be unavailable in private or embedded contexts.
    }
  }, [])

  useEffect(() => {
    let cancelled = false

    const checkInstalled = async () => {
      if (standalone || !navigator.getInstalledRelatedApps) {
        return
      }

      try {
        const apps = await navigator.getInstalledRelatedApps()

        if (!cancelled && Array.isArray(apps) && apps.length > 0) {
          setInstalled(true)
          setPromptEvent(null)
        }
      } catch {
        // Unsupported or blocked API; keep the fallback prompt visible.
      }
    }

    checkInstalled()

    return () => {
      cancelled = true
    }
  }, [standalone])

  useEffect(() => {
    const markInstalled = () => {
      clearEarlyPrompt()
      setInstalled(true)
      setPromptEvent(null)
    }

    const handlePrompt = (event) => {
      event.preventDefault()

      if (isStandalone()) {
        markInstalled()

        return
      }

      setStandalone(false)
      setInstalled(false)
      setPromptEvent(event)
    }

    const handleAppInstalled = () => {
      markInstalled()
    }

    const syncHandle = window.setTimeout(() => {
      const captured = readEarlyPrompt()

      if (readEarlyInstalled()) {
        markInstalled()
      } else if (captured) {
        setInstalled(false)
        setPromptEvent(captured)
      }
    }, 0)

    const displayQueries = DISPLAY_MODES.map((mode) =>
      window.matchMedia(`(display-mode: ${mode})`),
    )

    const handleDisplayMode = () => {
      const nowStandalone = isStandalone()
      setStandalone(nowStandalone)

      if (nowStandalone) {
        markInstalled()
      } else {
        setInstalled(false)
      }
    }

    window.addEventListener('beforeinstallprompt', handlePrompt)
    window.addEventListener('appinstalled', handleAppInstalled)
    displayQueries.forEach((query) =>
      query.addEventListener('change', handleDisplayMode),
    )

    return () => {
      window.clearTimeout(syncHandle)
      window.removeEventListener('beforeinstallprompt', handlePrompt)
      window.removeEventListener('appinstalled', handleAppInstalled)
      displayQueries.forEach((query) =>
        query.removeEventListener('change', handleDisplayMode),
      )
    }
  }, [])

  const promptInstall = useCallback(async () => {
    const event = promptEvent ?? readEarlyPrompt()

    if (!event) {
      return 'unavailable'
    }

    clearEarlyPrompt()
    setPromptEvent(null)

    try {
      event.prompt()
      const choice = await event.userChoice

      if (choice?.outcome === 'accepted') {
        setInstalled(true)

        return 'accepted'
      }

      return 'dismissed'
    } catch {
      return 'unavailable'
    }
  }, [promptEvent])

  return {
    canInstall: !standalone && !installed,
    hasNativePrompt: Boolean(promptEvent ?? readEarlyPrompt()),
    installed,
    promptInstall,
  }
}
