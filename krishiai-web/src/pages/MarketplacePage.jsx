import { ChevronDown, MapPin, RotateCcw, Search, SlidersHorizontal, Store } from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useSearchParams } from 'react-router-dom'
import ListingCard from '../components/ListingCard'
import LocationPicker from '../components/LocationPicker'
import Seo from '../components/Seo'
import { Button, EmptyState, Input, Pagination, Select, Spinner, Toggle } from '../components/ui'
import { useApi, useSearchParamInput } from '../hooks/useApi'
import { useCategories } from '../contexts/categories-context'
import { cleanParams } from '../lib/format'
import { categoryLabel } from '../lib/categories'
import { LISTINGS_PER_PAGE } from '../lib/constants'
import { api } from '../lib/api'

export default function MarketplacePage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const { categories } = useCategories()
  const [searchParams, setSearchParams] = useSearchParams()
  const [filtersOpen, setFiltersOpen] = useState(false)

  const currentSearch = searchParams.get('search') ?? ''
  const category = searchParams.get('category') ?? ''
  const featured = searchParams.get('featured') === '1'
  const village = searchParams.get('village') ?? ''
  const [searchInput, setSearchInput] = useSearchParamInput(currentSearch)

  const location = {
    divisionId: searchParams.get('division_id') ?? '',
    districtId: searchParams.get('district_id') ?? '',
    upazilaId: searchParams.get('upazila_id') ?? '',
    unionId: searchParams.get('union_id') ?? '',
  }

  const updateParams = useCallback(
    (patch) => {
      const next = new URLSearchParams(searchParams)

      Object.entries(patch).forEach(([key, value]) => {
        if (value === '' || value === null || value === undefined || value === false) {
          next.delete(key)
        } else {
          next.set(key, value === true ? '1' : String(value))
        }
      })

      if (!('page' in patch)) {
        next.delete('page')
      }

      setSearchParams(next, { replace: true })
    },
    [searchParams, setSearchParams],
  )

  useEffect(() => {
    const handle = window.setTimeout(() => {
      if (searchInput.trim() !== currentSearch) {
        updateParams({ search: searchInput.trim() })
      }
    }, 450)

    return () => window.clearTimeout(handle)
  }, [searchInput, currentSearch, updateParams])

  const { data, loading, error } = useApi(
    `listings|${searchParams.toString()}`,
    async (signal) => {
      const params = Object.fromEntries(searchParams.entries())
      const { data: payload } = await api.get('/listings', {
        params: cleanParams({ ...params, per_page: LISTINGS_PER_PAGE }),
        signal,
      })

      return { listings: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const listings = data?.listings ?? []
  const meta = data?.meta ?? null

  const resetFilters = () => {
    setSearchInput('')
    setSearchParams(new URLSearchParams(), { replace: true })
  }

  const hasFilters =
    Boolean(currentSearch) ||
    Boolean(category) ||
    featured ||
    Boolean(village) ||
    Object.values(location).some(Boolean)

  const activeFilterCount = [
    currentSearch,
    category,
    featured,
    village,
    ...Object.values(location),
  ].filter(Boolean).length

  return (
    <>
      <Seo title={t('marketplace.title')} description={t('marketplace.subtitle')} />

      <div className="border-b border-stone-200 bg-gradient-to-b from-brand-50 to-stone-50">
        <div className="mx-auto max-w-6xl px-4 py-10 sm:px-6">
          <div className="flex items-center gap-2 text-xs font-bold tracking-widest text-brand-700 uppercase">
            <Store className="size-4" />
            Digital Haat
          </div>
          <h1 className="mt-2 text-2xl font-extrabold text-stone-900 sm:text-3xl">
            {t('marketplace.title')}
          </h1>
          <p className="mt-1 max-w-2xl text-sm text-stone-600">
            {t('marketplace.subtitle')}
          </p>
        </div>
      </div>

      <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div className="surface-card p-4 sm:p-5">
          <div className="hidden items-center gap-2 text-sm font-bold text-stone-800 md:flex">
            <SlidersHorizontal className="size-4 text-brand-700" />
            {t('marketplace.filters')}
          </div>

          <div className="mt-3 grid gap-3 md:mt-4 md:grid-cols-2 lg:grid-cols-4">
            <div className="relative md:col-span-2">
              <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
              <Input
                value={searchInput}
                onChange={(event) => setSearchInput(event.target.value)}
                placeholder={t('marketplace.searchPlaceholder')}
                className="pl-9"
                aria-label={t('common.search')}
              />
            </div>

            <button
              type="button"
              onClick={() => setFiltersOpen((open) => !open)}
              aria-expanded={filtersOpen}
              aria-controls="marketplace-filters"
              className="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm font-bold text-stone-800 md:hidden"
            >
              <span className="flex items-center gap-2">
                <SlidersHorizontal className="size-4 text-brand-700" />
                {t('marketplace.filters')}
                {activeFilterCount > 0 && (
                  <span className="flex size-5 items-center justify-center rounded-full bg-brand-700 text-[11px] font-bold text-white">
                    {activeFilterCount}
                  </span>
                )}
              </span>
              <ChevronDown
                className={`size-4 text-stone-500 transition ${filtersOpen ? 'rotate-180' : ''}`}
              />
            </button>

            <div
              id="marketplace-filters"
              className={`${filtersOpen ? 'grid' : 'hidden'} gap-3 md:contents`}
            >
              <Select
                value={category}
                onChange={(event) => updateParams({ category: event.target.value })}
                aria-label={t('marketplace.category')}
              >
                <option value="">{t('marketplace.category')}: {t('common.all')}</option>
                {categories.map((item) => (
                  <option key={item.slug} value={item.slug}>
                    {categoryLabel(categories, item.slug, language, t)}
                  </option>
                ))}
              </Select>

              <div className="flex items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2">
                <Toggle
                  checked={featured}
                  onChange={(checked) => updateParams({ featured: checked })}
                  label={t('marketplace.featuredOnly')}
                />
              </div>

              <div className="border-t border-stone-100 pt-4 md:col-span-2 lg:col-span-4">
                <p className="mb-2 flex items-center gap-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">
                  <MapPin className="size-3.5" />
                  {t('marketplace.location')}
                </p>
                <LocationPicker
                  value={location}
                  idPrefix="market"
                  onChange={(next) =>
                    updateParams({
                      division_id: next.divisionId,
                      district_id: next.districtId,
                      upazila_id: next.upazilaId,
                      union_id: next.unionId,
                    })
                  }
                />

                <div className="mt-3 grid gap-3 sm:grid-cols-[1fr_auto]">
                  <Input
                    value={village}
                    onChange={(event) => updateParams({ village: event.target.value })}
                    placeholder={t('marketplace.villagePlaceholder')}
                    aria-label={t('marketplace.village')}
                  />
                  <Button variant="secondary" onClick={resetFilters} disabled={!hasFilters}>
                    <RotateCcw className="size-4" />
                    {t('common.reset')}
                  </Button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div className="mt-6 flex items-center justify-between gap-3">
          <p className="text-sm font-medium text-stone-600">
            {meta ? t('marketplace.results', { count: meta.total }) : '\u00a0'}
          </p>
          <span className="inline-flex items-center gap-1 text-xs text-stone-400">
            <MapPin className="size-3.5" />
            {t('marketplace.sort')}
          </span>
        </div>

        {loading ? (
          <Spinner className="py-20" />
        ) : error ? (
          <div className="surface-card mt-4 p-8 text-center">
            <p className="text-sm font-medium text-red-700">{error}</p>
            <Button variant="secondary" className="mt-4" onClick={resetFilters}>
              {t('common.retry')}
            </Button>
          </div>
        ) : listings.length === 0 ? (
          <div className="mt-4">
            <EmptyState
              icon={Store}
              title={t('marketplace.emptyTitle')}
              text={t('marketplace.emptyText')}
              action={
                hasFilters && (
                  <Button variant="secondary" onClick={resetFilters}>
                    {t('common.reset')}
                  </Button>
                )
              }
            />
          </div>
        ) : (
          <>
            <div className="mt-4 grid grid-cols-1 gap-4 min-[360px]:grid-cols-2 lg:grid-cols-4">
              {listings.map((listing) => (
                <ListingCard key={listing.id} listing={listing} />
              ))}
            </div>

            <Pagination
              meta={meta}
              onPageChange={(page) => {
                updateParams({ page })
                window.scrollTo({ top: 0, behavior: 'smooth' })
              }}
            />
          </>
        )}
      </div>
    </>
  )
}
