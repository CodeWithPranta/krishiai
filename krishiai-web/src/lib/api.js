import axios from 'axios'

/**
 * The Laravel API origin. During local development Herd serves it at
 * `http://krishiai-api.test`; production sets `VITE_API_URL`.
 */
export const API_ORIGIN = (
  import.meta.env.VITE_API_URL ||
  (import.meta.env.DEV ? 'http://krishiai-api.test' : '')
).replace(/\/+$/, '')

export const api = axios.create({
  baseURL: `${API_ORIGIN}/api`,
  headers: { Accept: 'application/json' },
})

const TOKEN_KEY = 'krishiai.token'

export const tokenStore = {
  get: () => window.localStorage.getItem(TOKEN_KEY),
  set: (token) => window.localStorage.setItem(TOKEN_KEY, token),
  clear: () => window.localStorage.removeItem(TOKEN_KEY),
}

let unauthorizedHandler = null

export const setUnauthorizedHandler = (handler) => {
  unauthorizedHandler = handler
}

api.interceptors.request.use((config) => {
  const token = tokenStore.get()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && tokenStore.get()) {
      tokenStore.clear()
      unauthorizedHandler?.()
    }

    return Promise.reject(error)
  },
)

/**
 * Turn an axios error into a human readable message.
 */
export const apiError = (error) => {
  const data = error?.response?.data

  if (data?.errors) {
    return Object.values(data.errors).flat().join(' ')
  }

  if (data?.message) {
    return data.message
  }

  if (error?.code === 'ERR_NETWORK') {
    return 'The server could not be reached. Please check your connection.'
  }

  return error?.message || 'Something went wrong.'
}

export const oauthUrl = (provider) =>
  `${API_ORIGIN}/api/auth/${provider}/redirect`
