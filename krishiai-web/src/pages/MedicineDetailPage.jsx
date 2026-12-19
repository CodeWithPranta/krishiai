import {
  ArrowLeft,
  Building2,
  Leaf,
  ShieldAlert,
  Sprout,
  Star,
  Target,
  Bug,
  FlaskConical,
} from 'lucide-react'
import { useEffect } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useApi } from '../hooks/useApi'
import Seo from '../components/Seo'
import { Badge, Button, Card, Spinner } from '../components/ui'
import { api } from '../lib/api'
import { MEDICINE_CATEGORIES } from '../lib/constants'

export default function MedicineDetailPage() {
  const { slug } = useParams()
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const navigate = useNavigate()
  const { data: medicine, loading, error } = useApi(`medicine|${slug}`, async (signal) => {
    const { data: payload } = await api.get(`/medicines/${slug}`, { signal })

    return payload.data
  })

  // Old numeric links remain valid, but the address bar always shows the slug.
  useEffect(() => {
    if (medicine?.slug && slug !== medicine.slug) {
      navigate(`/medicines/${medicine.slug}`, { replace: true })
    }
  }, [medicine?.slug, navigate, slug])

  if (loading) {
    return <Spinner className="py-24" />
  }

  if (error || !medicine) {
    return (
      <div className="mx-auto max-w-lg px-4 py-20 text-center">
        <FlaskConical className="mx-auto size-10 text-stone-300" />
        <h1 className="mt-4 text-xl font-bold text-stone-900">
          {t('medicines.noResults')}
        </h1>
        <p className="mt-1 text-sm text-stone-500">{error}</p>
        <Button as={Link} to="/medicines" className="mt-5">
          <ArrowLeft className="size-4" />
          {t('common.back')}
        </Button>
      </div>
    )
  }

  const dosage =
    language === 'bn'
      ? medicine.dosage_bn || medicine.dosage_en
      : medicine.dosage_en || medicine.dosage_bn
  const application =
    language === 'bn'
      ? medicine.application_method_bn || medicine.application_method_en
      : medicine.application_method_en || medicine.application_method_bn
  const features =
    language === 'bn'
      ? medicine.features_bn || medicine.features_en
      : medicine.features_en || medicine.features_bn
  const isSeed = medicine.category === 'seed'
  const categoryLabel = MEDICINE_CATEGORIES.includes(medicine.category)
    ? t(`medicineCategories.${medicine.category}`)
    : medicine.category

  return (
    <>
      <Seo
        title={medicine.brand_name}
        description={`${medicine.brand_name} (${medicine.generic_name}) — ${dosage}`}
        type="article"
        jsonLd={{
          '@context': 'https://schema.org',
          '@type': 'Product',
          name: medicine.brand_name,
          alternateName: medicine.generic_name,
          category: categoryLabel,
          description: `${medicine.target_crops}. ${medicine.target_diseases}`,
          brand: { '@type': 'Brand', name: medicine.company_name },
        }}
      />

      <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:py-10">
        <Link
          to="/medicines"
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-brand-700"
        >
          <ArrowLeft className="size-4" />
          {t('medicines.title')}
        </Link>

        <div className="mt-4 grid gap-5 lg:grid-cols-[1.1fr_0.9fr]">
          <div>
            <Card className="p-5">
              <div className="flex flex-wrap items-center gap-2">
                <Badge tone={medicine.is_organic ? 'brand' : 'sky'}>
                  {medicine.is_organic && <Leaf className="size-3" />}
                  {categoryLabel}
                </Badge>
                {medicine.is_featured && (
                  <Badge tone="amber">
                    <Star className="size-3 fill-current" />
                    {t('medicines.featuredOnly')}
                  </Badge>
                )}
              </div>

              <h1 className="mt-3 text-2xl font-extrabold text-stone-900">
                {medicine.brand_name}
              </h1>
              <p className="mt-1 text-sm font-medium text-stone-500">
                {medicine.generic_name}
              </p>
              <p className="mt-3 flex items-center gap-1.5 text-sm text-stone-600">
                <Building2 className="size-4 text-stone-400" />
                {medicine.company_name}
              </p>

              {isSeed && (medicine.variety || medicine.origin) && (
                <div className="mt-2 flex flex-wrap gap-1.5 text-xs">
                  {medicine.variety && (
                    <span className="rounded-full bg-brand-50 px-2.5 py-1 font-medium text-brand-900">
                      {t('medicines.variety')}: {medicine.variety}
                    </span>
                  )}
                  {medicine.origin && (
                    <span className="rounded-full bg-stone-100 px-2.5 py-1 font-medium text-stone-700">
                      {t('medicines.origin')}: {medicine.origin}
                    </span>
                  )}
                </div>
              )}

              <div className="mt-6 space-y-4">
                {isSeed && features && (
                  <section className="rounded-xl bg-harvest-100/40 p-4">
                    <h2 className="flex items-center gap-1.5 text-xs font-bold tracking-wide text-harvest-600 uppercase">
                      <Sprout className="size-3.5" />
                      {t('medicines.features')}
                    </h2>
                    <p className="mt-1.5 text-sm leading-relaxed text-stone-700 whitespace-pre-line">
                      {features}
                    </p>
                  </section>
                )}

                <section className="rounded-xl bg-brand-50/70 p-4">
                  <h2 className="flex items-center gap-1.5 text-xs font-bold tracking-wide text-brand-800 uppercase">
                    <FlaskConical className="size-3.5" />
                    {t(isSeed ? 'medicines.seedRate' : 'medicines.dosage')}
                  </h2>
                  <p className="mt-1.5 text-sm leading-relaxed font-medium text-stone-800">
                    {dosage}
                  </p>
                </section>

                {application && (
                  <section className="rounded-xl bg-stone-50 p-4">
                    <h2 className="flex items-center gap-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">
                      <Sprout className="size-3.5" />
                      {t(isSeed ? 'medicines.sowing' : 'medicines.application')}
                    </h2>
                    <p className="mt-1.5 text-sm leading-relaxed text-stone-700">
                      {application}
                    </p>
                  </section>
                )}
              </div>
            </Card>

            <p className="mt-4 flex items-start gap-2 rounded-xl border border-harvest-400/40 bg-harvest-100/50 px-4 py-3 text-xs leading-relaxed text-stone-700">
              <ShieldAlert className="mt-0.5 size-4 shrink-0 text-harvest-600" />
              {t('chat.disclaimer')}
            </p>
          </div>

          <div className="space-y-4">
            <Card className="p-5">
              <h2 className="flex items-center gap-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">
                <Target className="size-3.5" />
                {t('medicines.targets')}
              </h2>
              <div className="mt-2 flex flex-wrap gap-1.5">
                {String(medicine.target_crops)
                  .split(',')
                  .map((crop) => crop.trim())
                  .filter(Boolean)
                  .map((crop) => (
                    <span
                      key={crop}
                      className="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-900"
                    >
                      {crop}
                    </span>
                  ))}
              </div>
            </Card>

            <Card className="p-5">
              <h2 className="flex items-center gap-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">
                <Bug className="size-3.5" />
                {t(isSeed ? 'medicines.diseaseNote' : 'medicines.diseases')}
              </h2>
              <p className="mt-2 text-sm leading-relaxed text-stone-700">
                {medicine.target_diseases}
              </p>
            </Card>

            <Button as={Link} to="/crop-doctor" className="w-full" size="lg">
              <Sprout className="size-5" />
              {t('home.heroCta')}
            </Button>
          </div>
        </div>
      </div>
    </>
  )
}
