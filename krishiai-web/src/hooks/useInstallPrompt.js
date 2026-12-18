import { useCallback, useEffect, useState } from 'react'

const INSTALLED_KEY = 'krishiai.pwa-installed'
const DISPLAY_MODES = [
  'standalone',
  'fullscreen',
  'minimal-ui',
  'window-controls-overlay',
]

const readInstalled = () => {
  try {
    return window.localStorage.getItem(INSTALLED_KEY) === '1'
  } catch {
    return false
  }
}

const writeInstalled = () => {
  try {
    window.localStorage.setItem(INSTALLED_KEY, '1')
  } catch {
    // Storage can be unavailable in private or embedded contexts.
  }
}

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

/**
 * Capture Chrome's install prompt so the app can offer its own install option.
 *
 * The option is suppressed once the app runs standalone or was installed on
 * this device before.
 */
export const useInstallPrompt = () => {
  const [promptEvent, setPromptEvent] = useState(null)
  const [installed, setInstalled] = useState(
    () => isStandalone() || readInstalled(),
  )

  useEffect(() => {
    if (installed) {
      writeInstalled()

      return undefined
    }

    const markInstalled = () => {
      writeInstalled()
      setInstalled(true)
      setPromptEvent(null)
    }

    const handlePrompt = (event) => {
      event.preventDefault()

      if (isStandalone()) {
        markInstalled()

        return
      }

      setPromptEvent(event)
    }

    const displayQueries = DISPLAY_MODES.map((mode) =>
      window.matchMedia(`(display-mode: ${mode})`),
    )

    const handleDisplayMode = (event) => {
      if (event.matches) {
        markInstalled()
      }
    }

    window.addEventListener('beforeinstallprompt', handlePrompt)
    window.addEventListener('appinstalled', markInstalled)
    displayQueries.forEach((query) =>
      query.addEventListener('change', handleDisplayMode),
    )

    return () => {
      window.removeEventListener('beforeinstallprompt', handlePrompt)
      window.removeEventListener('appinstalled', markInstalled)
      displayQueries.forEach((query) =>
        query.removeEventListener('change', handleDisplayMode),
      )
    }
  }, [installed])

  const promptInstall = useCallback(async () => {
    if (!promptEvent) {
      return false
    }

    promptEvent.prompt()
    const { outcome } = await promptEvent.userChoice
    setPromptEvent(null)

    if (outcome === 'accepted') {
      writeInstalled()
      setInstalled(true)
    }

    return outcome === 'accepted'
  }, [promptEvent])

  return {
    canInstall: Boolean(promptEvent) && !installed,
    installed,
    promptInstall,
  }
}
