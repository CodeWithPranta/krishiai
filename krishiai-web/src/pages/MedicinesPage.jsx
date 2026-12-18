import { Leaf, Search, Sprout, Star } from 'lucide-react'
import { useCallback, useEffect } from 'react'
import { useTranslation } from 'react-i18next'
import { useSearchParams } from 'react-router-dom'
import MedicineCard from '../components/MedicineCard'
import Seo from '../components/Seo'
import {
  Button,
  EmptyState,
  Input,
  Pagination,
  Select,
  Spinner,
  Toggle,
} from '../components/ui'
import { useApi, useSearchParamInput } from '../hooks/useApi'
import { api } from '../lib/api'
import { MEDICINE_CATEGORIES } from '../lib/constants'
import { cleanParams } from '../lib/format'

export default function MedicinesPage() {
  const { t } = useTranslation()
  const [searchParams, setSearchParams] = useSearchParams()

  const currentSearch = searchParams.get('search') ?? ''
  const category = searchParams.get('category') ?? ''
  const organic = searchParams.get('is_organic') === '1'
  const featured = searchParams.get('is_featured') === '1'
  const [searchInput, setSearchInput] = useSearchParamInput(currentSearch)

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
    `medicines|${searchParams.toString()}`,
    async (signal) => {
      const params = Object.fromEntries(searchParams.entries())
      const { data: payload } = await api.get('/medicines', {
        params: cleanParams({ ...params, per_page: 12 }),
        signal,
      })

      return { medicines: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const medicines = data?.medicines ?? []
  const meta = data?.meta ?? null

  const hasFilters = Boolean(currentSearch) || Boolean(category) || organic || featured

  const reset = () => {
    setSearchInput('')
    setSearchParams(new URLSearchParams(), { replace: true })
  }

  return (
    <>
      <Seo title={t('medicines.title')} description={t('medicines.subtitle')} />

      <div className="border-b border-stone-200 bg-gradient-to-b from-brand-50 to-stone-50">
        <div className="mx-auto max-w-6xl px-4 py-10 sm:px-6">
          <div className="flex items-center gap-2 text-xs font-bold tracking-widest text-brand-700 uppercase">
            <Sprout className="size-4" />
            {t('nav.medicines')}
          </div>
          <h1 className="mt-2 text-2xl font-extrabold text-stone-900 sm:text-3xl">
            {t('medicines.title')}
          </h1>
          <p className="mt-1 max-w-2xl text-sm text-stone-600">{t('medicines.subtitle')}</p>
        </div>
      </div>

      <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div className="surface-card grid items-start gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
          <div className="relative sm:col-span-2">
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
            <Input
              value={searchInput}
              onChange={(event) => setSearchInput(event.target.value)}
              placeholder={t('medicines.searchPlaceholder')}
              className="pl-9"
              aria-label={t('common.search')}
            />
          </div>

          <Select
            value={category}
            onChange={(event) => updateParams({ category: event.target.value })}
            aria-label={t('marketplace.category')}
          >
            <option value="">
              {t('marketplace.category')}: {t('common.all')}
            </option>
            {MEDICINE_CATEGORIES.map((value) => (
              <option key={value} value={value}>
                {t(`medicineCategories.${value}`)}
              </option>
            ))}
          </Select>

          <div className="flex flex-wrap items-center gap-4 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2">
            <Toggle
              checked={organic}
              onChange={(checked) => updateParams({ is_organic: checked })}
              label={t('medicines.organicOnly')}
            />
            <Toggle
              checked={featured}
              onChange={(checked) => updateParams({ is_featured: checked })}
              label={t('medicines.featuredOnly')}
            />
          </div>
        </div>

        <div className="mt-6 flex items-center justify-between">
          <p className="text-sm font-medium text-stone-600">
            {meta ? t('marketplace.results', { count: meta.total }) : '\u00a0'}
          </p>
          {hasFilters && (
            <Button variant="ghost" size="sm" onClick={reset}>
              {t('common.reset')}
            </Button>
          )}
        </div>

        {loading ? (
          <Spinner className="py-20" />
        ) : error ? (
          <div className="surface-card mt-4 p-8 text-center">
            <p className="text-sm font-medium text-red-700">{error}</p>
            <Button variant="secondary" className="mt-4" onClick={reset}>
              {t('common.retry')}
            </Button>
          </div>
        ) : medicines.length === 0 ? (
          <div className="mt-4">
            <EmptyState
              icon={Leaf}
              title={t('medicines.noResults')}
              text={t('common.noResults')}
              action={
                hasFilters && (
                  <Button variant="secondary" onClick={reset}>
                    {t('common.reset')}
                  </Button>
                )
              }
            />
          </div>
        ) : (
          <>
            <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {medicines.map((medicine) => (
                <MedicineCard key={medicine.id} medicine={medicine} />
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

        <p className="mt-8 flex items-start gap-2 rounded-xl border border-harvest-400/40 bg-harvest-100/50 px-4 py-3 text-xs leading-relaxed text-stone-700">
          <Star className="mt-0.5 size-4 shrink-0 text-harvest-600" />
          {t('chat.disclaimer')}
        </p>
      </div>
    </>
  )
}
