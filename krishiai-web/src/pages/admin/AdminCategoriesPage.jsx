import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  Field,
  Input,
  Modal,
  Spinner,
  Toggle,
} from '../../components/ui'
import { useCategories } from '../../contexts/categories-context'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'
import { useApi } from '../../hooks/useApi'

const EMPTY = {
  slug: '',
  name_en: '',
  name_bn: '',
  emoji: '',
  sort_order: 0,
  is_active: true,
}

const slugify = (value) =>
  value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '')

export default function AdminCategoriesPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()
  const { refresh: refreshPublicCategories } = useCategories()

  const { data, loading, error, reload } = useApi('admin-categories', async (signal) => {
    const { data: payload } = await api.get('/admin/listing-categories', { signal })

    return payload.data ?? []
  })

  const categories = data ?? []

  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(EMPTY)
  const [slugTouched, setSlugTouched] = useState(false)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)
  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const openCreate = () => {
    setEditing({})
    setForm(EMPTY)
    setSlugTouched(false)
    setErrors({})
  }

  const openEdit = (category) => {
    setEditing(category)
    setForm({
      slug: category.slug ?? '',
      name_en: category.name_en ?? '',
      name_bn: category.name_bn ?? '',
      emoji: category.emoji ?? '',
      sort_order: category.sort_order ?? 0,
      is_active: Boolean(category.is_active),
    })
    setSlugTouched(true)
    setErrors({})
  }

  const updateField = (key, value) => {
    setForm((current) => {
      const next = { ...current, [key]: value }

      if (key === 'name_en' && !editing?.id && !slugTouched) {
        next.slug = slugify(value)
      }

      return next
    })
    setErrors((current) => ({ ...current, [key]: undefined }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const payload = {
      slug: form.slug.trim(),
      name_en: form.name_en.trim(),
      name_bn: form.name_bn.trim(),
      emoji: form.emoji.trim() || null,
      sort_order: Number(form.sort_order) || 0,
      is_active: form.is_active ? 1 : 0,
    }

    try {
      if (editing?.id) {
        await api.put(`/admin/listing-categories/${editing.id}`, payload)
      } else {
        await api.post('/admin/listing-categories', payload)
      }

      toast.success(editing?.id ? t('common.updated') : t('common.created'))
      setEditing(null)
      reload()
      refreshPublicCategories()
    } catch (requestError) {
      const validation = requestError?.response?.data?.errors

      if (validation) {
        setErrors(validation)
      } else {
        toast.error(apiError(requestError))
      }
    } finally {
      setSaving(false)
    }
  }

  const handleDelete = async () => {
    setDeleting(true)

    try {
      await api.delete(`/admin/listing-categories/${pendingDelete.id}`)
      toast.success(t('common.deleted'))
      setPendingDelete(null)
      reload()
      refreshPublicCategories()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setDeleting(false)
    }
  }

  return (
    <>
      <Seo title={t('admin.categoriesTitle')} noIndex />

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-stone-900">{t('admin.categoriesTitle')}</h2>
          <p className="mt-1 text-sm text-stone-500">{t('admin.categoriesSubtitle')}</p>
        </div>
        <Button size="sm" onClick={openCreate}>
          <Plus className="size-4" />
          {t('admin.newCategory')}
        </Button>
      </div>

      {loading ? (
        <Spinner className="py-16" />
      ) : error ? (
        <div className="surface-card mt-4 p-6 text-sm text-red-700">{error}</div>
      ) : (
        <>
          <div className="mt-4 space-y-3 lg:hidden">
            {categories.map((category) => (
              <div key={category.id} className="surface-card p-4">
                <div className="flex items-start gap-3">
                  <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-xl">
                    {category.emoji || '📦'}
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="font-semibold break-words text-stone-900">
                      {language === 'bn' ? category.name_bn : category.name_en}
                    </p>
                    <p className="text-xs break-words text-stone-500">
                      {language === 'bn' ? category.name_en : category.name_bn}
                    </p>
                    <code className="mt-1 inline-block text-[11px] text-stone-500">
                      {category.slug}
                    </code>
                  </div>
                  <Badge tone={category.is_active ? 'brand' : 'stone'}>
                    {category.is_active
                      ? t('admin.categoryActive')
                      : t('admin.categoryInactive')}
                  </Badge>
                </div>

                <div className="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-600">
                  <span>
                    {t('admin.categoryListings')}:{' '}
                    <span className="font-semibold text-stone-800">
                      {category.listings_count ?? 0}
                    </span>
                  </span>
                  <span>
                    {t('admin.categorySortOrder')}:{' '}
                    <span className="font-semibold text-stone-800">
                      {category.sort_order}
                    </span>
                  </span>
                </div>

                <div className="mt-3 flex flex-wrap gap-1.5">
                  <Button
                    variant="secondary"
                    size="sm"
                    onClick={() => openEdit(category)}
                  >
                    <Pencil className="size-4" />
                    {t('common.edit')}
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    className="text-red-600 hover:bg-red-50"
                    onClick={() => setPendingDelete(category)}
                  >
                    <Trash2 className="size-4" />
                    {t('common.delete')}
                  </Button>
                </div>
              </div>
            ))}

            {categories.length === 0 && (
              <div className="surface-card p-8 text-center text-sm text-stone-500">
                {t('common.noResults')}
              </div>
            )}
          </div>

          <div className="mt-4 hidden overflow-hidden rounded-2xl border border-stone-200 bg-white lg:block">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[720px] text-left text-sm">
              <thead className="border-b border-stone-200 bg-stone-50 text-[11px] font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                  <th className="px-4 py-3">{t('admin.categoryNameEn')}</th>
                  <th className="px-4 py-3">{t('admin.categoryNameBn')}</th>
                  <th className="px-4 py-3">{t('admin.categorySlug')}</th>
                  <th className="px-4 py-3">{t('admin.categoryListings')}</th>
                  <th className="px-4 py-3">{t('admin.categorySortOrder')}</th>
                  <th className="px-4 py-3">{t('admin.categoryActive')}</th>
                  <th className="px-4 py-3 text-right">{t('common.edit')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {categories.map((category) => (
                  <tr key={category.id} className="align-top hover:bg-stone-50/60">
                    <td className="px-4 py-3">
                      <div className="flex items-center gap-2">
                        <span className="flex size-8 items-center justify-center rounded-lg bg-stone-100 text-lg">
                          {category.emoji || '📦'}
                        </span>
                        <span className="font-semibold text-stone-900">
                          {category.name_en}
                        </span>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-stone-700">{category.name_bn}</td>
                    <td className="px-4 py-3 text-xs text-stone-500">
                      <code>{category.slug}</code>
                    </td>
                    <td className="px-4 py-3 text-stone-700">{category.listings_count ?? 0}</td>
                    <td className="px-4 py-3 text-stone-700">{category.sort_order}</td>
                    <td className="px-4 py-3">
                      <Badge tone={category.is_active ? 'brand' : 'stone'}>
                        {category.is_active
                          ? t('admin.categoryActive')
                          : t('admin.categoryInactive')}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end gap-1">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => openEdit(category)}
                          aria-label={`${t('common.edit')}: ${
                            language === 'bn' ? category.name_bn : category.name_en
                          }`}
                          title={t('common.edit')}
                        >
                          <Pencil className="size-4" />
                        </Button>
                        <Button
                          variant="ghost"
                          size="sm"
                          className="text-red-600 hover:bg-red-50"
                          onClick={() => setPendingDelete(category)}
                          aria-label={`${t('common.delete')}: ${
                            language === 'bn' ? category.name_bn : category.name_en
                          }`}
                          title={t('common.delete')}
                        >
                          <Trash2 className="size-4" />
                        </Button>
                      </div>
                    </td>
                  </tr>
                ))}
                {categories.length === 0 && (
                  <tr>
                    <td colSpan={7} className="px-4 py-10 text-center text-sm text-stone-500">
                      {t('common.noResults')}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
          </div>
        </>
      )}

      <Modal
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing?.id ? t('admin.editCategory') : t('admin.newCategory')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setEditing(null)}>
              {t('common.cancel')}
            </Button>
            <Button type="submit" form="category-form" loading={saving}>
              {t('common.save')}
            </Button>
          </>
        }
      >
        <form id="category-form" onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
              label={t('admin.categoryNameEn')}
              htmlFor="category-name-en"
              required
              error={errors.name_en?.[0]}
            >
              <Input
                id="category-name-en"
                value={form.name_en}
                onChange={(event) => updateField('name_en', event.target.value)}
                invalid={Boolean(errors.name_en)}
                maxLength={100}
              />
            </Field>

            <Field
              label={t('admin.categoryNameBn')}
              htmlFor="category-name-bn"
              required
              error={errors.name_bn?.[0]}
            >
              <Input
                id="category-name-bn"
                value={form.name_bn}
                onChange={(event) => updateField('name_bn', event.target.value)}
                invalid={Boolean(errors.name_bn)}
                maxLength={100}
              />
            </Field>
          </div>

          <Field
            label={t('admin.categorySlug')}
            htmlFor="category-slug"
            required
            hint={t('admin.categorySlugHint')}
            error={errors.slug?.[0]}
          >
            <Input
              id="category-slug"
              value={form.slug}
              onChange={(event) => {
                setSlugTouched(true)
                updateField('slug', event.target.value)
              }}
              invalid={Boolean(errors.slug)}
              maxLength={60}
            />
          </Field>

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label={t('admin.categoryEmoji')} htmlFor="category-emoji" error={errors.emoji?.[0]}>
              <Input
                id="category-emoji"
                value={form.emoji}
                onChange={(event) => updateField('emoji', event.target.value)}
                placeholder="🥛"
                invalid={Boolean(errors.emoji)}
                maxLength={16}
              />
            </Field>

            <Field
              label={t('admin.categorySortOrder')}
              htmlFor="category-sort-order"
              error={errors.sort_order?.[0]}
            >
              <Input
                id="category-sort-order"
                type="number"
                min="0"
                max="9999"
                value={form.sort_order}
                onChange={(event) => updateField('sort_order', event.target.value)}
                invalid={Boolean(errors.sort_order)}
              />
            </Field>
          </div>

          <div className="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-3">
            <Toggle
              checked={form.is_active}
              onChange={(checked) => updateField('is_active', checked)}
              label={t('admin.categoryActive')}
            />
            <p className="mt-1.5 text-xs text-stone-500">{t('admin.categoryActiveHint')}</p>
          </div>
        </form>
      </Modal>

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
          {pendingDelete &&
            (language === 'bn' ? pendingDelete.name_bn : pendingDelete.name_en)}
        </p>
      </Modal>
    </>
  )
}
