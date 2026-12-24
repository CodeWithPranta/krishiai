import {
  ArrowRight,
  Camera,
  Heart,
  Languages,
  PhoneCall,
  Search,
  Sparkles,
  Store,
} from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import ListingCard from '../components/ListingCard'
import MedicineCard from '../components/MedicineCard'
import Seo from '../components/Seo'
import WeatherStat from '../components/WeatherStat'
import { useCategories } from '../contexts/categories-context'
import { useSettings } from '../contexts/settings-context'
import { useApi } from '../hooks/useApi'
import { api, takeBootHome } from '../lib/api'
import { categoryEmoji, categoryLabel } from '../lib/categories'
import { Button, SectionHeading, Spinner } from '../components/ui'

const HOW_ICONS = [Camera, Sparkles, Store]

export default function HomePage() {
  const { t, i18n } = useTranslation()
  const { settings } = useSettings()
  const { categories } = useCategories()
  const language = i18n.language === 'bn' ? 'bn' : 'en'

  const { data, loading } = useApi('home', async (signal) => {
    const boot = takeBootHome('home')

    if (boot) {
      try {
        const home = await boot

        if (
          Array.isArray(home?.listings) &&
          Array.isArray(home?.medicines)
        ) {
          return {
            featured: home.listings,
            medicines: home.medicines,
          }
        }
      } catch {
        // Fall through to the standalone endpoints.
      }
    }

    const [featuredResult, medicineResult] = await Promise.allSettled([
      api.get('/listings', { params: { featured: 1, per_page: 6 }, signal }),
      api.get('/medicines', { params: { is_featured: 1, per_page: 4 }, signal }),
    ])

    return {
      featured: featuredResult.value?.data.data ?? [],
      medicines: medicineResult.value?.data.data ?? [],
    }
  })

  const featured = data?.featured ?? []
  const medicines = data?.medicines ?? []

  const faqs = Array.isArray(settings.aeo_faq_items)
    ? settings.aeo_faq_items
        .map((faq) => ({
          question: faq[`question_${language}`] || faq.question_en,
          answer: faq[`answer_${language}`] || faq.answer_en,
        }))
        .filter((faq) => faq.question && faq.answer)
    : []

  const trustItems = [
    { icon: Heart, label: t('home.trustFree') },
    { icon: Languages, label: t('home.trustBangla') },
    { icon: Camera, label: t('home.trustVoice') },
    { icon: PhoneCall, label: t('home.trustContact') },
  ]

  return (
    <>
      <Seo
        description={settings[`meta_description_${language}`]}
        jsonLd={
          faqs.length > 0
            ? {
                '@context': 'https://schema.org',
                '@type': 'FAQPage',
                mainEntity: faqs.map((faq) => ({
                  '@type': 'Question',
                  name: faq.question,
                  acceptedAnswer: { '@type': 'Answer', text: faq.answer },
                })),
              }
            : null
        }
      />

      <section className="relative overflow-hidden bg-gradient-to-b from-brand-50 via-brand-50/60 to-stone-50">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-harvest-100/70 blur-3xl"
        />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -bottom-32 -left-24 size-80 rounded-full bg-brand-200/50 blur-3xl"
        />

        <div className="relative mx-auto grid max-w-6xl gap-10 px-4 pt-14 pb-16 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:pt-20">
          <div className="animate-float-in">
            <span className="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-3 py-1 text-xs font-bold text-brand-800 shadow-sm">
              <Sparkles className="size-3.5" />
              {t('home.heroBadge')}
            </span>

            <h1 className="mt-5 text-3xl leading-[1.15] font-extrabold tracking-tight text-stone-900 sm:text-4xl lg:text-5xl">
              {t('home.heroTitle')}
            </h1>

            <p className="mt-4 max-w-xl text-base leading-relaxed text-stone-600">
              {t('home.heroSubtitle')}
            </p>

            <div className="mt-7 flex flex-wrap gap-3">
              <Button as={Link} to="/crop-doctor" size="lg">
                <Sparkles className="size-5" />
                {t('home.heroCta')}
              </Button>
              <Button as={Link} to="/marketplace" variant="secondary" size="lg">
                <Store className="size-5" />
                {t('home.heroSecondary')}
              </Button>
            </div>

            <ul className="mt-8 grid gap-2.5 sm:grid-cols-2">
              {trustItems.map(({ icon: Icon, label }) => (
                <li
                  key={label}
                  className="flex items-center gap-2 text-sm font-medium text-stone-700"
                >
                  <span className="flex size-6 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                    <Icon className="size-3.5" />
                  </span>
                  {label}
                </li>
              ))}
            </ul>
          </div>

          <div className="relative animate-float-in">
            <WeatherStat />
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-6xl px-4 pt-14 sm:px-6">
        <SectionHeading
          title={t('home.categoriesTitle')}
          subtitle={t('home.categoriesSubtitle')}
        />
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
          {categories.map((category) => (
            <Link
              key={category.slug}
              to={`/marketplace?category=${encodeURIComponent(category.slug)}`}
              className="surface-card group flex items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md"
            >
              <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-2xl">
                {categoryEmoji(categories, category.slug)}
              </span>
              <span className="text-sm font-semibold text-stone-800 group-hover:text-brand-800">
                {categoryLabel(categories, category.slug, language, t)}
              </span>
            </Link>
          ))}
          <Link
            to="/marketplace"
            className="surface-card flex items-center justify-center gap-2 border-dashed p-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-50"
          >
            {t('common.viewAll')}
            <ArrowRight className="size-4" />
          </Link>
        </div>
      </section>

      <section className="mx-auto max-w-6xl px-4 pt-16 sm:px-6">
        <SectionHeading
          eyebrow="Digital Haat"
          title={t('home.featuredTitle')}
          subtitle={t('home.featuredSubtitle')}
          action={
            <Button as={Link} to="/marketplace" variant="ghost" size="sm">
              {t('common.viewAll')}
              <ArrowRight className="size-4" />
            </Button>
          }
        />

        {loading ? (
          <Spinner />
        ) : featured.length === 0 ? (
          <div className="surface-card p-10 text-center text-sm text-stone-500">
            {t('common.noResults')}
          </div>
        ) : (
          <div className="grid grid-cols-1 gap-4 min-[360px]:grid-cols-2 lg:grid-cols-3">
            {featured.map((listing) => (
              <ListingCard key={listing.id} listing={listing} />
            ))}
          </div>
        )}
      </section>

      <section className="mx-auto max-w-6xl px-4 pt-16 sm:px-6">
        <SectionHeading
          title={t('home.medicinesTitle')}
          subtitle={t('home.medicinesSubtitle')}
          action={
            <Button as={Link} to="/medicines" variant="ghost" size="sm">
              {t('common.viewAll')}
              <ArrowRight className="size-4" />
            </Button>
          }
        />

        {loading ? (
          <Spinner />
        ) : (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {medicines.map((medicine) => (
              <MedicineCard key={medicine.id} medicine={medicine} />
            ))}
          </div>
        )}
      </section>

      <section className="mx-auto max-w-6xl px-4 pt-16 sm:px-6">
        <SectionHeading title={t('home.howTitle')} />
        <div className="grid gap-4 md:grid-cols-3">
          {[
            ['how1Title', 'how1Text'],
            ['how2Title', 'how2Text'],
            ['how3Title', 'how3Text'],
          ].map(([titleKey, textKey], index) => {
            const Icon = HOW_ICONS[index]

            return (
              <div key={titleKey} className="surface-card p-5">
                <div className="flex items-center gap-3">
                  <span className="flex size-10 items-center justify-center rounded-xl bg-brand-100 text-brand-800">
                    <Icon className="size-5" />
                  </span>
                  <span className="text-xs font-bold text-stone-500">
                    0{index + 1}
                  </span>
                </div>
                <h3 className="mt-4 text-base font-bold text-stone-900">
                  {t(`home.${titleKey}`)}
                </h3>
                <p className="mt-1.5 text-sm leading-relaxed text-stone-600">
                  {t(`home.${textKey}`)}
                </p>
              </div>
            )
          })}
        </div>
      </section>

      {faqs.length > 0 && (
        <section className="mx-auto max-w-3xl px-4 pt-16 sm:px-6">
          <SectionHeading title={t('home.faqTitle')} />
          <div className="space-y-2.5">
            {faqs.map((faq) => (
              <details
                key={faq.question}
                className="surface-card group overflow-hidden p-0"
              >
                <summary className="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-sm font-semibold text-stone-900 marker:hidden">
                  {faq.question}
                  <span className="text-brand-700 transition group-open:rotate-45">
                    +
                  </span>
                </summary>
                <p className="border-t border-stone-100 px-5 py-4 text-sm leading-relaxed text-stone-600">
                  {faq.answer}
                </p>
              </details>
            ))}
          </div>
        </section>
      )}

      <section className="mx-auto max-w-6xl px-4 pt-16 sm:px-6">
        <div className="relative overflow-hidden rounded-3xl bg-brand-800 px-6 py-12 text-center text-white shadow-lg sm:px-12">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-brand-600/40 blur-2xl"
          />
          <h2 className="relative text-2xl font-extrabold text-white sm:text-3xl">
            {t('home.ctaTitle')}
          </h2>
          <p className="relative mx-auto mt-2 max-w-xl text-sm text-brand-100">
            {t('home.ctaText')}
          </p>
          <div className="relative mt-6 flex flex-wrap justify-center gap-3">
            <Button as={Link} to="/crop-doctor" variant="harvest" size="lg">
              <Sparkles className="size-5" />
              {t('home.heroCta')}
            </Button>
            <Button
              as={Link}
              to="/marketplace"
              size="lg"
              className="border border-white/30 bg-white/10 text-white hover:bg-white/20"
            >
              <Search className="size-5" />
              {t('home.heroSecondary')}
            </Button>
          </div>
        </div>
      </section>
    </>
  )
}
