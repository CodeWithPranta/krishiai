import { ArrowLeft, ImagePlus, ShieldAlert, X } from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useParams } from 'react-router-dom'
import LocationPicker from '../components/LocationPicker'
import Seo from '../components/Seo'
import {
  Button,
  Card,
  Field,
  Input,
  Select,
  Spinner,
  Textarea,
  Toggle,
} from '../components/ui'
import { useAuth } from '../contexts/auth-context'
import { useCategories } from '../contexts/categories-context'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import { categoryLabel } from '../lib/categories'
import { LISTING_UNITS } from '../lib/constants'
import { compressImage, MAX_UPLOAD_BYTES } from '../lib/images'

const MAX_IMAGES = 6

const EMPTY_FORM = {
  title_bn: '',
  title_en: '',
  category: '',
  description_bn: '',
  description_en: '',
  expected_price: '',
  unit: 'kg',
  is_negotiable: true,
  available_quantity: '',
  contact_phone: '',
  village: '',
}

const EMPTY_LOCATION = {
  divisionId: '',
  districtId: '',
  upazilaId: '',
  unionId: '',
}

export default function ListingFormPage({ mode = 'create' }) {
  const { slug } = useParams()
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const { user, isAdmin } = useAuth()
  const { categories } = useCategories()
  const toast = useToast()
  const navigate = useNavigate()
  const fileInputRef = useRef(null)
  const initialized = useRef(false)

  const [form, setForm] = useState(EMPTY_FORM)
  const [location, setLocation] = useState(EMPTY_LOCATION)
  const [existingImages, setExistingImages] = useState([])
  const [removedPaths, setRemovedPaths] = useState([])
  const [newImages, setNewImages] = useState([])
  const [errors, setErrors] = useState({})
  const [loading, setLoading] = useState(mode === 'edit')
  const [saving, setSaving] = useState(false)
  const [loadError, setLoadError] = useState(null)

  useEffect(() => {
    if (mode === 'create' && user && !initialized.current) {
      initialized.current = true
      setForm((current) => ({
        ...current,
        contact_phone: user.phone ?? '',
        village: user.village ?? '',
      }))
      setLocation({
        divisionId: user.division_id ?? '',
        districtId: user.district_id ?? '',
        upazilaId: user.upazila_id ?? '',
        unionId: user.union_id ?? '',
      })
    }
  }, [mode, user])

  useEffect(() => {
    if (mode !== 'edit') {
      return undefined
    }

    const controller = new AbortController()

    api
      .get(`/listings/${slug}`, { signal: controller.signal })
      .then(({ data }) => {
        const listing = data.data

        // Admins can moderate any listing from the admin panel.
        if (user && !isAdmin && listing.seller?.id !== user.id) {
          setLoadError(t('auth.notAuthorized'))

          return
        }

        setForm({
          title_bn: listing.title_bn ?? '',
          title_en: listing.title_en ?? '',
          category: listing.category ?? '',
          description_bn: listing.description_bn ?? '',
          description_en: listing.description_en ?? '',
          expected_price: listing.expected_price ?? '',
          unit: listing.unit ?? 'kg',
          is_negotiable: Boolean(listing.is_negotiable),
          available_quantity: listing.available_quantity ?? '',
          contact_phone: user?.phone ?? listing.contact_phone ?? '',
          village: listing.location?.village ?? '',
        })

        setLocation({
          divisionId: listing.location?.division?.id ?? '',
          districtId: listing.location?.district?.id ?? '',
          upazilaId: listing.location?.upazila?.id ?? '',
          unionId: listing.location?.union?.id ?? '',
        })

        setExistingImages(
          (listing.image_paths ?? []).map((path, index) => ({
            path,
            url: listing.images?.[index] ?? null,
          })),
        )
      })
      .catch((requestError) => {
        if (requestError.code !== 'ERR_CANCELED') {
          setLoadError(apiError(requestError))
        }
      })
      .finally(() => {
        if (!controller.signal.aborted) {
          setLoading(false)
        }
      })

    return () => controller.abort()
  }, [slug, isAdmin, mode, t, user])

  useEffect(
    () => () => {
      newImages.forEach((image) => URL.revokeObjectURL(image.preview))
    },
    [newImages],
  )

  const updateField = (key, value) => {
    setForm((current) => ({ ...current, [key]: value }))
    setErrors((current) => ({ ...current, [key]: undefined }))
  }

  const remainingSlots = MAX_IMAGES - existingImages.length - newImages.length

  const handleFiles = useCallback(
    async (event) => {
      const files = Array.from(event.target.files ?? [])

      if (fileInputRef.current) {
        fileInputRef.current.value = ''
      }

      if (files.length === 0) {
        return
      }

      if (files.length > remainingSlots) {
        toast.error(t('listingForm.maxImages'))

        return
      }

      const accepted = []

      for (const file of files) {
        if (!file.type.startsWith('image/')) {
          toast.error(t('validation.images'))
          continue
        }

        if (file.size > MAX_UPLOAD_BYTES) {
          toast.error(t('listingForm.tooLarge'))
          continue
        }

        try {
          const compressed = await compressImage(file)
          accepted.push({
            file: compressed,
            preview: URL.createObjectURL(compressed),
          })
        } catch {
          accepted.push({ file, preview: URL.createObjectURL(file) })
        }
      }

      if (accepted.length > 0) {
        setNewImages((current) => [...current, ...accepted].slice(0, MAX_IMAGES))
      }
    },
    [remainingSlots, t, toast],
  )

  const removeExistingImage = (path) => {
    setExistingImages((current) => current.filter((image) => image.path !== path))
    setRemovedPaths((current) => [...current, path])
  }

  const removeNewImage = (preview) => {
    URL.revokeObjectURL(preview)
    setNewImages((current) => current.filter((image) => image.preview !== preview))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const payload = new FormData()

    Object.entries(form).forEach(([key, value]) => {
      if (value === '' || value === null || value === undefined) {
        return
      }

      payload.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : value)
    })

    payload.append('division_id', location.divisionId)
    payload.append('district_id', location.districtId)
    payload.append('upazila_id', location.upazilaId)
    payload.append('union_id', location.unionId)

    newImages.forEach((image) => payload.append('images[]', image.file))
    removedPaths.forEach((path) => payload.append('removed_images[]', path))

    if (mode === 'edit') {
      payload.append('_method', 'PUT')
    }

    try {
      const { data } = await api.post(
        mode === 'edit' ? `/listings/${slug}` : '/listings',
        payload,
      )

      const moderationStatus = data.data.moderation_status

      toast.success(
        mode === 'edit'
          ? moderationStatus === 'pending'
            ? t('moderation.resubmitted')
            : t('listingForm.successUpdate')
          : t('moderation.submitted'),
      )

      navigate(`/listings/${data.data.slug || data.data.id}`)
    } catch (requestError) {
      const validation = requestError?.response?.data?.errors

      if (validation) {
        setErrors(validation)
        toast.error(t('validation.generic'))
      } else {
        toast.error(apiError(requestError))
      }
    } finally {
      setSaving(false)
    }
  }

  if (loadError) {
    return (
      <div className="mx-auto max-w-lg px-4 py-20 text-center">
        <h1 className="text-xl font-bold text-stone-900">{loadError}</h1>
        <Button as={Link} to="/my-listings" className="mt-5">
          <ArrowLeft className="size-4" />
          {t('nav.myListings')}
        </Button>
      </div>
    )
  }

  if (!user?.phone_verified) {
    return (
      <>
        <Seo
          title={mode === 'edit' ? t('listingForm.editTitle') : t('listingForm.createTitle')}
          noIndex
        />
        <div className="mx-auto max-w-lg px-4 py-16">
          <Card className="p-8 text-center">
            <span className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-harvest-100 text-harvest-600">
              <ShieldAlert className="size-6" />
            </span>
            <h1 className="mt-4 text-xl font-extrabold text-stone-900">
              {t('listingForm.phoneRequiredTitle')}
            </h1>
            <p className="mt-2 text-sm leading-relaxed text-stone-500">
              {t('listingForm.phoneRequiredText')}
            </p>
            <Button as={Link} to="/profile" size="lg" className="mt-5">
              {t('listingForm.phoneRequiredCta')}
            </Button>
          </Card>
        </div>
      </>
    )
  }

  if (loading) {
    return <Spinner className="py-24" />
  }

  const totalImages = existingImages.length + newImages.length

  return (
    <>
      <Seo
        title={mode === 'edit' ? t('listingForm.editTitle') : t('listingForm.createTitle')}
        noIndex
      />

      <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <Link
          to={mode === 'edit' ? `/listings/${slug}` : '/my-listings'}
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 hover:text-brand-700"
        >
          <ArrowLeft className="size-4" />
          {t('common.back')}
        </Link>

        <div className="mt-3">
          <h1 className="text-2xl font-extrabold text-stone-900">
            {mode === 'edit' ? t('listingForm.editTitle') : t('listingForm.createTitle')}
          </h1>
          <p className="mt-1 text-sm text-stone-500">
            {mode === 'edit' ? t('listingForm.editSubtitle') : t('listingForm.createSubtitle')}
          </p>
        </div>

        <form onSubmit={handleSubmit} className="mt-6 space-y-5">
          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('marketplace.description')}
            </h2>

            <div className="mt-4 grid gap-4">
              <Field
                label={t('listingForm.titleBn')}
                htmlFor="title_bn"
                required
                error={errors.title_bn?.[0]}
              >
                <Input
                  id="title_bn"
                  value={form.title_bn}
                  onChange={(event) => updateField('title_bn', event.target.value)}
                  invalid={Boolean(errors.title_bn)}
                  maxLength={200}
                />
              </Field>

              <Field
                label={t('listingForm.titleEn')}
                htmlFor="title_en"
                error={errors.title_en?.[0]}
              >
                <Input
                  id="title_en"
                  value={form.title_en}
                  onChange={(event) => updateField('title_en', event.target.value)}
                  invalid={Boolean(errors.title_en)}
                  maxLength={200}
                />
              </Field>

              <div className="grid gap-4 sm:grid-cols-2">
                <Field label={t('listingForm.category')} htmlFor="category" required error={errors.category?.[0]}>
                  <Select
                    id="category"
                    value={form.category}
                    onChange={(event) => updateField('category', event.target.value)}
                    invalid={Boolean(errors.category)}
                  >
                    <option value="">—</option>
                    {form.category &&
                      !categories.some((item) => item.slug === form.category) && (
                        <option value={form.category}>
                          {categoryLabel(categories, form.category, language, t)}
                        </option>
                      )}
                    {categories.map((item) => (
                      <option key={item.slug} value={item.slug}>
                        {categoryLabel(categories, item.slug, language, t)}
                      </option>
                    ))}
                  </Select>
                </Field>

                <Field label={t('listingForm.unit')} htmlFor="unit" required>
                  <Select
                    id="unit"
                    value={form.unit}
                    onChange={(event) => updateField('unit', event.target.value)}
                  >
                    {LISTING_UNITS.map((unit) => (
                      <option key={unit} value={unit}>
                        {t(`units.${unit}`)}
                      </option>
                    ))}
                  </Select>
                </Field>
              </div>

              <Field
                label={t('listingForm.descriptionBn')}
                htmlFor="description_bn"
                error={errors.description_bn?.[0]}
              >
                <Textarea
                  id="description_bn"
                  rows={4}
                  value={form.description_bn}
                  onChange={(event) => updateField('description_bn', event.target.value)}
                  maxLength={5000}
                />
              </Field>

              <Field
                label={t('listingForm.descriptionEn')}
                htmlFor="description_en"
                error={errors.description_en?.[0]}
              >
                <Textarea
                  id="description_en"
                  rows={4}
                  value={form.description_en}
                  onChange={(event) => updateField('description_en', event.target.value)}
                  maxLength={5000}
                />
              </Field>
            </div>
          </Card>

          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('marketplace.price')}
            </h2>

            <div className="mt-4 grid gap-4 sm:grid-cols-2">
              <Field
                label={t('listingForm.price')}
                htmlFor="expected_price"
                required
                error={errors.expected_price?.[0]}
              >
                <Input
                  id="expected_price"
                  type="number"
                  min="0"
                  step="0.01"
                  inputMode="decimal"
                  value={form.expected_price}
                  onChange={(event) => updateField('expected_price', event.target.value)}
                  invalid={Boolean(errors.expected_price)}
                />
              </Field>

              <Field
                label={t('listingForm.quantity')}
                htmlFor="available_quantity"
                error={errors.available_quantity?.[0]}
              >
                <Input
                  id="available_quantity"
                  type="number"
                  min="0"
                  step="0.01"
                  inputMode="decimal"
                  value={form.available_quantity}
                  onChange={(event) =>
                    updateField('available_quantity', event.target.value)
                  }
                  invalid={Boolean(errors.available_quantity)}
                />
              </Field>
            </div>

            <div className="mt-4 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-3">
              <Toggle
                checked={form.is_negotiable}
                onChange={(checked) => updateField('is_negotiable', checked)}
                label={t('listingForm.negotiable')}
              />
            </div>
          </Card>

          <Card className="p-5">
            <div className="flex items-center justify-between gap-2">
              <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
                {t('listingForm.images')}
              </h2>
              <span className="text-xs text-stone-500">
                {totalImages}/{MAX_IMAGES}
              </span>
            </div>
            <p className="mt-1 text-xs text-stone-500">{t('listingForm.imagesHint')}</p>

            <div className="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4">
              {existingImages.map((image) => (
                <div
                  key={image.path}
                  className="group relative aspect-square overflow-hidden rounded-xl border border-stone-200 bg-stone-100"
                >
                  {image.url ? (
                    <img src={image.url} alt="" className="size-full object-cover" />
                  ) : (
                    <div className="flex size-full items-center justify-center text-2xl">
                      🖼️
                    </div>
                  )}
                  <button
                    type="button"
                    onClick={() => removeExistingImage(image.path)}
                    className="absolute top-1 right-1 rounded-full bg-stone-900/70 p-1 text-white hover:bg-red-600"
                    aria-label={t('listingForm.remove')}
                  >
                    <X className="size-3.5" />
                  </button>
                </div>
              ))}

              {newImages.map((image) => (
                <div
                  key={image.preview}
                  className="relative aspect-square overflow-hidden rounded-xl border border-brand-200 bg-stone-100"
                >
                  <img src={image.preview} alt="" className="size-full object-cover" />
                  <button
                    type="button"
                    onClick={() => removeNewImage(image.preview)}
                    className="absolute top-1 right-1 rounded-full bg-stone-900/70 p-1 text-white hover:bg-red-600"
                    aria-label={t('listingForm.remove')}
                  >
                    <X className="size-3.5" />
                  </button>
                </div>
              ))}

              {totalImages < MAX_IMAGES && (
                <button
                  type="button"
                  onClick={() => fileInputRef.current?.click()}
                  className="flex aspect-square flex-col items-center justify-center gap-1.5 rounded-xl border-2 border-dashed border-stone-300 text-stone-500 transition hover:border-brand-400 hover:bg-brand-50 hover:text-brand-700"
                >
                  <ImagePlus className="size-6" />
                  <span className="text-[11px] font-semibold">
                    {t('chat.attach')}
                  </span>
                </button>
              )}
            </div>

            <input
              ref={fileInputRef}
              type="file"
              accept="image/*"
              multiple
              className="sr-only"
              onChange={handleFiles}
            />
            {errors.images?.[0] && (
              <p className="mt-2 text-xs font-medium text-red-600">{errors.images[0]}</p>
            )}
          </Card>

          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('listingForm.locationTitle')}
            </h2>
            <p className="mt-1 text-xs text-stone-500">{t('listingForm.locationHint')}</p>

            <div className="mt-4">
              <LocationPicker value={location} onChange={setLocation} idPrefix="listing" />
              {(errors.division_id || errors.district_id || errors.upazila_id || errors.union_id) && (
                <p className="mt-2 text-xs font-medium text-red-600">
                  {errors.division_id?.[0] ||
                    errors.district_id?.[0] ||
                    errors.upazila_id?.[0] ||
                    errors.union_id?.[0]}
                </p>
              )}
            </div>

            <div className="mt-4">
              <Field
                label={t('listingForm.village')}
                htmlFor="village"
                required
                error={errors.village?.[0]}
              >
                <Input
                  id="village"
                  value={form.village}
                  onChange={(event) => updateField('village', event.target.value)}
                  invalid={Boolean(errors.village)}
                  maxLength={100}
                />
              </Field>
            </div>
          </Card>

          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('marketplace.contact')}
            </h2>

            <div className="mt-4">
              <Field
                label={t('listingForm.contactPhone')}
                htmlFor="contact_phone"
                hint={t('listingForm.contactPhoneHint')}
                required
                error={errors.contact_phone?.[0]}
              >
                <Input
                  id="contact_phone"
                  type="tel"
                  value={form.contact_phone}
                  readOnly
                  placeholder="+8801712345678"
                  invalid={Boolean(errors.contact_phone)}
                  maxLength={20}
                />
              </Field>
            </div>
          </Card>

          <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <Button
              as={Link}
              to={mode === 'edit' ? `/listings/${slug}` : '/my-listings'}
              variant="secondary"
            >
              {t('common.cancel')}
            </Button>
            <Button type="submit" loading={saving} size="lg">
              {saving
                ? t('listingForm.publishing')
                : mode === 'edit'
                  ? t('listingForm.save')
                  : t('listingForm.publish')}
            </Button>
          </div>
        </form>
      </div>
    </>
  )
}
