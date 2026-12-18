import { useCallback, useEffect, useMemo, useState } from 'react'
import { api } from '../lib/api'
import { CategoriesContext } from './categories-context'

export function CategoriesProvider({ children }) {
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const controller = new AbortController()

    api
      .get('/listing-categories', { signal: controller.signal })
      .then(({ data }) => setCategories(data.data ?? []))
      .catch(() => {
        // Keep the last known categories when the API is unreachable.
      })
      .finally(() => setLoading(false))

    return () => controller.abort()
  }, [])

  const refresh = useCallback(async () => {
    try {
      const { data } = await api.get('/listing-categories')
      const next = data.data ?? []
      setCategories(next)

      return next
    } catch {
      // Keep the last known categories when the API is unreachable.
      return null
    }
  }, [])

  const value = useMemo(
    () => ({ categories, loading, refresh }),
    [categories, loading, refresh],
  )

  return (
    <CategoriesContext.Provider value={value}>
      {children}
    </CategoriesContext.Provider>
  )
}
