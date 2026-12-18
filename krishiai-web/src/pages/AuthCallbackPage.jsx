import { AlertCircle, Loader2 } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import Seo from '../components/Seo'
import { Button, Card } from '../components/ui'
import { useAuth } from '../contexts/auth-context'
import { apiError } from '../lib/api'

export default function AuthCallbackPage() {
  const { t } = useTranslation()
  const { applyToken } = useAuth()
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const token = searchParams.get('token')
  const [error, setError] = useState(() => (token ? null : t('auth.callbackError')))
  const started = useRef(false)

  useEffect(() => {
    if (started.current || !token) {
      return
    }

    started.current = true

    applyToken(token)
      .then((loggedInUser) => {
        const needsPhone =
          Boolean(loggedInUser?.provider) && !loggedInUser?.phone_verified

        navigate(needsPhone ? '/profile' : '/', { replace: true })
      })
      .catch((requestError) => setError(apiError(requestError)))
  }, [applyToken, navigate, token, t])

  return (
    <>
      <Seo title={t('auth.callbackTitle')} noIndex />
      <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-20">
        <Card className="p-8 text-center">
          {error ? (
            <>
              <span className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-red-100 text-red-600">
                <AlertCircle className="size-6" />
              </span>
              <h1 className="mt-4 text-lg font-bold text-stone-900">
                {t('auth.callbackError')}
              </h1>
              <p className="mt-1 text-sm text-stone-500">{error}</p>
              <Button as={Link} to="/login" className="mt-5">
                {t('nav.login')}
              </Button>
            </>
          ) : (
            <>
              <Loader2 className="mx-auto size-8 animate-spin text-brand-600" />
              <h1 className="mt-4 text-lg font-bold text-stone-900">
                {t('auth.callbackTitle')}
              </h1>
            </>
          )}
        </Card>
      </div>
    </>
  )
}
