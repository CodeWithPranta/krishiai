import { Download, X } from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useToast } from '../../contexts/toast-context'
import { useInstallPrompt } from '../../hooks/useInstallPrompt'
import { Button } from '../ui'

const DISMISSED_KEY = 'krishiai.pwa-install-dismissed'

const wasDismissed = () => {
  try {
    return window.sessionStorage.getItem(DISMISSED_KEY) === '1'
  } catch {
    return false
  }
}

/**
 * Floating install option shown on the right edge of the screen.
 *
 * Dismissal lasts for the current browser session so the prompt can appear
 * again on a later visit. It stays visible whenever the app is not installed;
 * if Chrome has not provided a native prompt event, the button shows browser
 * menu instructions instead.
 */
export default function InstallPrompt() {
  const { t } = useTranslation()
  const toast = useToast()
  const { canInstall, hasNativePrompt, promptInstall } = useInstallPrompt()
  const [dismissed, setDismissed] = useState(wasDismissed)
  const [installing, setInstalling] = useState(false)
  const [showHelp, setShowHelp] = useState(false)

  useEffect(() => {
    try {
      window.localStorage.removeItem(DISMISSED_KEY)
    } catch {
      // Ignore storage failures; dismissal is tracked for this session.
    }
  }, [])

  const close = useCallback(() => {
    setDismissed(true)

    try {
      window.sessionStorage.setItem(DISMISSED_KEY, '1')
    } catch {
      // Ignore storage failures; the prompt still closes for this session.
    }
  }, [])

  const handleInstall = useCallback(async () => {
    setInstalling(true)

    try {
      const outcome = await promptInstall()

      if (outcome === 'accepted') {
        toast.success(t('pwa.installed'))
        setDismissed(true)
      } else if (outcome === 'unavailable') {
        setShowHelp(true)
      }
    } finally {
      setInstalling(false)
    }
  }, [promptInstall, t, toast])

  if (!canInstall || dismissed) {
    return null
  }

  return (
    <aside
      className="animate-float-in fixed right-3 bottom-[calc(5.5rem_+_env(safe-area-inset-bottom))] z-40 w-[min(20rem,calc(100vw-1.5rem))] rounded-2xl border border-stone-200 bg-white p-4 shadow-xl sm:top-1/2 sm:right-5 sm:bottom-auto sm:-translate-y-1/2"
      aria-label={t('pwa.install')}
    >
      <button
        type="button"
        onClick={close}
        className="absolute top-2.5 right-2.5 rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700"
        aria-label={t('pwa.close')}
        title={t('pwa.close')}
      >
        <X className="size-4" />
      </button>

      <div className="flex items-start gap-3 pr-6">
        <img
          src="/pwa-192x192.png"
          alt=""
          className="size-10 shrink-0 rounded-xl"
        />
        <div className="min-w-0">
          <p className="text-sm font-bold text-stone-900">
            {t('pwa.installTitle')}
          </p>
          <p className="mt-0.5 text-xs leading-relaxed text-stone-500">
            {t('pwa.installText')}
          </p>
        </div>
      </div>

      <Button
        type="button"
        size="sm"
        className="mt-3 w-full"
        loading={installing}
        onClick={handleInstall}
      >
        <Download className="size-4" />
        {t('pwa.install')}
      </Button>

      {showHelp && !hasNativePrompt && (
        <div
          role="status"
          className="mt-3 rounded-xl bg-brand-50 px-3 py-2.5 text-brand-900"
        >
          <p className="text-xs font-semibold">{t('pwa.manualTitle')}</p>
          <p className="mt-1 text-[11px] leading-relaxed text-brand-800">
            {t('pwa.manualText')}
          </p>
        </div>
      )}
    </aside>
  )
}
