import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import bn from './bn.json'
import en from './en.json'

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

i18n.use(initReactI18next).init({
  resources: {
    en: { translation: en },
    bn: { translation: bn },
  },
  lng: resolveDefaultLanguage(),
  fallbackLng: 'en',
  interpolation: { escapeValue: false },
  returnNull: false,
})

if (typeof document !== 'undefined') {
  document.documentElement.lang = i18n.language
}

export const hasStoredLanguage = () =>
  typeof window !== 'undefined' &&
  LANGUAGES.includes(window.localStorage.getItem(LANGUAGE_STORAGE_KEY))

export const changeLanguage = (language) => {
  if (!LANGUAGES.includes(language)) {
    return i18n.changeLanguage('en')
  }

  window.localStorage.setItem(LANGUAGE_STORAGE_KEY, language)
  document.documentElement.lang = language

  return i18n.changeLanguage(language)
}

export default i18n
