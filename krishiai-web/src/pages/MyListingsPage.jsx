import { Eye, Pencil, Package, Plus, RotateCcw, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useSearchParams } from 'react-router-dom'
import Seo from '../components/Seo'
import {
  Badge,
  Button,
  EmptyState,
  Modal,
  Pagination,
  Spinner,
} from '../components/ui'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import { useApi } from '../hooks/useApi'
import {
  formatDate,
  formatPrice,
  listingTitle,
  locationLabel,
} from '../lib/format'

const STATUS_TABS = ['all', 'available', 'sold']

export default function MyListingsPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()
  const [searchParams, setSearchParams] = useSearchParams()

  const status = searchParams.get('status') ?? 'all'
  const page = Number(searchParams.get('page') ?? 1)

  const { data, loading, error, reload } = useApi(
    `my-listings|${status}|${page}`,
    async (signal) => {
      const { data: payload } = await api.get('/my-listings', {
        params: {
          per_page: 12,
          page,
          ...(status !== 'all' ? { status } : {}),
        },
        signal,
      })

      return { listings: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const listings = data?.listings ?? []
  const meta = data?.meta ?? null

  const [busyId, setBusyId] = useState(null)
  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const switchStatus = (nextStatus) => {
    const params = new URLSearchParams()

    if (nextStatus !== 'all') {
      params.set('status', nextStatus)
    }

    setSearchParams(params, { replace: true })
  }

  const toggleStatus = async (listing) => {
    setBusyId(listing.id)

    try {
      const nextStatus = listing.status === 'available' ? 'sold' : 'available'
      await api.put(`/listings/${listing.id}`, { status: nextStatus })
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
      await api.delete(`/listings/${pendingDelete.id}`)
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
      <Seo title={t('myListings.title')} noIndex />

      <div className="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h1 className="text-2xl font-extrabold text-stone-900">
              {t('myListings.title')}
            </h1>
            <p className="mt-1 text-sm text-stone-500">{t('myListings.subtitle')}</p>
          </div>

          <Button as={Link} to="/listings/new">
            <Plus className="size-4" />
            {t('myListings.new')}
          </Button>
        </div>

        <div className="mt-5 inline-flex rounded-xl border border-stone-200 bg-white p-1">
          {STATUS_TABS.map((tab) => (
            <button
              key={tab}
              type="button"
              onClick={() => switchStatus(tab)}
              className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                status === tab
                  ? 'bg-brand-700 text-white'
                  : 'text-stone-600 hover:bg-stone-50'
              }`}
            >
              {tab === 'all' ? t('common.all') : t(`marketplace.${tab}`)}
            </button>
          ))}
        </div>

        {loading ? (
          <Spinner className="py-20" />
        ) : error ? (
          <div className="surface-card mt-5 p-8 text-center">
            <p className="text-sm font-medium text-red-700">{error}</p>
            <Button variant="secondary" className="mt-4" onClick={reload}>
              {t('common.retry')}
            </Button>
          </div>
        ) : listings.length === 0 ? (
          <div className="mt-5">
            <EmptyState
              icon={Package}
              title={t('myListings.empty')}
              action={
                <Button as={Link} to="/listings/new">
                  <Plus className="size-4" />
                  {t('myListings.emptyCta')}
                </Button>
              }
            />
          </div>
        ) : (
          <div className="mt-5 space-y-3">
            {listings.map((listing) => (
              <div
                key={listing.id}
                className="surface-card flex flex-col gap-3 p-3 sm:flex-row sm:items-center"
              >
                <div className="size-20 shrink-0 overflow-hidden rounded-xl bg-stone-100">
                  {listing.images?.[0] ? (
                    <img
                      src={listing.images[0]}
                      alt=""
                      className="size-full object-cover"
                    />
                  ) : (
                    <div className="flex size-full items-center justify-center text-2xl">
                      📦
                    </div>
                  )}
                </div>

                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <Badge tone={listing.status === 'sold' ? 'red' : 'brand'}>
                      {t(`marketplace.${listing.status}`)}
                    </Badge>
                    {listing.moderation_status &&
                      listing.moderation_status !== 'approved' && (
                        <Badge
                          tone={
                            listing.moderation_status === 'rejected'
                              ? 'red'
                              : 'amber'
                          }
                        >
                          {t(`moderation.${listing.moderation_status}`)}
                        </Badge>
                      )}
                    {listing.is_featured && (
                      <Badge tone="amber">{t('admin.featured')}</Badge>
                    )}
                  </div>
                  <p className="mt-1 line-clamp-1 text-sm font-bold text-stone-900">
                    {listingTitle(listing, language)}
                  </p>
                  <p className="text-xs text-stone-500">
                    {formatPrice(listing.expected_price, language)} /{' '}
                    {t(`units.${listing.unit}`)} ·{' '}
                    {locationLabel(listing.location, language)}
                  </p>
                  <p className="mt-0.5 flex flex-wrap gap-x-3 text-[11px] text-stone-400">
                    <span>{t('myListings.views', { count: listing.views_count })}</span>
                    <span>{formatDate(listing.created_at, language)}</span>
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-1.5">
                  <Button
                    as={Link}
                    to={`/listings/${listing.slug || listing.id}`}
                    variant="ghost"
                    size="sm"
                  >
                    <Eye className="size-4" />
                  </Button>
                  <Button
                    as={Link}
                    to={`/listings/${listing.slug || listing.id}/edit`}
                    variant="secondary"
                    size="sm"
                  >
                    <Pencil className="size-4" />
                  </Button>
                  <Button
                    variant="secondary"
                    size="sm"
                    loading={busyId === listing.id}
                    onClick={() => toggleStatus(listing)}
                  >
                    <RotateCcw className="size-4" />
                    {listing.status === 'available'
                      ? t('listingForm.markSold')
                      : t('listingForm.markAvailable')}
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => setPendingDelete(listing)}
                    className="text-red-600 hover:bg-red-50"
                  >
                    <Trash2 className="size-4" />
                  </Button>
                </div>
              </div>
            ))}

            <Pagination
              meta={meta}
              onPageChange={(nextPage) => {
                const params = new URLSearchParams(searchParams)
                params.set('page', nextPage)
                setSearchParams(params, { replace: true })
              }}
            />
          </div>
        )}
      </div>

      <Modal
        open={Boolean(pendingDelete)}
        onClose={() => setPendingDelete(null)}
        title={t('listingForm.deleteListing')}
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
        <p className="text-sm text-stone-600">{t('myListings.deleteConfirm')}</p>
      </Modal>
    </>
  )
}
