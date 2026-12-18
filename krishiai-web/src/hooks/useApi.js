import { useCallback, useEffect, useRef, useState } from 'react'
import { apiError } from '../lib/api'

/**
 * Run an API request whenever `key` changes.
 *
 * Each result is tagged with the key it belongs to, so `loading`, `data` and
 * `error` are derived while rendering instead of being set inside an effect
 * (which would cause cascading renders).
 *
 * @param {string} key      Identifies the request. Change it to refetch.
 * @param {(signal: AbortSignal) => Promise<*>} request
 */
export function useApi(key, request) {
  const requestRef = useRef(request)
  const [nonce, setNonce] = useState(0)
  const [result, setResult] = useState({ key: null, data: null, error: null })

  useEffect(() => {
    requestRef.current = request
  })

  const fullKey = `${key}::${nonce}`

  useEffect(() => {
    const controller = new AbortController()
    let active = true

    requestRef.current(controller.signal).then(
      (data) => {
        if (active) {
          setResult({ key: fullKey, data, error: null })
        }
      },
      (error) => {
        if (active && error?.code !== 'ERR_CANCELED') {
          setResult({ key: fullKey, data: null, error: apiError(error) })
        }
      },
    )

    return () => {
      active = false
      controller.abort()
    }
  }, [fullKey])

  const isCurrent = result.key === fullKey

  return {
    data: isCurrent ? result.data : null,
    error: isCurrent ? result.error : null,
    loading: !isCurrent,
    reload: useCallback(() => setNonce((value) => value + 1), []),
  }
}

/**
 * Keep a text input in sync with the URL parameter it feeds, so browser
 * navigation and "reset" buttons are reflected without extra effects.
 *
 * @param {string} paramValue
 * @returns {[string, (value: string) => void]}
 */
export function useSearchParamInput(paramValue) {
  const [input, setInput] = useState(paramValue)
  const [syncedParam, setSyncedParam] = useState(paramValue)

  if (paramValue !== syncedParam) {
    setSyncedParam(paramValue)
    setInput(paramValue)
  }

  return [input, setInput]
}
