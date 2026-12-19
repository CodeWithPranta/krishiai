import { ArrowRight, Building2, Leaf, Star } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { MEDICINE_CATEGORIES } from '../lib/constants'
import { Badge } from './ui'

export default function MedicineCard({ medicine }) {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const isSeed = medicine.category === 'seed'
  const dosage =
    language === 'bn'
      ? medicine.dosage_bn || medicine.dosage_en
      : medicine.dosage_en || medicine.dosage_bn
  const features =
    language === 'bn'
      ? medicine.features_bn || medicine.features_en
      : medicine.features_en || medicine.features_bn
  const categoryLabel = MEDICINE_CATEGORIES.includes(medicine.category)
    ? t(`medicineCategories.${medicine.category}`)
    : medicine.category

  return (
    <Link
      to={`/medicines/${medicine.slug || medicine.id}`}
      className="surface-card group flex flex-col gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-md"
    >
      <div className="flex items-start justify-between gap-2">
        <div>
          <h3 className="text-sm font-bold text-stone-900">{medicine.brand_name}</h3>
          <p className="mt-0.5 text-xs text-stone-500">{medicine.generic_name}</p>
        </div>
        <div className="flex shrink-0 flex-col items-end gap-1">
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
      </div>

      <p className="flex items-center gap-1.5 text-xs text-stone-500">
        <Building2 className="size-3.5" />
        {medicine.company_name}
      </p>

      {isSeed && medicine.variety && (
        <p className="text-xs text-stone-500">
          <span className="font-semibold text-stone-600">{t('medicines.variety')}:</span>{' '}
          {medicine.variety}
        </p>
      )}

      <div className="rounded-lg bg-stone-50 p-3">
        <p className="text-[11px] font-semibold tracking-wide text-stone-400 uppercase">
          {t(isSeed ? 'medicines.seedRate' : 'medicines.dosage')}
        </p>
        <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-700">
          {dosage}
        </p>
      </div>

      <div className="mt-auto flex items-center justify-between text-xs">
        <span className="line-clamp-1 text-stone-500">
          {isSeed ? features || medicine.target_crops : medicine.target_diseases}
        </span>
        <span className="inline-flex shrink-0 items-center gap-0.5 font-semibold text-brand-700">
          {t('common.viewAll')}
          <ArrowRight className="size-3.5 transition group-hover:translate-x-0.5" />
        </span>
      </div>
    </Link>
  )
}
