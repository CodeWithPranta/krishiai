import { Pencil, Search, Star, Trash2, Check, X } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  Input,
  Modal,
  Pagination,
  Select,
  Spinner,
} from '../../components/ui'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'
import { useApi } from '../../hooks/useApi'
import { categoryLabel } from '../../lib/categories'
import { LISTING_MODERATION, LISTING_STATUSES } from '../../lib/constants'
import {
  formatPrice,
  listingTitle,
  locationLabel,
} from '../../lib/format'

export default function AdminListingsPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [search, setSearch] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [category, setCategory] = useState('')
  const [status, setStatus] = useState('')
  const [moderation, setModeration] = useState('')
  const [featured, setFeatured] = useState('')
  const [page, setPage] = useState(1)

  const { data, loading, error, reload } = useApi(
    `admin-listings|${appliedSearch}|${category}|${status}|${moderation}|${featured}|${page}`,
    async (signal) => {
      const { data: payload } = await api.get('/admin/listings', {
        params: {
          per_page: 15,
          page,
          ...(appliedSearch ? { search: appliedSearch } : {}),
          ...(category ? { category } : {}),
          ...(status ? { status } : {}),
          ...(moderation ? { moderation } : {}),
          ...(featured !== '' ? { featured: featured === '1' ? 1 : 0 } : {}),
        },
        signal,
      })

      return { listings: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const { data: categoriesData } = useApi('admin-listing-categories', async (signal) => {
    const { data: payload } = await api.get('/admin/listing-categories', { signal })

    return payload.data ?? []
  })

  const listings = data?.listings ?? []
  const meta = data?.meta ?? null
  const categories = categoriesData ?? []
  const [busyId, setBusyId] = useState(null)
  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const toggleFeatured = async (listing) => {
    setBusyId(listing.id)

    try {
      await api.patch(`/admin/listings/${listing.id}/toggle-featured`)
      toast.success(t('common.updated'))
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const moderate = async (listing, moderationStatus) => {
    setBusyId(listing.id)

    try {
      await api.patch(`/admin/listings/${listing.id}/moderation`, {
        moderation_status: moderationStatus,
      })
      toast.success(t('common.updated'))
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const handleDelete = async () => {
    setDeleting(true)

    try {
      await api.delete(`/admin/listings/${pendingDelete.id}`)
      toast.success(t('common.deleted'))
      setPendingDelete(null)
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setDeleting(false)
    }
  }

  return (
    <>
      <Seo title={t('admin.listingsTitle')} noIndex />

      <div>
        <h2 className="text-lg font-bold text-stone-900">{t('admin.listingsTitle')}</h2>
        <p className="mt-1 text-sm text-stone-500">{t('admin.listingsSubtitle')}</p>
      </div>

      <form
        onSubmit={(event) => {
          event.preventDefault()
          setAppliedSearch(search.trim())
          setPage(1)
        }}
        className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-[1fr_170px_140px_150px_150px_auto]"
      >
        <div className="relative">
          <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-stone-400" />
          <Input
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder={t('admin.searchPlaceholder')}
            className="pl-9"
          />
        </div>

        <Select
          value={category}
          onChange={(event) => {
            setCategory(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('marketplace.category')}: {t('common.all')}
          </option>
          {categories.map((item) => (
            <option key={item.slug} value={item.slug}>
              {categoryLabel(categories, item.slug, language, t)}
            </option>
          ))}
        </Select>

        <Select
          value={status}
          onChange={(event) => {
            setStatus(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('myListings.status')}: {t('common.all')}
          </option>
          {LISTING_STATUSES.map((value) => (
            <option key={value} value={value}>
              {t(`marketplace.${value}`)}
            </option>
          ))}
        </Select>

        <Select
          value={moderation}
          onChange={(event) => {
            setModeration(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('moderation.label')}: {t('common.all')}
          </option>
          {LISTING_MODERATION.map((value) => (
            <option key={value} value={value}>
              {t(`moderation.${value}`)}
            </option>
          ))}
        </Select>

        <Select
          value={featured}
          onChange={(event) => {
            setFeatured(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('admin.featured')}: {t('common.all')}
          </option>
          <option value="1">{t('admin.featuredOnly')}</option>
          <option value="0">{t('admin.notFeatured')}</option>
        </Select>

        <Button type="submit" variant="secondary">
          {t('common.search')}
        </Button>
      </form>

      {loading ? (
        <Spinner className="py-16" />
      ) : error ? (
        <div className="surface-card mt-4 p-6 text-sm text-red-700">{error}</div>
      ) : (
        <>
          <div className="mt-4 space-y-3 lg:hidden">
            {listings.map((listing) => (
              <div key={listing.id} className="surface-card p-3">
                <div className="flex items-start gap-3">
                  <div className="size-16 shrink-0 overflow-hidden rounded-xl bg-stone-100">
                    {listing.images?.[0] ? (
                      <img
                        src={listing.images[0]}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                      />
                    ) : (
                      <div className="flex size-full items-center justify-center text-xl">
                        📦
                      </div>
                    )}
                  </div>

                  <div className="min-w-0 flex-1">
                    <Link
                      to={`/listings/${listing.slug || listing.id}`}
                      className="line-clamp-2 text-sm font-semibold text-stone-900 hover:text-brand-700"
                    >
                      {listingTitle(listing, language)}
                    </Link>
                    <p className="mt-0.5 line-clamp-1 text-[11px] text-stone-500">
                      {locationLabel(listing.location, language)}
                    </p>
                    <p className="mt-1 text-sm font-semibold text-stone-800">
                      {formatPrice(listing.expected_price, language)}
                      <span className="text-xs font-normal text-stone-500">
                        {' '}
                        / {t(`units.${listing.unit}`)}
                      </span>
                    </p>
                  </div>
                </div>

                <div className="mt-2.5 flex flex-wrap items-center gap-1.5">
                  <Badge tone={listing.status === 'sold' ? 'red' : 'brand'}>
                    {t(`marketplace.${listing.status}`)}
                  </Badge>
                  <Badge
                    tone={
                      listing.moderation_status === 'approved'
                        ? 'brand'
                        : listing.moderation_status === 'rejected'
                          ? 'red'
                          : 'amber'
                    }
                  >
                    {t(`moderation.${listing.moderation_status}`)}
                  </Badge>
                  <button
                    type="button"
                    onClick={() => toggleFeatured(listing)}
                    disabled={busyId === listing.id}
                    className={`inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold transition ${
                      listing.is_featured
                        ? 'bg-harvest-100 text-harvest-600'
                        : 'bg-stone-100 text-stone-500 hover:bg-stone-200'
                    }`}
                  >
                    <Star
                      className={`size-3.5 ${listing.is_featured ? 'fill-current' : ''}`}
                    />
                    {t('admin.featured')}:{' '}
                    {listing.is_featured ? t('common.yes') : t('common.no')}
                  </button>
                </div>

                <div className="mt-2.5 rounded-xl bg-stone-50 px-3 py-2 text-xs text-stone-600">
                  <p className="font-medium text-stone-800">
                    {listing.seller?.name ?? '—'}
                  </p>
                  <p dir="ltr">{listing.contact_phone}</p>
                </div>

                <div className="mt-2.5 flex flex-wrap gap-1.5">
                  {listing.moderation_status !== 'approved' && (
                    <Button
                      variant="secondary"
                      size="sm"
                      disabled={busyId === listing.id}
                      onClick={() => moderate(listing, 'approved')}
                    >
                      <Check className="size-4" />
                      {t('moderation.approve')}
                    </Button>
                  )}
                  {listing.moderation_status !== 'rejected' && (
                    <Button
                      variant="secondary"
                      size="sm"
                      className="text-amber-700"
                      disabled={busyId === listing.id}
                      onClick={() => moderate(listing, 'rejected')}
                    >
                      <X className="size-4" />
                      {t('moderation.reject')}
                    </Button>
                  )}
                  <Button
                    as={Link}
                    to={`/listings/${listing.slug || listing.id}/edit`}
                    variant="ghost"
                    size="sm"
                  >
                    <Pencil className="size-4" />
                    {t('common.edit')}
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    className="text-red-600 hover:bg-red-50"
                    onClick={() => setPendingDelete(listing)}
                  >
                    <Trash2 className="size-4" />
                    {t('common.delete')}
                  </Button>
                </div>
              </div>
            ))}

            {listings.length === 0 && (
              <div className="surface-card p-8 text-center text-sm text-stone-500">
                {t('common.noResults')}
              </div>
            )}

            <Pagination meta={meta} onPageChange={setPage} />
          </div>

          <div className="mt-4 hidden overflow-hidden rounded-2xl border border-stone-200 bg-white lg:block">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[960px] text-left text-sm">
              <thead className="border-b border-stone-200 bg-stone-50 text-[11px] font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                  <th className="px-4 py-3">{t('admin.listing')}</th>
                  <th className="px-4 py-3">{t('admin.seller')}</th>
                  <th className="px-4 py-3">{t('marketplace.price')}</th>
                  <th className="px-4 py-3">{t('myListings.status')}</th>
                  <th className="px-4 py-3">{t('moderation.label')}</th>
                  <th className="px-4 py-3">{t('admin.featured')}</th>
                  <th className="px-4 py-3 text-right">{t('common.edit')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {listings.map((listing) => (
                  <tr key={listing.id} className="align-top hover:bg-stone-50/60">
                    <td className="px-4 py-3">
                      <div className="flex items-start gap-2.5">
                        <div className="size-11 shrink-0 overflow-hidden rounded-lg bg-stone-100">
                          {listing.images?.[0] ? (
                            <img
                              src={listing.images[0]}
                              alt=""
                              loading="lazy"
                              className="size-full object-cover"
                            />
                          ) : (
                            <div className="flex size-full items-center justify-center text-lg">
                              📦
                            </div>
                          )}
                        </div>
                        <div className="min-w-0">
                          <Link
                            to={`/listings/${listing.slug || listing.id}`}
                            className="line-clamp-1 max-w-56 font-semibold text-stone-900 hover:text-brand-700"
                          >
                            {listingTitle(listing, language)}
                          </Link>
                          <p className="line-clamp-1 max-w-56 text-[11px] text-stone-500">
                            {locationLabel(listing.location, language)}
                          </p>
                        </div>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-xs text-stone-600">
                      <p className="font-medium text-stone-800">
                        {listing.seller?.name ?? '—'}
                      </p>
                      <p>{listing.contact_phone}</p>
                    </td>
                    <td className="px-4 py-3 text-xs font-semibold text-stone-800">
                      {formatPrice(listing.expected_price, language)}
                      <span className="font-normal text-stone-500">
                        {' '}
                        / {t(`units.${listing.unit}`)}
                      </span>
                    </td>
                    <td className="px-4 py-3">
                      <Badge tone={listing.status === 'sold' ? 'red' : 'brand'}>
                        {t(`marketplace.${listing.status}`)}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <Badge
                        tone={
                          listing.moderation_status === 'approved'
                            ? 'brand'
                            : listing.moderation_status === 'rejected'
                              ? 'red'
                              : 'amber'
                        }
                      >
                        {t(`moderation.${listing.moderation_status}`)}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <button
                        type="button"
                        onClick={() => toggleFeatured(listing)}
                        disabled={busyId === listing.id}
                        className={`inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold transition ${
                          listing.is_featured
                            ? 'bg-harvest-100 text-harvest-600'
                            : 'bg-stone-100 text-stone-500 hover:bg-stone-200'
                        }`}
                      >
                        <Star
                          className={`size-3.5 ${listing.is_featured ? 'fill-current' : ''}`}
                        />
                        {listing.is_featured ? t('common.yes') : t('common.no')}
                      </button>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end gap-1">
                        {listing.moderation_status !== 'approved' && (
                          <Button
                            variant="ghost"
                            size="sm"
                            className="text-brand-700 hover:bg-brand-50"
                            disabled={busyId === listing.id}
                            onClick={() => moderate(listing, 'approved')}
                            aria-label={`${t('moderation.approve')}: ${listingTitle(listing, language)}`}
                            title={t('moderation.approve')}
                          >
                            <Check className="size-4" />
                          </Button>
                        )}
                        {listing.moderation_status !== 'rejected' && (
                          <Button
                            variant="ghost"
                            size="sm"
                            className="text-amber-600 hover:bg-amber-50"
                            disabled={busyId === listing.id}
                            onClick={() => moderate(listing, 'rejected')}
                            aria-label={`${t('moderation.reject')}: ${listingTitle(listing, language)}`}
                            title={t('moderation.reject')}
                          >
                            <X className="size-4" />
                          </Button>
                        )}
                        <Button
                          as={Link}
                          to={`/listings/${listing.slug || listing.id}/edit`}
                          variant="ghost"
                          size="sm"
                          aria-label={`${t('common.edit')}: ${listingTitle(listing, language)}`}
                          title={t('common.edit')}
                        >
                          <Pencil className="size-4" />
                        </Button>
                        <Button
                          variant="ghost"
                          size="sm"
                          className="text-red-600 hover:bg-red-50"
                          onClick={() => setPendingDelete(listing)}
                          aria-label={`${t('common.delete')}: ${listingTitle(listing, language)}`}
                          title={t('common.delete')}
                        >
                          <Trash2 className="size-4" />
                        </Button>
                      </div>
                    </td>
                  </tr>
                ))}
                {listings.length === 0 && (
                  <tr>
                    <td colSpan={7} className="px-4 py-10 text-center text-sm text-stone-500">
                      {t('common.noResults')}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

            <div className="border-t border-stone-100 px-4 py-2">
              <Pagination meta={meta} onPageChange={setPage} />
            </div>
          </div>
        </>
      )}

      <Modal
        open={Boolean(pendingDelete)}
        onClose={() => setPendingDelete(null)}
        title={t('admin.confirmDelete')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setPendingDelete(null)}>
              {t('common.cancel')}
            </Button>
            <Button variant="danger" loading={deleting} onClick={handleDelete}>
              {t('common.delete')}
            </Button>
          </>
        }
      >
        <p className="text-sm text-stone-600">
          {pendingDelete && listingTitle(pendingDelete, language)}
        </p>
      </Modal>
    </>
  )
}
