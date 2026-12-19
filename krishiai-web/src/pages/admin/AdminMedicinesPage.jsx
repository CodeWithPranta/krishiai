import { Download, Pencil, Plus, Search, Star, Trash2, Upload } from 'lucide-react'
import { useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  Field,
  Input,
  Modal,
  Pagination,
  Select,
  Spinner,
  Textarea,
  Toggle,
} from '../../components/ui'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'
import { useApi } from '../../hooks/useApi'
import { MEDICINE_CATEGORIES } from '../../lib/constants'

const EMPTY = {
  brand_name: '',
  generic_name: '',
  variety: '',
  company_name: '',
  origin: '',
  category: '',
  target_crops: '',
  target_diseases: '',
  dosage_bn: '',
  dosage_en: '',
  application_method_bn: '',
  application_method_en: '',
  features_bn: '',
  features_en: '',
  is_organic: false,
  is_featured: false,
}

const CSV_COLUMNS = [
  'brand_name',
  'generic_name',
  'variety',
  'company_name',
  'origin',
  'category',
  'target_crops',
  'target_diseases',
  'dosage_bn',
  'dosage_en',
  'application_method_bn',
  'application_method_en',
  'features_bn',
  'features_en',
  'is_organic',
  'is_featured',
]

export default function AdminMedicinesPage() {
  const { t } = useTranslation()
  const toast = useToast()
  const csvInputRef = useRef(null)

  const [search, setSearch] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [category, setCategory] = useState('')
  const [featured, setFeatured] = useState('')
  const [page, setPage] = useState(1)

  const { data, loading, error, reload } = useApi(
    `admin-medicines|${appliedSearch}|${category}|${featured}|${page}`,
    async (signal) => {
      const { data: payload } = await api.get('/admin/medicines', {
        params: {
          per_page: 15,
          page,
          ...(appliedSearch ? { search: appliedSearch } : {}),
          ...(category ? { category } : {}),
          ...(featured !== '' ? { is_featured: featured === '1' ? 1 : 0 } : {}),
        },
        signal,
      })

      return { medicines: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const medicines = data?.medicines ?? []
  const meta = data?.meta ?? null

  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)
  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)
  const [importing, setImporting] = useState(false)
  const [importResult, setImportResult] = useState(null)
  const [busyId, setBusyId] = useState(null)

  const openCreate = () => {
    setEditing({})
    setForm(EMPTY)
    setErrors({})
  }

  const openEdit = (medicine) => {
    setEditing(medicine)
    setErrors({})
    setForm({
      brand_name: medicine.brand_name ?? '',
      generic_name: medicine.generic_name ?? '',
      variety: medicine.variety ?? '',
      company_name: medicine.company_name ?? '',
      origin: medicine.origin ?? '',
      category: medicine.category ?? '',
      target_crops: medicine.target_crops ?? '',
      target_diseases: medicine.target_diseases ?? '',
      dosage_bn: medicine.dosage_bn ?? '',
      dosage_en: medicine.dosage_en ?? '',
      application_method_bn: medicine.application_method_bn ?? '',
      application_method_en: medicine.application_method_en ?? '',
      features_bn: medicine.features_bn ?? '',
      features_en: medicine.features_en ?? '',
      is_organic: Boolean(medicine.is_organic),
      is_featured: Boolean(medicine.is_featured),
    })
  }

  const updateField = (key, value) => {
    setForm((current) => ({ ...current, [key]: value }))
    setErrors((current) => ({ ...current, [key]: undefined }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const payload = {
      ...form,
      is_organic: form.is_organic ? 1 : 0,
      is_featured: form.is_featured ? 1 : 0,
    }

    try {
      if (editing?.id) {
        await api.put(`/admin/medicines/${editing.id}`, payload)
      } else {
        await api.post('/admin/medicines', payload)
      }

      toast.success(editing?.id ? t('common.updated') : t('common.created'))
      setEditing(null)
      reload()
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
      await api.delete(`/admin/medicines/${pendingDelete.id}`)
      toast.success(t('common.deleted'))
      setPendingDelete(null)
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const toggleFeatured = async (medicine) => {
    setBusyId(medicine.id)

    try {
      await api.put(`/admin/medicines/${medicine.id}`, {
        brand_name: medicine.brand_name,
        generic_name: medicine.generic_name,
        company_name: medicine.company_name,
        category: medicine.category,
        target_crops: medicine.target_crops,
        target_diseases: medicine.target_diseases,
        dosage_bn: medicine.dosage_bn,
        dosage_en: medicine.dosage_en,
        application_method_bn: medicine.application_method_bn,
        application_method_en: medicine.application_method_en,
        is_organic: medicine.is_organic ? 1 : 0,
        is_featured: medicine.is_featured ? 0 : 1,
      })
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setBusyId(null)
    }
  }

  const handleCsv = async (event) => {
    const file = event.target.files?.[0]

    if (csvInputRef.current) {
      csvInputRef.current.value = ''
    }

    if (!file) {
      return
    }

    setImporting(true)
    const payload = new FormData()
    payload.append('file', file)

    try {
      const { data } = await api.post('/admin/medicines/import-csv', payload)
      const result = data.data

      toast.success(t('admin.imported', { count: result.imported }))

      if (result.error_count > 0) {
        toast.error(t('admin.importErrors', { count: result.error_count }))
        setImportResult(result)
      }

      setPage(1)
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setImporting(false)
    }
  }

  const downloadTemplate = () => {
    const csv = `${CSV_COLUMNS.join(',')}\n`
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = 'medicines-template.csv'
    link.click()
    URL.revokeObjectURL(url)
  }

  return (
    <>
      <Seo title={t('admin.medicinesTitle')} noIndex />

      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-stone-900">{t('admin.medicinesTitle')}</h2>
          <p className="mt-1 text-sm text-stone-500">{t('admin.medicinesSubtitle')}</p>
        </div>

        <div className="flex flex-wrap gap-2">
          <input
            ref={csvInputRef}
            type="file"
            accept=".csv,text/csv"
            className="sr-only"
            onChange={handleCsv}
          />
          <Button
            variant="secondary"
            size="sm"
            loading={importing}
            onClick={() => csvInputRef.current?.click()}
          >
            <Upload className="size-4" />
            {t('admin.importCsv')}
          </Button>
          <Button
            variant="ghost"
            size="sm"
            onClick={downloadTemplate}
            aria-label={t('admin.downloadTemplate')}
            title={t('admin.downloadTemplate')}
          >
            <Download className="size-4" />
          </Button>
          <Button size="sm" onClick={openCreate}>
            <Plus className="size-4" />
            {t('admin.newMedicine')}
          </Button>
        </div>
      </div>

      <p className="mt-2 text-xs text-stone-500">{t('admin.csvHint')}</p>

      <form
        onSubmit={(event) => {
          event.preventDefault()
          setAppliedSearch(search.trim())
          setPage(1)
        }}
        className="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_180px_170px_auto]"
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
          {MEDICINE_CATEGORIES.map((value) => (
            <option key={value} value={value}>
              {t(`medicineCategories.${value}`)}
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
            {medicines.map((medicine) => (
              <div key={medicine.id} className="surface-card p-4">
                <div className="flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="text-sm font-semibold break-words text-stone-900">
                      {medicine.brand_name}
                    </p>
                    <p className="text-xs text-stone-500">{medicine.generic_name}</p>
                    <div className="mt-1.5 flex flex-wrap gap-1.5">
                      <Badge tone="sky">
                        {t(`medicineCategories.${medicine.category}`)}
                      </Badge>
                      {medicine.is_organic && (
                        <Badge tone="brand">{t('medicines.organic')}</Badge>
                      )}
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={() => toggleFeatured(medicine)}
                    disabled={busyId === medicine.id}
                    className={`inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1.5 text-xs font-semibold transition ${
                      medicine.is_featured
                        ? 'bg-harvest-100 text-harvest-600'
                        : 'bg-stone-100 text-stone-500 hover:bg-stone-200'
                    }`}
                  >
                    <Star
                      className={`size-3.5 ${medicine.is_featured ? 'fill-current' : ''}`}
                    />
                    {medicine.is_featured ? t('common.yes') : t('common.no')}
                  </button>
                </div>

                <p className="mt-2.5 text-xs text-stone-600">
                  <span className="text-stone-400">{t('medicines.company')}: </span>
                  {medicine.company_name}
                </p>

                <div className="mt-3 flex flex-wrap gap-1.5">
                  <Button
                    variant="secondary"
                    size="sm"
                    onClick={() => openEdit(medicine)}
                  >
                    <Pencil className="size-4" />
                    {t('common.edit')}
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    className="text-red-600 hover:bg-red-50"
                    onClick={() => setPendingDelete(medicine)}
                  >
                    <Trash2 className="size-4" />
                    {t('common.delete')}
                  </Button>
                </div>
              </div>
            ))}

            {medicines.length === 0 && (
              <div className="surface-card p-8 text-center text-sm text-stone-500">
                {t('common.noResults')}
              </div>
            )}

            <Pagination meta={meta} onPageChange={setPage} />
          </div>

          <div className="mt-4 hidden overflow-hidden rounded-2xl border border-stone-200 bg-white lg:block">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[720px] text-left text-sm">
              <thead className="border-b border-stone-200 bg-stone-50 text-[11px] font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                  <th className="px-4 py-3">{t('admin.brand')}</th>
                  <th className="px-4 py-3">{t('medicines.company')}</th>
                  <th className="px-4 py-3">{t('marketplace.category')}</th>
                  <th className="px-4 py-3">{t('admin.featured')}</th>
                  <th className="px-4 py-3 text-right">{t('common.edit')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {medicines.map((medicine) => (
                  <tr key={medicine.id} className="align-top hover:bg-stone-50/60">
                    <td className="px-4 py-3">
                      <p className="font-semibold text-stone-900">{medicine.brand_name}</p>
                      <p className="text-xs text-stone-500">{medicine.generic_name}</p>
                      {medicine.is_organic && (
                        <Badge tone="brand" className="mt-1">
                          {t('medicines.organic')}
                        </Badge>
                      )}
                    </td>
                    <td className="px-4 py-3 text-xs text-stone-600">
                      {medicine.company_name}
                    </td>
                    <td className="px-4 py-3">
                      <Badge tone="sky">
                        {t(`medicineCategories.${medicine.category}`)}
                      </Badge>
                    </td>
                    <td className="px-4 py-3">
                      <button
                        type="button"
                        onClick={() => toggleFeatured(medicine)}
                        disabled={busyId === medicine.id}
                        className={`inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold transition ${
                          medicine.is_featured
                            ? 'bg-harvest-100 text-harvest-600'
                            : 'bg-stone-100 text-stone-500 hover:bg-stone-200'
                        }`}
                      >
                        <Star
                          className={`size-3.5 ${medicine.is_featured ? 'fill-current' : ''}`}
                        />
                        {medicine.is_featured ? t('common.yes') : t('common.no')}
                      </button>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end gap-1">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => openEdit(medicine)}
                          aria-label={`${t('common.edit')}: ${medicine.brand_name}`}
                          title={t('common.edit')}
                        >
                          <Pencil className="size-4" />
                        </Button>
                        <Button
                          variant="ghost"
                          size="sm"
                          className="text-red-600 hover:bg-red-50"
                          onClick={() => setPendingDelete(medicine)}
                          aria-label={`${t('common.delete')}: ${medicine.brand_name}`}
                          title={t('common.delete')}
                        >
                          <Trash2 className="size-4" />
                        </Button>
                      </div>
                    </td>
                  </tr>
                ))}
                {medicines.length === 0 && (
                  <tr>
                    <td colSpan={5} className="px-4 py-10 text-center text-sm text-stone-500">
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
        open={Boolean(editing)}
        onClose={() => setEditing(null)}
        title={editing?.id ? t('admin.editMedicine') : t('admin.newMedicine')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setEditing(null)}>
              {t('common.cancel')}
            </Button>
            <Button type="submit" form="medicine-form" loading={saving}>
              {t('common.save')}
            </Button>
          </>
        }
      >
        <form id="medicine-form" onSubmit={handleSubmit} className="grid grid-cols-1 gap-3">
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field label={t('admin.brand')} htmlFor="brand_name" required error={errors.brand_name?.[0]}>
              <Input
                id="brand_name"
                value={form.brand_name}
                onChange={(event) => updateField('brand_name', event.target.value)}
                invalid={Boolean(errors.brand_name)}
              />
            </Field>
            <Field label={t('medicines.generic')} htmlFor="generic_name" required error={errors.generic_name?.[0]}>
              <Input
                id="generic_name"
                value={form.generic_name}
                onChange={(event) => updateField('generic_name', event.target.value)}
                invalid={Boolean(errors.generic_name)}
              />
            </Field>
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <Field label={t('medicines.company')} htmlFor="company_name" required error={errors.company_name?.[0]}>
              <Input
                id="company_name"
                value={form.company_name}
                onChange={(event) => updateField('company_name', event.target.value)}
                invalid={Boolean(errors.company_name)}
              />
            </Field>
            <Field label={t('marketplace.category')} htmlFor="medicine-category" required error={errors.category?.[0]}>
              <Select
                id="medicine-category"
                value={form.category}
                onChange={(event) => updateField('category', event.target.value)}
                invalid={Boolean(errors.category)}
              >
                <option value="">—</option>
                {MEDICINE_CATEGORIES.map((value) => (
                  <option key={value} value={value}>
                    {t(`medicineCategories.${value}`)}
                  </option>
                ))}
              </Select>
            </Field>
          </div>

          {form.category === 'seed' && (
            <>
              <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field label={t('medicines.variety')} htmlFor="variety" error={errors.variety?.[0]}>
                  <Input
                    id="variety"
                    value={form.variety}
                    onChange={(event) => updateField('variety', event.target.value)}
                    invalid={Boolean(errors.variety)}
                  />
                </Field>
                <Field label={t('medicines.origin')} htmlFor="origin" error={errors.origin?.[0]}>
                  <Input
                    id="origin"
                    value={form.origin}
                    onChange={(event) => updateField('origin', event.target.value)}
                    invalid={Boolean(errors.origin)}
                  />
                </Field>
              </div>

              <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field label={`${t('medicines.features')} (বাংলা)`} htmlFor="features_bn" error={errors.features_bn?.[0]}>
                  <Textarea
                    id="features_bn"
                    rows={4}
                    value={form.features_bn}
                    onChange={(event) => updateField('features_bn', event.target.value)}
                  />
                </Field>
                <Field label={`${t('medicines.features')} (English)`} htmlFor="features_en" error={errors.features_en?.[0]}>
                  <Textarea
                    id="features_en"
                    rows={4}
                    value={form.features_en}
                    onChange={(event) => updateField('features_en', event.target.value)}
                  />
                </Field>
              </div>
            </>
          )}

          <Field label={t('medicines.targets')} htmlFor="target_crops" required error={errors.target_crops?.[0]}>
            <Input
              id="target_crops"
              value={form.target_crops}
              onChange={(event) => updateField('target_crops', event.target.value)}
              invalid={Boolean(errors.target_crops)}
            />
          </Field>

          <Field label={t(form.category === 'seed' ? 'medicines.diseaseNote' : 'medicines.diseases')} htmlFor="target_diseases" required error={errors.target_diseases?.[0]}>
            <Input
              id="target_diseases"
              value={form.target_diseases}
              onChange={(event) => updateField('target_diseases', event.target.value)}
              invalid={Boolean(errors.target_diseases)}
            />
          </Field>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field label={`${t(form.category === 'seed' ? 'medicines.seedRate' : 'medicines.dosage')} (বাংলা)`} htmlFor="dosage_bn" required error={errors.dosage_bn?.[0]}>
              <Textarea
                id="dosage_bn"
                rows={3}
                value={form.dosage_bn}
                onChange={(event) => updateField('dosage_bn', event.target.value)}
              />
            </Field>
            <Field label={`${t(form.category === 'seed' ? 'medicines.seedRate' : 'medicines.dosage')} (English)`} htmlFor="dosage_en" required error={errors.dosage_en?.[0]}>
              <Textarea
                id="dosage_en"
                rows={3}
                value={form.dosage_en}
                onChange={(event) => updateField('dosage_en', event.target.value)}
              />
            </Field>
          </div>

          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field label={`${t(form.category === 'seed' ? 'medicines.sowing' : 'medicines.application')} (বাংলা)`} htmlFor="method_bn">
              <Textarea
                id="method_bn"
                rows={3}
                value={form.application_method_bn}
                onChange={(event) => updateField('application_method_bn', event.target.value)}
              />
            </Field>
            <Field label={`${t(form.category === 'seed' ? 'medicines.sowing' : 'medicines.application')} (English)`} htmlFor="method_en">
              <Textarea
                id="method_en"
                rows={3}
                value={form.application_method_en}
                onChange={(event) => updateField('application_method_en', event.target.value)}
              />
            </Field>
          </div>

          <div className="flex flex-wrap gap-6 rounded-xl bg-stone-50 px-3 py-2.5">
            <Toggle
              checked={form.is_organic}
              onChange={(checked) => updateField('is_organic', checked)}
              label={t('medicines.organicOnly')}
            />
            <Toggle
              checked={form.is_featured}
              onChange={(checked) => updateField('is_featured', checked)}
              label={t('admin.featured')}
            />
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
        <p className="text-sm text-stone-600">{pendingDelete?.brand_name}</p>
      </Modal>

      <Modal
        open={Boolean(importResult)}
        onClose={() => setImportResult(null)}
        title={t('admin.importResult')}
        footer={
          <Button variant="secondary" onClick={() => setImportResult(null)}>
            {t('common.close')}
          </Button>
        }
      >
        <p className="text-sm font-semibold text-stone-800">
          {t('admin.imported', { count: importResult?.imported ?? 0 })}
        </p>
        <p className="mt-1 text-xs font-semibold text-red-700">
          {t('admin.importErrors', { count: importResult?.error_count ?? 0 })}
        </p>
        <ul className="mt-3 list-disc space-y-1 rounded-xl bg-stone-50 p-3 pl-7 text-xs leading-relaxed text-stone-700">
          {(importResult?.errors ?? []).map((message, index) => (
            <li key={`${index}-${message}`}>{message}</li>
          ))}
        </ul>
      </Modal>
    </>
  )
}
