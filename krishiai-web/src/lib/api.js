/**
 * The Laravel API origin. During local development Herd serves it at
 * `http://krishiai-api.test`; production sets `VITE_API_URL`.
 */
export const API_ORIGIN = (
  import.meta.env.VITE_API_URL ||
  (import.meta.env.DEV ? 'http://krishiai-api.test' : '')
).replace(/\/+$/, '')

export const API_BASE = `${API_ORIGIN}/api`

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

const buildUrl = (path, params) => {
  const normalized = path.startsWith('/') ? path : `/${path}`
  const url = `${API_BASE}${normalized}`

  if (!params) {
    return url
  }

  const search = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value === null || value === undefined) {
      return
    }

    if (Array.isArray(value)) {
      value.forEach((item) => {
        if (item !== null && item !== undefined) {
          search.append(`${key}[]`, String(item))
        }
      })

      return
    }

    search.append(key, String(value))
  })

  const query = search.toString()

  if (!query) {
    return url
  }

  return `${url}${url.includes('?') ? '&' : '?'}${query}`
}

const requestError = (message, { code, response } = {}) => {
  const error = new Error(message)

  if (code) {
    error.code = code
  }

  if (response) {
    error.response = response
  }

  return error
}

const parseResponse = async (response) => {
  if (response.status === 204) {
    return null
  }

  const text = await response.text()

  if (!text) {
    return null
  }

  const type = response.headers.get('content-type') || ''
  const trimmed = text.trim()

  if (
    type.includes('json') ||
    trimmed.startsWith('{') ||
    trimmed.startsWith('[')
  ) {
    try {
      return JSON.parse(text)
    } catch {
      return text
    }
  }

  return text
}

const request = async (method, path, config = {}) => {
  const { data, params, signal, headers: customHeaders } = config
  const headers = { Accept: 'application/json', ...customHeaders }
  const token = tokenStore.get()

  if (token && !headers.Authorization) {
    headers.Authorization = `Bearer ${token}`
  }

  let body
  const isFormData = typeof FormData !== 'undefined' && data instanceof FormData

  if (
    isFormData ||
    data instanceof URLSearchParams ||
    data instanceof Blob ||
    typeof data === 'string'
  ) {
    body = data
  } else if (data !== undefined && data !== null) {
    body = JSON.stringify(data)

    if (!headers['Content-Type']) {
      headers['Content-Type'] = 'application/json'
    }
  }

  let response

  try {
    response = await fetch(buildUrl(path, params), {
      method,
      headers,
      body,
      signal,
      credentials: 'same-origin',
    })
  } catch (error) {
    if (error?.name === 'AbortError') {
      throw requestError('canceled', { code: 'ERR_CANCELED' })
    }

    throw requestError('Network Error', { code: 'ERR_NETWORK' })
  }

  let payload

  try {
    payload = await parseResponse(response)
  } catch (error) {
    if (error?.name === 'AbortError') {
      throw requestError('canceled', { code: 'ERR_CANCELED' })
    }

    throw requestError('Network Error', { code: 'ERR_NETWORK' })
  }

  if (!response.ok) {
    if (response.status === 401 && tokenStore.get()) {
      tokenStore.clear()
      unauthorizedHandler?.()
    }

    throw requestError(
      payload?.message || `Request failed with status code ${response.status}`,
      {
        code: response.status >= 500 ? 'ERR_BAD_RESPONSE' : 'ERR_BAD_REQUEST',
        response: {
          status: response.status,
          data: payload,
          headers: response.headers,
        },
      },
    )
  }

  return { data: payload, status: response.status, headers: response.headers }
}

export const api = {
  get: (path, config) => request('GET', path, config),
  post: (path, data, config = {}) => request('POST', path, { ...config, data }),
  put: (path, data, config = {}) => request('PUT', path, { ...config, data }),
  patch: (path, data, config = {}) => request('PATCH', path, { ...config, data }),
  delete: (path, config) => request('DELETE', path, config),
}

let bootHome = null

if (typeof window !== 'undefined' && window.__KRISHIAI_HOME__) {
  bootHome = window.__KRISHIAI_HOME__
  delete window.__KRISHIAI_HOME__
}

const claimedBootHome = new Set()

/**
 * Claim the home payload prefetched by the inline bootstrap script.
 * Each slice can only be claimed once so later visits fetch fresh data.
 */
export const takeBootHome = (key) => {
  if (!bootHome || claimedBootHome.has(key)) {
    return null
  }

  claimedBootHome.add(key)

  return bootHome
}

/**
 * Turn a request error into a human readable message.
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
