import { Helmet } from 'react-helmet-async'
import { useTranslation } from 'react-i18next'
import { useLocation } from 'react-router-dom'
import { useSettings } from '../contexts/settings-context'

/**
 * Render document metadata, OpenGraph/Twitter tags and optional JSON-LD.
 */
export default function Seo({
  title,
  description,
  image,
  type = 'website',
  jsonLd = null,
  noIndex = false,
}) {
  const { i18n } = useTranslation()
  const { settings } = useSettings()
  const location = useLocation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'

  const siteName = settings[`site_name_${language}`] || 'KrishiAI'
  const defaultTitle = settings[`meta_title_${language}`] || siteName
  const defaultDescription =
    settings[`meta_description_${language}`] || settings.meta_description_en || ''
  const keywords =
    settings[`meta_keywords_${language}`] || settings.meta_keywords_en || ''
  const baseUrl = (settings.canonical_base_url || window.location.origin).replace(
    /\/+$/,
    '',
  )
  const canonical = `${baseUrl}${location.pathname}`
  const pageTitle = title ? `${title} · ${siteName}` : defaultTitle
  const pageDescription = description || defaultDescription
  const socialImage = image || settings.og_image_url || ''
  const googleVerification = settings.google_site_verification
  const structuredData = jsonLd || settings.organization_schema_json

  return (
    <Helmet prioritizeSeoTags>
      <html lang={language === 'bn' ? 'bn' : 'en'} />
      <title>{pageTitle}</title>
      <meta name="description" content={pageDescription} />
      {keywords && <meta name="keywords" content={keywords} />}
      <link rel="canonical" href={canonical} />
      {noIndex && <meta name="robots" content="noindex,nofollow" />}
      {googleVerification && (
        <meta name="google-site-verification" content={googleVerification} />
      )}

      <meta property="og:site_name" content={siteName} />
      <meta property="og:locale" content={language === 'bn' ? 'bn_BD' : 'en_US'} />
      <meta property="og:type" content={type} />
      <meta property="og:title" content={pageTitle} />
      <meta property="og:description" content={pageDescription} />
      <meta property="og:url" content={canonical} />
      {socialImage && <meta property="og:image" content={socialImage} />}

      <meta name="twitter:card" content={socialImage ? 'summary_large_image' : 'summary'} />
      <meta name="twitter:title" content={pageTitle} />
      <meta name="twitter:description" content={pageDescription} />
      {socialImage && <meta name="twitter:image" content={socialImage} />}

      {structuredData && (
        <script type="application/ld+json">
          {JSON.stringify(structuredData)}
        </script>
      )}
    </Helmet>
  )
}
