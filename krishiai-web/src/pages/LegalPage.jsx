import { ArrowLeft } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../components/Seo'

const CONTACT_EMAIL = 'admin@krishiai.site'

export default function LegalPage({ document }) {
  const { t } = useTranslation()
  const base = `legal.${document}`
  const title = t(`${base}.title`)
  const intro = t(`${base}.intro`)
  const sections = t(`${base}.sections`, { returnObjects: true })
  const sectionList = Array.isArray(sections) ? sections : []

  return (
    <>
      <Seo title={title} description={intro} />

      <div className="border-b border-stone-200 bg-gradient-to-b from-brand-50 to-stone-50">
        <div className="mx-auto max-w-4xl px-4 py-10 sm:px-6">
          <p className="text-xs font-bold tracking-widest text-brand-700 uppercase">
            {t('legal.eyebrow')}
          </p>
          <h1 className="mt-2 text-2xl font-extrabold text-stone-900 sm:text-3xl">
            {title}
          </h1>
          <p className="mt-3 text-base font-semibold text-stone-600">
            {t('legal.lastUpdated', { date: t('legal.updatedDate') })}
          </p>
        </div>
      </div>

      <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <p className="text-sm leading-relaxed text-stone-600">{intro}</p>

        <div className="mt-6 space-y-4">
          {sectionList.map((section) => (
            <section key={section.title} className="surface-card p-5 sm:p-6">
              <h2 className="text-base font-bold text-stone-900 sm:text-lg">
                {section.title}
              </h2>
              <div className="mt-3 space-y-2.5 text-sm leading-relaxed text-stone-600">
                {section.paragraphs.map((paragraph) => (
                  <p key={paragraph}>{paragraph}</p>
                ))}
              </div>
            </section>
          ))}
        </div>

        <div className="surface-card mt-6 p-5 sm:p-6">
          <h2 className="text-base font-bold text-stone-900 sm:text-lg">
            {t('legal.contactTitle')}
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-stone-600">
            {t('legal.contactBody')}{' '}
            <a
              className="font-semibold text-brand-700 hover:underline"
              href={`mailto:${CONTACT_EMAIL}`}
            >
              {CONTACT_EMAIL}
            </a>
          </p>
        </div>

        <Link
          to="/"
          className="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline"
        >
          <ArrowLeft className="size-4" />
          {t('legal.backHome')}
        </Link>
      </div>
    </>
  )
}
