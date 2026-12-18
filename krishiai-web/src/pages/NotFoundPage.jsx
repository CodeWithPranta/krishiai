import { Home, Sprout } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../components/Seo'
import { Button } from '../components/ui'

export default function NotFoundPage() {
  const { t } = useTranslation()

  return (
    <>
      <Seo title={t('notFound.title')} noIndex />

      <div className="mx-auto flex max-w-md flex-col items-center px-4 py-24 text-center">
        <span className="flex size-16 items-center justify-center rounded-3xl bg-brand-100 text-4xl">
          🌾
        </span>
        <p className="mt-6 text-5xl font-extrabold text-brand-800">404</p>
        <h1 className="mt-2 text-xl font-bold text-stone-900">{t('notFound.title')}</h1>
        <p className="mt-1 text-sm text-stone-500">{t('notFound.text')}</p>

        <div className="mt-6 flex gap-2">
          <Button as={Link} to="/">
            <Home className="size-4" />
            {t('notFound.cta')}
          </Button>
          <Button as={Link} to="/crop-doctor" variant="secondary">
            <Sprout className="size-4" />
            {t('nav.cropDoctor')}
          </Button>
        </div>
      </div>
    </>
  )
}
