import { useCallback, useEffect, useMemo, useState } from 'react'
import { changeLanguage, hasStoredLanguage } from '../i18n'
import { api, setUnauthorizedHandler, tokenStore } from '../lib/api'
import { AuthContext } from './auth-context'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(Boolean(tokenStore.get()))

  const refreshUser = useCallback(async () => {
    if (!tokenStore.get()) {
      setUser(null)

      return null
    }

    try {
      const { data } = await api.get('/user')
      setUser(data.data)

      return data.data
    } catch {
      tokenStore.clear()
      setUser(null)

      return null
    }
  }, [])

  useEffect(() => {
    if (!tokenStore.get()) {
      return undefined
    }

    const controller = new AbortController()
    let active = true

    api
      .get('/user', { signal: controller.signal })
      .then(({ data }) => {
        if (active) {
          setUser(data.data)
        }
      })
      .catch(() => {
        if (active) {
          tokenStore.clear()
          setUser(null)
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

  useEffect(() => {
    setUnauthorizedHandler(() => setUser(null))
  }, [])

  useEffect(() => {
    if (user?.preferred_language && !hasStoredLanguage()) {
      changeLanguage(user.preferred_language)
    }
  }, [user])

  const applyToken = useCallback(
    async (token) => {
      tokenStore.set(token)
      const loggedInUser = await refreshUser()

      if (!loggedInUser) {
        throw new Error('Invalid session token')
      }

      return loggedInUser
    },
    [refreshUser],
  )

  const demoLogin = useCallback(async () => {
    const { data } = await api.post('/auth/demo-login')

    return applyToken(data.data.token)
  }, [applyToken])

  const logout = useCallback(async () => {
    try {
      await api.post('/logout')
    } catch {
      // The token may already be revoked or expired.
    }

    tokenStore.clear()
    setUser(null)
  }, [])

  const value = useMemo(
    () => ({
      user,
      loading,
      isAuthenticated: Boolean(user),
      isAdmin: user?.role === 'admin',
      applyToken,
      demoLogin,
      logout,
      refreshUser,
    }),
    [user, loading, applyToken, demoLogin, logout, refreshUser],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
