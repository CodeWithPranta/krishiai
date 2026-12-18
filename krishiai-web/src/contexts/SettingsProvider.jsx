import { useCallback, useEffect, useMemo, useState } from 'react'
import { api } from '../lib/api'
import { SettingsContext } from './settings-context'

export function SettingsProvider({ children }) {
  const [settings, setSettings] = useState({})
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const controller = new AbortController()

    api
      .get('/site-settings', { signal: controller.signal })
      .then(({ data }) => setSettings(data.data ?? {}))
      .catch(() => {
        // Keep the last known settings when the API is unreachable.
      })
      .finally(() => setLoading(false))

    return () => controller.abort()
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
