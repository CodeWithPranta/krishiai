import {
  ArrowLeft,
  BadgeCheck,
  CalendarDays,
  Eye,
  MapPin,
  MessageCircle,
  Pencil,
  Phone,
  Share2,
  ShieldAlert,
  ShoppingBag,
  Store,
  Trash2,
} from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useParams } from 'react-router-dom'
import Seo from '../components/Seo'
import { useAuth } from '../contexts/auth-context'
import { useCategories } from '../contexts/categories-context'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import { useApi } from '../hooks/useApi'
import { categoryEmoji, categoryLabel } from '../lib/categories'
import {
  formatDate,
  formatNumber,
  formatPrice,
  listingDescription,
  listingTitle,
  locationLabel,
  telHref,
} from '../lib/format'
import { Badge, Button, Modal, Spinner } from '../components/ui'
import ListingCard from '../components/ListingCard'
import ListingChatThread from '../components/ListingChatThread'

export default function ListingDetailPage() {
  const { slug } = useParams()
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const { user } = useAuth()
  const { categories } = useCategories()
  const toast = useToast()
  const navigate = useNavigate()

  const { data: listing, loading, error } = useApi(`listing|${slug}`, async (signal) => {
    const { data: payload } = await api.get(`/listings/${slug}`, { signal })

    return payload.data
  })

  // Old numeric links remain valid, but the address bar always shows the slug.
  useEffect(() => {
    if (listing?.slug && slug !== listing.slug) {
      navigate(`/listings/${listing.slug}`, { replace: true })
    }
  }, [listing?.slug, navigate, slug])

  const divisionId = listing?.location?.division?.id

  const { data: relatedData } = useApi(
    `related|${divisionId ?? 'none'}`,
    async (signal) => {
      if (!divisionId) {
        return []
      }

      const { data: payload } = await api.get('/listings', {
        params: { division_id: divisionId, per_page: 5 },
        signal,
      })

      return (payload.data ?? [])
        .filter((item) => item.id !== listing.id)
        .slice(0, 4)
    },
  )

  const related = relatedData ?? []

  const [activeImage, setActiveImage] = useState(0)
  const [confirmDelete, setConfirmDelete] = useState(false)
  const [deleting, setDeleting] = useState(false)
  const [chatOpen, setChatOpen] = useState(false)
  const [chatConversation, setChatConversation] = useState(null)
  const [startingChat, setStartingChat] = useState(false)

  const handleOpenChat = useCallback(async () => {
    if (!user) {
      navigate('/login', {
        state: { from: `/listings/${listing.slug || listing.id}` },
      })

      return
    }

    setStartingChat(true)

    try {
      const { data } = await api.post(`/listings/${listing.id}/conversation`)
      setChatConversation(data.data)
      setChatOpen(true)
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setStartingChat(false)
    }
  }, [listing, navigate, toast, user])

  const handleShare = useCallback(async () => {
    const url = window.location.href

    try {
      if (navigator.share) {
        await navigator.share({ title: listingTitle(listing, language), url })
      } else {
        await navigator.clipboard.writeText(url)
        toast.success(t('marketplace.copied'))
      }
    } catch {
      // The user dismissed the native share sheet.
    }
  }, [language, listing, t, toast])

  const handleDelete = useCallback(async () => {
    setDeleting(true)

    try {
      await api.delete(`/listings/${listing.id}`)
      toast.success(t('common.deleted'))
      navigate('/my-listings')
    } catch (requestError) {
      toast.error(apiError(requestError))
      setDeleting(false)
    }
  }, [listing, navigate, t, toast])

  if (loading) {
    return <Spinner className="py-24" />
  }

  if (error || !listing) {
    return (
      <div className="mx-auto max-w-lg px-4 py-20 text-center">
        <ShoppingBag className="mx-auto size-10 text-stone-300" />
        <h1 className="mt-4 text-xl font-bold text-stone-900">
          {t('listingForm.loadError')}
        </h1>
        <p className="mt-1 text-sm text-stone-500">{error}</p>
        <Button as={Link} to="/marketplace" className="mt-5">
          <ArrowLeft className="size-4" />
          {t('common.back')}
        </Button>
      </div>
    )
  }

  const title = listingTitle(listing, language)
  const description = listingDescription(listing, language)
  const images = listing.images ?? []
  const currentIndex = Math.min(activeImage, images.length - 1)
  const label = categoryLabel(categories, listing.category, language, t)
  const owner = Boolean(user && listing.seller && user.id === listing.seller.id)

  const productJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: title,
    description: description || undefined,
    image: images.length > 0 ? images : undefined,
    category: label,
    offers: {
      '@type': 'Offer',
      priceCurrency: 'BDT',
      price: listing.expected_price,
      availability:
        listing.status === 'available'
          ? 'https://schema.org/InStock'
          : 'https://schema.org/SoldOut',
      url: window.location.href,
    },
  }

  return (
    <>
      <Seo
        title={title}
        description={description?.slice(0, 160)}
        image={images[0]}
        type="product"
        jsonLd={productJsonLd}
      />

      <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <nav className="flex items-center gap-1.5 text-xs text-stone-500" aria-label="Breadcrumb">
          <Link to="/marketplace" className="hover:text-brand-700">
            {t('marketplace.title')}
          </Link>
          <span>/</span>
          <span className="truncate text-stone-700">{title}</span>
        </nav>

        {listing.moderation_status &&
          listing.moderation_status !== 'approved' && (
            <div
              className={`mt-4 rounded-xl border px-4 py-3 text-xs font-medium ${
                listing.moderation_status === 'rejected'
                  ? 'border-red-200 bg-red-50 text-red-700'
                  : 'border-harvest-400/40 bg-harvest-100/60 text-stone-700'
              }`}
            >
              {t(`moderation.${listing.moderation_status}Notice`)}
            </div>
          )}

        <div className="mt-4 grid gap-6 lg:grid-cols-[1.1fr_0.9fr] lg:grid-rows-[auto_1fr]">
          <div className="lg:col-start-1 lg:row-start-1">
            <div className="surface-card overflow-hidden">
              <div className="relative aspect-[4/3] bg-stone-100">
                {images.length > 0 ? (
                  <img
                    src={images[currentIndex]}
                    alt={title}
                    className="size-full object-contain"
                  />
                ) : (
                  <div className="flex size-full items-center justify-center text-7xl opacity-60">
                    {categoryEmoji(categories, listing.category)}
                  </div>
                )}

                <div className="absolute top-3 left-3 flex gap-1.5">
                  {listing.is_featured && <Badge tone="amber">{t('admin.featured')}</Badge>}
                  {listing.status === 'sold' && <Badge tone="red">{t('marketplace.sold')}</Badge>}
                </div>
              </div>

              {images.length > 1 && (
                <div className="flex gap-2 overflow-x-auto p-3">
                  {images.map((image, index) => (
                    <button
                      key={image}
                      type="button"
                      onClick={() => setActiveImage(index)}
                      className={`size-16 shrink-0 overflow-hidden rounded-lg border-2 transition ${
                        index === currentIndex ? 'border-brand-600' : 'border-transparent'
                      }`}
                    >
                      <img
                        src={image}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                      />
                    </button>
                  ))}
                </div>
              )}
            </div>

          </div>

          <div className="min-w-0 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start">
            <div className="surface-card p-5">
              <span className="text-[11px] font-bold tracking-widest text-brand-700 uppercase">
                {label}
              </span>
              <h1 className="mt-1.5 text-xl leading-tight font-extrabold text-stone-900 sm:text-2xl">
                {title}
              </h1>

              <div className="mt-4 flex flex-wrap items-end gap-2">
                <p className="text-3xl font-extrabold text-stone-900">
                  {formatPrice(listing.expected_price, language)}
                </p>
                <span className="pb-1 text-sm font-medium text-stone-500">
                  / {t(`units.${listing.unit}`)}
                </span>
                {listing.is_negotiable && (
                  <Badge tone="amber">{t('marketplace.negotiable')}</Badge>
                )}
              </div>

              <p className="mt-3 flex items-start gap-1.5 text-sm text-stone-600">
                <MapPin className="mt-0.5 size-4 shrink-0 text-stone-400" />
                {locationLabel(listing.location, language)}
              </p>

              <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-500">
                <span className="inline-flex items-center gap-1">
                  <Eye className="size-3.5" />
                  {t('marketplace.views', { count: listing.views_count })}
                </span>
                <span className="inline-flex items-center gap-1">
                  <CalendarDays className="size-3.5" />
                  {t('marketplace.published', {
                    date: formatDate(listing.created_at, language),
                  })}
                </span>
              </div>

              <div className="mt-5 grid gap-2">
                <Button
                  as="a"
                  href={telHref(listing.contact_phone)}
                  size="lg"
                  className="w-full"
                >
                  <Phone className="size-5" />
                  {t('marketplace.call')} · {listing.contact_phone}
                </Button>

                {listing.seller && !owner && (
                  <Button
                    variant="secondary"
                    size="lg"
                    className="w-full border-brand-300 text-brand-800"
                    loading={startingChat}
                    onClick={handleOpenChat}
                  >
                    <MessageCircle className="size-5" />
                    {user
                      ? t('marketplace.chatWithSeller')
                      : t('marketplace.signInToChat')}
                  </Button>
                )}

                <Button variant="ghost" onClick={handleShare}>
                  <Share2 className="size-4" />
                  {t('marketplace.share')}
                </Button>
              </div>

              <p className="mt-4 flex items-start gap-1.5 rounded-lg bg-stone-50 px-3 py-2 text-[11px] leading-relaxed text-stone-500">
                <ShieldAlert className="mt-0.5 size-3.5 shrink-0" />
                {t('marketplace.noPaymentNotice', {
                  defaultValue:
                    'KrishiAI never takes a commission or handles payments. Meet in person and inspect the goods before paying.',
                })}
              </p>
            </div>

            {listing.seller && (
              <div className="surface-card mt-4 p-5">
                <p className="text-xs font-bold tracking-wide text-stone-400 uppercase">
                  {t('marketplace.contact')}
                </p>
                <div className="mt-3 flex items-center gap-3">
                  {listing.seller.avatar ? (
                    <img
                      src={listing.seller.avatar}
                      alt=""
                      className="size-11 rounded-full object-cover"
                    />
                  ) : (
                    <span className="flex size-11 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800">
                      {listing.seller.name?.charAt(0)}
                    </span>
                  )}
                  <div className="min-w-0">
                    <p className="flex items-center gap-1.5 truncate text-sm font-bold text-stone-900">
                      {listing.seller.name}
                      {listing.seller.is_verified_seller && (
                        <BadgeCheck className="size-4 shrink-0 text-brand-600" />
                      )}
                    </p>
                    <p className="text-xs text-stone-500">
                      {t('marketplace.sellerSince', {
                        date: formatDate(listing.seller.member_since, language, {
                          month: 'long',
                          year: 'numeric',
                          day: undefined,
                        }),
                      })}
                    </p>
                  </div>
                </div>
                {listing.seller.is_verified_seller && (
                  <Badge tone="brand" className="mt-3">
                    {t('marketplace.sellerVerified')}
                  </Badge>
                )}
              </div>
            )}

            {owner && (
              <div className="mt-4 flex gap-2">
                <Button as={Link} to={`/listings/${listing.slug || listing.id}/edit`} variant="secondary" className="flex-1">
                  <Pencil className="size-4" />
                  {t('common.edit')}
                </Button>
                <Button variant="danger" onClick={() => setConfirmDelete(true)}>
                  <Trash2 className="size-4" />
                </Button>
              </div>
            )}
          </div>

          <div className="lg:col-start-1 lg:row-start-2 lg:self-start">
            <div className="surface-card p-5">
              <h2 className="text-base font-bold text-stone-900">
                {t('marketplace.description')}
              </h2>
              <p className="mt-2 text-sm leading-relaxed whitespace-pre-line text-stone-600">
                {description || '—'}
              </p>

              <div className="mt-5 grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-2">
                <div>
                  <p className="text-xs font-semibold text-stone-400 uppercase">
                    {t('marketplace.category')}
                  </p>
                  <p className="mt-1 text-sm font-medium text-stone-800">{label}</p>
                </div>
                <div>
                  <p className="text-xs font-semibold text-stone-400 uppercase">
                    {t('marketplace.quantity')}
                  </p>
                  <p className="mt-1 text-sm font-medium text-stone-800">
                    {listing.available_quantity === null
                      ? '—'
                      : `${formatNumber(listing.available_quantity, language)} ${t(
                          `units.${listing.unit}`,
                        )}`}
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>

        {related.length > 0 && (
          <section className="mt-12">
            <h2 className="flex items-center gap-2 text-lg font-bold text-stone-900">
              <Store className="size-5 text-brand-700" />
              {t('marketplace.related')}
            </h2>
            <div className="mt-4 grid grid-cols-1 gap-4 min-[360px]:grid-cols-2 lg:grid-cols-4">
              {related.map((item) => (
                <ListingCard key={item.id} listing={item} />
              ))}
            </div>
          </section>
        )}
      </div>

      <Modal
        open={confirmDelete}
        onClose={() => setConfirmDelete(false)}
        title={t('listingForm.deleteListing')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setConfirmDelete(false)}>
              {t('common.cancel')}
            </Button>
            <Button variant="danger" loading={deleting} onClick={handleDelete}>
              {t('common.delete')}
            </Button>
          </>
        }
      >
        <p className="text-sm text-stone-600">{t('listingForm.deleteConfirm')}</p>
      </Modal>

      <Modal
        open={chatOpen && Boolean(chatConversation)}
        onClose={() => {
          setChatOpen(false)
          setChatConversation(null)
        }}
        title={t('listingChat.title')}
      >
        {chatConversation && (
          <ListingChatThread
            key={chatConversation.id}
            conversationId={chatConversation.id}
            initialConversation={chatConversation}
          />
        )}
      </Modal>
    </>
  )
}
