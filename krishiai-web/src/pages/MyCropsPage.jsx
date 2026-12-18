import { CalendarDays, Ruler, Sprout } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../components/Seo'
import { Badge, Button, EmptyState, Spinner } from '../components/ui'
import { api } from '../lib/api'
import { useApi } from '../hooks/useApi'
import { formatDate, formatNumber } from '../lib/format'

export default function MyCropsPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'

  const { data, loading, error } = useApi('my-crops', async (signal) => {
    const { data: payload } = await api.get('/my-crops', { signal })

    return payload.data ?? []
  })

  const crops = data ?? []

  return (
    <>
      <Seo title={t('myCrops.title')} noIndex />

      <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <h1 className="text-2xl font-extrabold text-stone-900">{t('myCrops.title')}</h1>
        <p className="mt-1 text-sm text-stone-500">{t('myCrops.subtitle')}</p>

        {loading ? (
          <Spinner className="py-20" />
        ) : error ? (
          <div className="surface-card mt-5 p-8 text-center text-sm text-red-700">
            {error}
          </div>
        ) : crops.length === 0 ? (
          <div className="mt-5">
            <EmptyState
              icon={Sprout}
              title={t('myCrops.empty')}
              text={t('myCrops.emptyHint')}
              action={
                <Button as={Link} to="/crop-doctor">
                  {t('home.heroCta')}
                </Button>
              }
            />
          </div>
        ) : (
          <div className="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
            {crops.map((crop) => (
              <div key={crop.id} className="surface-card p-4">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <h2 className="text-sm font-bold text-stone-900">
                      {crop.crop_name}
                    </h2>
                    {crop.variety && (
                      <p className="text-xs text-stone-500">{crop.variety}</p>
                    )}
                  </div>
                  <Badge tone={crop.status === 'active' ? 'brand' : 'stone'}>
                    {crop.status === 'active' ? t('myCrops.active') : t('myCrops.harvested')}
                  </Badge>
                </div>

                <div className="mt-3 space-y-1.5 text-xs text-stone-600">
                  {crop.land_area !== null && (
                    <p className="flex items-center gap-1.5">
                      <Ruler className="size-3.5 text-stone-400" />
                      {t('myCrops.area')}: {formatNumber(crop.land_area, language)}
                    </p>
                  )}
                  {crop.planting_date && (
                    <p className="flex items-center gap-1.5">
                      <CalendarDays className="size-3.5 text-stone-400" />
                      {t('myCrops.plantingDate')}:{' '}
                      {formatDate(crop.planting_date, language)}
                    </p>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </>
  )
}
