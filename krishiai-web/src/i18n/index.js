import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import bn from './bn.json'

export const LANGUAGES = ['bn', 'en']

export const LANGUAGE_STORAGE_KEY = 'krishiai.language'

const resolveDefaultLanguage = () => {
  if (typeof window === 'undefined') {
    return 'en'
  }

  const stored = window.localStorage.getItem(LANGUAGE_STORAGE_KEY)

  if (stored && LANGUAGES.includes(stored)) {
    return stored
  }

  return import.meta.env.DEV ? 'en' : 'bn'
}

// Bangla is the default production locale and is always bundled. English is
// split into its own chunk and loaded only when a visitor selects it.
const loaded = new Set(['bn'])
const pending = {}

const loadResource = (language) => {
  if (language === 'bn') {
    return Promise.resolve(bn)
  }

  if (!pending[language]) {
    pending[language] = import('./en.json')
      .then((module) => module.default)
      .catch((error) => {
        delete pending[language]
        throw error
      })
  }

  return pending[language]
}

let initPromise = null

export const initI18n = () => {
  if (initPromise) {
    return initPromise
  }

  initPromise = (async () => {
    const requested = resolveDefaultLanguage()
    const resources = { bn: { translation: bn } }
    let language = 'bn'

    if (requested !== 'bn') {
      try {
        const resource = await loadResource(requested)
        resources[requested] = { translation: resource }
        loaded.add(requested)
        language = requested
      } catch {
        // Fall back to the always-bundled Bangla locale.
      }
    }

    await i18n.use(initReactI18next).init({
      resources,
      lng: language,
      fallbackLng: 'bn',
      interpolation: { escapeValue: false },
      returnNull: false,
    })

    if (typeof document !== 'undefined') {
      document.documentElement.lang = i18n.language
    }

    return i18n
  })()

  return initPromise
}

export const hasStoredLanguage = () =>
  typeof window !== 'undefined' &&
  LANGUAGES.includes(window.localStorage.getItem(LANGUAGE_STORAGE_KEY))

export const changeLanguage = async (language) => {
  const next = LANGUAGES.includes(language) ? language : 'en'

  if (!loaded.has(next)) {
    try {
      const resource = await loadResource(next)
      i18n.addResourceBundle(next, 'translation', resource, true, true)
      loaded.add(next)
    } catch {
      return i18n.changeLanguage(i18n.language)
    }
  }

  if (typeof window !== 'undefined') {
    window.localStorage.setItem(LANGUAGE_STORAGE_KEY, next)
  }

  if (typeof document !== 'undefined') {
    document.documentElement.lang = next
  }

  return i18n.changeLanguage(next)
}

export default i18n
