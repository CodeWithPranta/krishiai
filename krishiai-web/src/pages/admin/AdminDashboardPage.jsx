import { ArrowRight, BadgeCheck, Database, Leaf, MessageSquare, Package, Pill, Sparkles, TrendingUp, Users } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../../components/Seo'
import { Spinner, StatCard } from '../../components/ui'
import { api, apiError } from '../../lib/api'
import { formatNumber } from '../../lib/format'

export default function AdminDashboardPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const [stats, setStats] = useState(null)
  const [error, setError] = useState(null)

  useEffect(() => {
    const controller = new AbortController()

    api
      .get('/admin/stats', { signal: controller.signal })
      .then(({ data }) => setStats(data.data))
      .catch((requestError) => {
        if (requestError.code !== 'ERR_CANCELED') {
          setError(apiError(requestError))
        }
      })

    return () => controller.abort()
  }, [])

  if (error) {
    return <div className="surface-card p-8 text-sm text-red-700">{error}</div>
  }

  if (!stats) {
    return <Spinner className="py-20" />
  }

  const cards = [
    { key: 'statUsers', value: stats.users, icon: Users, tone: 'brand' },
    { key: 'statVerifiedSellers', value: stats.verified_sellers, icon: BadgeCheck, tone: 'brand' },
    { key: 'statListings', value: stats.listings, icon: Package, tone: 'sky' },
    { key: 'statActiveListings', value: stats.active_listings, icon: TrendingUp, tone: 'brand' },
    { key: 'statPendingListings', value: stats.pending_listings, icon: Package, tone: 'amber' },
    { key: 'statMedicines', value: stats.medicines, icon: Pill, tone: 'amber' },
    { key: 'statChatSessions', value: stats.chat_sessions, icon: MessageSquare, tone: 'sky' },
    { key: 'statAiMessages', value: stats.ai_messages, icon: Sparkles, tone: 'brand' },
    { key: 'statOrganicFallback', value: stats.organic_fallback_answers, icon: Leaf, tone: 'brand' },
    { key: 'statCacheEntries', value: stats.cache_entries, icon: Database, tone: 'stone' },
    { key: 'statCacheHits', value: stats.cache_hits, icon: TrendingUp, tone: 'amber' },
  ]

  return (
    <>
      <Seo title={t('admin.dashboardTitle')} noIndex />

      <div>
        <h2 className="text-lg font-bold text-stone-900">{t('admin.dashboardTitle')}</h2>
        <p className="mt-1 text-sm text-stone-500">{t('admin.dashboardSubtitle')}</p>
      </div>

      <div className="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {cards.map(({ key, value, icon, tone }) => (
          <StatCard
            key={key}
            label={t(`admin.${key}`)}
            value={formatNumber(value, language)}
            icon={icon}
            tone={tone}
          />
        ))}
      </div>

      <div className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4">
        <div className="text-xs leading-relaxed text-brand-900">
          <p className="font-bold">{t('admin.aiCachesTitle')}</p>
          <p className="mt-0.5 max-w-2xl">{t('admin.cacheNote')}</p>
        </div>
        <Link
          to="/admin/ai-caches"
          className="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-xs font-semibold text-brand-800 ring-1 ring-brand-200 transition hover:bg-brand-100"
        >
          {t('admin.nav.aiCaches')}
          <ArrowRight className="size-3.5" />
        </Link>
      </div>
    </>
  )
}
