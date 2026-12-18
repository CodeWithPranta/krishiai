import { Eye, MapPin, Star } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { useCategories } from '../contexts/categories-context'
import { categoryEmoji, categoryLabel } from '../lib/categories'
import {
  formatNumber,
  formatPrice,
  listingTitle,
  locationLabel,
} from '../lib/format'
import { Badge } from './ui'

export default function ListingCard({ listing }) {
  const { t, i18n } = useTranslation()
  const { categories } = useCategories()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const title = listingTitle(listing, language)
  const cover = listing.images?.[0]
  const label = categoryLabel(categories, listing.category, language, t)

  return (
    <Link
      to={`/listings/${listing.slug || listing.id}`}
      className="group surface-card flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md"
    >
      <div className="relative aspect-[4/3] overflow-hidden bg-stone-100">
        {cover ? (
          <img
            src={cover}
            alt={title}
            loading="lazy"
            className="size-full object-cover transition duration-300 group-hover:scale-[1.03]"
          />
        ) : (
          <div className="flex size-full items-center justify-center text-5xl opacity-60">
            {categoryEmoji(categories, listing.category)}
          </div>
        )}

        <div className="absolute inset-x-0 top-0 flex items-start justify-between p-2.5">
          {listing.is_featured ? (
            <Badge tone="amber">
              <Star className="size-3 fill-current" />
              {t('admin.featured')}
            </Badge>
          ) : (
            <span />
          )}
          {listing.status === 'sold' && (
            <Badge tone="red">{t('marketplace.sold')}</Badge>
          )}
        </div>
      </div>

      <div className="flex flex-1 flex-col gap-2 p-3.5">
        <span className="text-[11px] font-semibold tracking-wide text-brand-700 uppercase">
          {label}
        </span>
        <h3 className="line-clamp-2 text-sm leading-snug font-semibold text-stone-900">
          {title}
        </h3>

        <div className="mt-auto flex flex-wrap items-end justify-between gap-x-2 gap-y-0.5 pt-1">
          <p className="text-sm font-bold whitespace-nowrap text-stone-900 sm:text-base">
            {formatPrice(listing.expected_price, language)}
            <span className="ml-1 text-xs font-medium text-stone-500">
              / {t(`units.${listing.unit}`)}
            </span>
          </p>
          <span className="inline-flex items-center gap-1 text-xs text-stone-400">
            <Eye className="size-3.5" />
            {formatNumber(listing.views_count, language)}
          </span>
        </div>

        {listing.is_negotiable && (
          <span className="text-[11px] font-medium text-harvest-600">
            {t('marketplace.negotiable')}
          </span>
        )}

        <p className="flex items-start gap-1 text-xs text-stone-500">
          <MapPin className="mt-0.5 size-3.5 shrink-0" />
          <span className="line-clamp-1">
            {locationLabel(listing.location, language)}
          </span>
        </p>
      </div>
    </Link>
  )
}
