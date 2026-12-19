import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, takeBootHome } from '../lib/api'
import { SettingsContext } from './settings-context'

export function SettingsProvider({ children }) {
  const [settings, setSettings] = useState({})
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const controller = new AbortController()
    let active = true

    const load = async () => {
      const boot = takeBootHome('settings')

      if (boot) {
        try {
          const home = await boot

          if (home?.settings !== undefined) {
            return home.settings ?? {}
          }
        } catch {
          // Fall through to the standalone endpoint.
        }
      }

      try {
        const { data } = await api.get('/site-settings', {
          signal: controller.signal,
        })

        return data.data ?? {}
      } catch {
        // Keep the last known settings when the API is unreachable.
        return null
      }
    }

    load()
      .then((next) => {
        if (active && next) {
          setSettings(next)
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
      controller.abort()
    }
  }, [])

  const refresh = useCallback(async () => {
    try {
      const { data } = await api.get('/site-settings')
      setSettings(data.data ?? {})

      return data.data ?? {}
    } catch {
      // Keep the last known settings when the API is unreachable.
      return null
    }
  }, [])

  const value = useMemo(
    () => ({ settings, loading, refresh }),
    [settings, loading, refresh],
  )

  return (
    <SettingsContext.Provider value={value}>
      {children}
    </SettingsContext.Provider>
  )
}
