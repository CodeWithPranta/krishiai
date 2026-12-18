import { ArrowUpRight, Globe2 } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { useSettings } from '../../contexts/settings-context'
import { changeLanguage } from '../../i18n'
import { API_ORIGIN } from '../../lib/api'

export default function SiteFooter() {
  const { t, i18n } = useTranslation()
  const { settings } = useSettings()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const siteName = settings[`site_name_${language}`] || 'KrishiAI'
  const tagline = settings[`tagline_${language}`] || t('brand.tagline')
  const logo = settings.logo_dark_url || settings.logo_url
  const facebookUrl = (settings.facebook_url || '').trim()
  const youtubeUrl = (settings.youtube_url || '').trim()

  const toggleLanguage = () => {
    changeLanguage(language === 'bn' ? 'en' : 'bn')
  }

  return (
    <footer className="mt-16 border-t border-stone-200 bg-white">
      <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr]">
        <div>
          <div className="flex items-center gap-2.5">
            {logo ? (
              <img src={logo} alt={siteName} className="h-9 w-auto" />
            ) : (
              <span className="flex size-9 items-center justify-center rounded-xl bg-brand-700 text-lg text-white">
                🌾
              </span>
            )}
            <span className="text-lg font-extrabold text-stone-900">
              {siteName}
            </span>
          </div>
          <p className="mt-4 max-w-sm text-sm leading-relaxed text-stone-600">
            {t('footer.about')}
          </p>
          <p className="mt-2 text-xs font-medium text-brand-700">{tagline}</p>

          {(facebookUrl || youtubeUrl) && (
            <div className="mt-4 flex items-center gap-2">
              {facebookUrl && (
                <a
                  href={facebookUrl}
                  target="_blank"
                  rel="noreferrer"
                  aria-label="Facebook"
                  title="Facebook"
                  className="inline-flex size-9 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"
                >
                  <FacebookIcon />
                </a>
              )}
              {youtubeUrl && (
                <a
                  href={youtubeUrl}
                  target="_blank"
                  rel="noreferrer"
                  aria-label="YouTube"
                  title="YouTube"
                  className="inline-flex size-9 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"
                >
                  <YoutubeIcon />
                </a>
              )}
            </div>
          )}
        </div>

        <div>
          <h3 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
            {t('footer.explore')}
          </h3>
          <ul className="mt-3 space-y-2 text-sm">
            <li>
              <Link to="/crop-doctor" className="text-stone-600 hover:text-brand-700">
                {t('nav.cropDoctor')}
              </Link>
            </li>
            <li>
              <Link to="/marketplace" className="text-stone-600 hover:text-brand-700">
                {t('nav.marketplace')}
              </Link>
            </li>
            <li>
              <Link to="/medicines" className="text-stone-600 hover:text-brand-700">
                {t('nav.medicines')}
              </Link>
            </li>
            <li>
              <Link to="/listings/new" className="text-stone-600 hover:text-brand-700">
                {t('listingForm.publish')}
              </Link>
            </li>
            <li>
              <Link to="/privacy-policy" className="text-stone-600 hover:text-brand-700">
                {t('footer.privacy')}
              </Link>
            </li>
            <li>
              <Link
                to="/terms-and-conditions"
                className="text-stone-600 hover:text-brand-700"
              >
                {t('footer.terms')}
              </Link>
            </li>
          </ul>
        </div>

        <div>
          <h3 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
            {t('footer.resources')}
          </h3>
          <ul className="mt-3 space-y-2 text-sm">
            <li>
              <a
                href={`${API_ORIGIN}/docs/api`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1 text-stone-600 hover:text-brand-700"
              >
                {t('footer.apiDocs')}
                <ArrowUpRight className="size-3.5" />
              </a>
            </li>
            <li>
              <a
                href={`${API_ORIGIN}/llms.txt`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1 text-stone-600 hover:text-brand-700"
              >
                {t('footer.llms')}
                <ArrowUpRight className="size-3.5" />
              </a>
            </li>
            <li>
              <a
                href={`${API_ORIGIN}/sitemap.xml`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1 text-stone-600 hover:text-brand-700"
              >
                {t('footer.sitemap')}
                <ArrowUpRight className="size-3.5" />
              </a>
            </li>
            <li>
              <Link to="/admin" className="text-stone-600 hover:text-brand-700">
                {t('footer.admin')}
              </Link>
            </li>
          </ul>

          <button
            type="button"
            onClick={toggleLanguage}
            className="mt-4 inline-flex items-center gap-1.5 rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-50"
          >
            <Globe2 className="size-3.5" />
            {t('nav.language')}
          </button>
        </div>
      </div>

      <div className="border-t border-stone-100 px-4 py-5 text-center text-xs text-stone-500 sm:px-6">
        {t('footer.rights', { year: new Date().getFullYear() })}
      </div>
    </footer>
  )
}

function FacebookIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="currentColor" className="size-4" aria-hidden="true">
      <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
    </svg>
  )
}

function YoutubeIcon() {
  return (
    <svg viewBox="0 0 24 24" fill="currentColor" className="size-4" aria-hidden="true">
      <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
    </svg>
  )
}
