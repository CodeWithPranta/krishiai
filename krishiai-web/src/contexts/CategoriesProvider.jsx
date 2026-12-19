import { useCallback, useEffect, useMemo, useState } from 'react'
import { api, takeBootHome } from '../lib/api'
import { CategoriesContext } from './categories-context'

export function CategoriesProvider({ children }) {
  const [categories, setCategories] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const controller = new AbortController()
    let active = true

    const load = async () => {
      const boot = takeBootHome('categories')

      if (boot) {
        try {
          const home = await boot

          if (Array.isArray(home?.categories)) {
            return home.categories
          }
        } catch {
          // Fall through to the standalone endpoint.
        }
      }

      try {
        const { data } = await api.get('/listing-categories', {
          signal: controller.signal,
        })

        return data.data ?? []
      } catch {
        // Keep the last known categories when the API is unreachable.
        return null
      }
    }

    load()
      .then((next) => {
        if (active && next) {
          setCategories(next)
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
