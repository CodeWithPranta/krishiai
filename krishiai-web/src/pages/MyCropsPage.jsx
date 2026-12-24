import {
  CalendarDays,
  ChevronDown,
  ChevronUp,
  Coins,
  Pencil,
  Plus,
  Ruler,
  Sprout,
  Trash2,
  TrendingDown,
  TrendingUp,
  Wallet,
} from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useSearchParams } from 'react-router-dom'
import Seo from '../components/Seo'
import {
  Badge,
  Button,
  EmptyState,
  Field,
  Input,
  Modal,
  Select,
  Spinner,
  Textarea,
} from '../components/ui'
import { useToast } from '../contexts/toast-context'
import { useApi } from '../hooks/useApi'
import { api, apiError } from '../lib/api'
import {
  CROP_EXPENSE_CATEGORIES,
  CROP_SALE_UNITS,
  CROP_STATUSES,
  LAND_AREA_UNITS,
} from '../lib/constants'
import {
  formatDate,
  formatNumber,
  formatPrice,
  formatYear,
  toDateInputValue,
  toEnglishDigits,
} from '../lib/format'

const CATEGORY_TONES = {
  seed: 'brand',
  land_preparation: 'amber',
  fertilizer: 'sky',
  pesticide: 'red',
  irrigation: 'sky',
  labor: 'stone',
  harvest: 'amber',
  other: 'stone',
}

const DELETE_COPY = {
  crop: {
    title: 'myCrops.deleteCrop',
    confirm: 'myCrops.deleteCropConfirm',
    path: (id) => `/my-crops/${id}`,
  },
  expense: {
    title: 'myCrops.deleteExpense',
    confirm: 'myCrops.deleteExpenseConfirm',
    path: (id) => `/my-crops/expenses/${id}`,
  },
  sale: {
    title: 'myCrops.deleteSale',
    confirm: 'myCrops.deleteSaleConfirm',
    path: (id) => `/my-crops/sales/${id}`,
  },
}

const fieldError = (errors, key) => errors?.[key]?.[0]

const signedPrice = (value, language) => {
  const amount = Number(value) || 0
  const formatted = formatPrice(Math.abs(amount), language)

  return amount < 0 ? `−${formatted}` : formatted
}

const defaultEntryDate = (year) => {
  const today = toDateInputValue()

  if (!year || today.startsWith(`${year}-`)) {
    return today
  }

  return `${year}-01-01`
}

export default function MyCropsPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()
  const [searchParams, setSearchParams] = useSearchParams()

  const rawYear = searchParams.get('year') ?? ''
  const year = /^\d{4}$/.test(rawYear) ? rawYear : ''

  const { data, loading, error, reload } = useApi(
    `my-crops|${year}`,
    async (signal) => {
      const { data: payload } = await api.get('/my-crops', {
        params: year ? { year } : undefined,
        signal,
      })

      return {
        crops: payload.data ?? [],
        summary: payload.summary ?? {
          total_expenses: 0,
          total_sales: 0,
          profit: 0,
        },
        years: payload.years ?? [],
      }
    },
  )

  const crops = data?.crops ?? []
  const summary = data?.summary ?? {
    total_expenses: 0,
    total_sales: 0,
    profit: 0,
  }
  const years = data?.years ?? []

  const yearOptions = [
    ...new Set([...(year ? [Number(year)] : []), ...years]),
  ].sort((a, b) => b - a)

  const [expandedCropId, setExpandedCropId] = useState(null)
  const [refreshToken, setRefreshToken] = useState(0)
  const [cropForm, setCropForm] = useState(null)
  const [expenseForm, setExpenseForm] = useState(null)
  const [saleForm, setSaleForm] = useState(null)
  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const refreshLedger = () => {
    setRefreshToken((value) => value + 1)
    reload()
  }

  const changeYear = (nextYear) => {
    const params = new URLSearchParams(searchParams)

    if (nextYear) {
      params.set('year', nextYear)
    } else {
      params.delete('year')
    }

    setSearchParams(params, { replace: true })
    setExpandedCropId(null)
  }

  const closeDelete = () => {
    if (!deleting) {
      setPendingDelete(null)
    }
  }

  const handleDelete = async () => {
    if (!pendingDelete) {
      return
    }

    setDeleting(true)

    try {
      await api.delete(DELETE_COPY[pendingDelete.kind].path(pendingDelete.id))
      toast.success(t('common.deleted'))

      if (
        pendingDelete.kind === 'crop' &&
        expandedCropId === pendingDelete.id
      ) {
        setExpandedCropId(null)
      }

      setPendingDelete(null)
      refreshLedger()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setDeleting(false)
    }
  }

  const deleteCopy = pendingDelete ? DELETE_COPY[pendingDelete.kind] : null
  const isLoss = summary.profit < 0
  const formattedYear = year ? formatYear(year, language) : ''

  return (
    <>
      <Seo title={t('myCrops.title')} noIndex />

      <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div className="min-w-0">
            <h1 className="text-2xl font-extrabold text-stone-900">
              {t('myCrops.title')}
            </h1>
            <p className="mt-1 text-sm text-stone-500">
              {t('myCrops.subtitle')}
            </p>
          </div>

          <Button
            onClick={() => setCropForm({ crop: null })}
            className="shrink-0"
          >
            <Plus className="size-4" />
            {t('myCrops.addCrop')}
          </Button>
        </div>

        <div className="mt-5 flex flex-wrap items-end justify-between gap-3">
          <Field
            label={t('myCrops.year')}
            htmlFor="my-crops-year"
            className="w-40"
          >
            <Select
              id="my-crops-year"
              value={year}
              onChange={(event) => changeYear(event.target.value)}
            >
              <option value="">{t('myCrops.allYears')}</option>
              {yearOptions.map((option) => (
                <option key={option} value={String(option)}>
                  {formatYear(option, language)}
                </option>
              ))}
            </Select>
          </Field>

          {!loading && !error && (
            <p className="pb-2 text-xs text-stone-500">
              {year
                ? t('myCrops.yearOnlyHint', { year: formattedYear })
                : t('myCrops.allTimeHint')}
            </p>
          )}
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
        ) : (
          <>
            <div className="mt-5 grid gap-3 sm:grid-cols-3">
              <SummaryCard
                icon={Wallet}
                label={t('myCrops.totalExpenses')}
                value={formatPrice(summary.total_expenses, language)}
                tone="stone"
              />
              <SummaryCard
                icon={Coins}
                label={t('myCrops.totalSales')}
                value={formatPrice(summary.total_sales, language)}
                tone="brand"
              />
              <SummaryCard
                icon={isLoss ? TrendingDown : TrendingUp}
                label={t('myCrops.netProfit')}
                value={signedPrice(summary.profit, language)}
                tone={isLoss ? 'red' : 'brand'}
                valueClassName={isLoss ? 'text-red-600' : 'text-brand-700'}
              />
            </div>

            {crops.length === 0 ? (
              <div className="mt-5">
                <EmptyState
                  icon={Sprout}
                  title={
                    year
                      ? t('myCrops.emptyYear', { year: formattedYear })
                      : t('myCrops.empty')
                  }
                  text={year ? undefined : t('myCrops.emptyHint')}
                  action={
                    year ? (
                      <Button variant="secondary" onClick={() => changeYear('')}>
                        {t('myCrops.clearYear')}
                      </Button>
                    ) : (
                      <Button onClick={() => setCropForm({ crop: null })}>
                        <Plus className="size-4" />
                        {t('myCrops.emptyCta')}
                      </Button>
                    )
                  }
                />
              </div>
            ) : (
              <div className="mt-4 space-y-3">
                {crops.map((crop) => (
                  <CropCard
                    key={crop.id}
                    crop={crop}
                    year={year}
                    language={language}
                    expanded={expandedCropId === crop.id}
                    refreshToken={refreshToken}
                    onToggle={() =>
                      setExpandedCropId((current) =>
                        current === crop.id ? null : crop.id,
                      )
                    }
                    onEdit={() => setCropForm({ crop })}
                    onDelete={() =>
                      setPendingDelete({
                        kind: 'crop',
                        id: crop.id,
                        label: crop.crop_name,
                      })
                    }
                    onAddExpense={() =>
                      setExpenseForm({ cropId: crop.id, expense: null })
                    }
                    onEditExpense={(expense) =>
                      setExpenseForm({ cropId: crop.id, expense })
                    }
                    onDeleteExpense={(expense) =>
                      setPendingDelete({
                        kind: 'expense',
                        id: expense.id,
                        label: expense.item_name,
                      })
                    }
                    onAddSale={() =>
                      setSaleForm({ cropId: crop.id, sale: null })
                    }
                    onEditSale={(sale) =>
                      setSaleForm({ cropId: crop.id, sale })
                    }
                    onDeleteSale={(sale) =>
                      setPendingDelete({
                        kind: 'sale',
                        id: sale.id,
                        label: formatPrice(sale.amount, language),
                      })
                    }
                  />
                ))}
              </div>
            )}
          </>
        )}
      </div>

      {cropForm && (
        <CropFormModal
          key={cropForm.crop?.id ?? 'new'}
          crop={cropForm.crop}
          onClose={() => setCropForm(null)}
          onSaved={() => {
            setCropForm(null)
            refreshLedger()
          }}
        />
      )}

      {expenseForm && (
        <ExpenseFormModal
          key={`${expenseForm.cropId}-${expenseForm.expense?.id ?? 'new'}`}
          cropId={expenseForm.cropId}
          expense={expenseForm.expense}
          defaultDate={defaultEntryDate(year)}
          onClose={() => setExpenseForm(null)}
          onSaved={() => {
            setExpenseForm(null)
            refreshLedger()
          }}
        />
      )}

      {saleForm && (
        <SaleFormModal
          key={`${saleForm.cropId}-${saleForm.sale?.id ?? 'new'}`}
          cropId={saleForm.cropId}
          sale={saleForm.sale}
          defaultDate={defaultEntryDate(year)}
          onClose={() => setSaleForm(null)}
          onSaved={() => {
            setSaleForm(null)
            refreshLedger()
          }}
        />
      )}

      <Modal
        open={Boolean(pendingDelete)}
        onClose={closeDelete}
        title={deleteCopy ? t(deleteCopy.title) : ''}
        footer={
          <>
            <Button variant="secondary" onClick={closeDelete}>
              {t('common.cancel')}
            </Button>
            <Button variant="danger" loading={deleting} onClick={handleDelete}>
              {t('common.delete')}
            </Button>
          </>
        }
      >
        {deleteCopy && (
          <p className="text-sm text-stone-600">{t(deleteCopy.confirm)}</p>
        )}
        {pendingDelete?.label && (
          <p className="mt-2 text-sm font-semibold break-words text-stone-900">
            {pendingDelete.label}
          </p>
        )}
      </Modal>
    </>
  )
}

function SummaryCard({ icon: Icon, label, value, tone = 'brand', valueClassName = 'text-stone-900' }) {
  const tones = {
    brand: 'bg-brand-50 text-brand-700',
    red: 'bg-red-50 text-red-600',
    stone: 'bg-stone-100 text-stone-600',
  }

  return (
    <div className="surface-card flex items-center gap-3 p-4">
      <div className={`shrink-0 rounded-xl p-2.5 ${tones[tone]}`}>
        <Icon className="size-5" />
      </div>
      <div className="min-w-0">
        <p className="text-[11px] font-semibold tracking-wide text-stone-500 uppercase">
          {label}
        </p>
        <p className={`mt-0.5 text-lg font-bold break-words sm:text-xl ${valueClassName}`}>
          {value}
        </p>
      </div>
    </div>
  )
}

function RowAction({ label, onClick, icon: Icon, danger = false }) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={label}
      title={label}
      className={`rounded-lg p-1.5 transition ${
        danger
          ? 'text-red-600 hover:bg-red-50'
          : 'text-stone-500 hover:bg-stone-200/70 hover:text-stone-800'
      }`}
    >
      <Icon className="size-4" />
    </button>
  )
}

function CropCard({
  crop,
  year,
  language,
  expanded,
  refreshToken,
  onToggle,
  onEdit,
  onDelete,
  onAddExpense,
  onEditExpense,
  onDeleteExpense,
  onAddSale,
  onEditSale,
  onDeleteSale,
}) {
  const { t } = useTranslation()
  const isLoss = crop.profit < 0

  return (
    <div className="surface-card overflow-hidden">
      <div className="p-4">
        <div className="flex items-start justify-between gap-3">
          <div className="flex min-w-0 items-start gap-3">
            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
              <Sprout className="size-5" />
            </div>
            <div className="min-w-0">
              <h2 className="text-base font-bold break-words text-stone-900">
                {crop.crop_name}
              </h2>
              {crop.variety && (
                <p className="text-xs break-words text-stone-500">
                  {t('myCrops.variety')}: {crop.variety}
                </p>
              )}
            </div>
          </div>

          <Badge
            tone={crop.status === 'active' ? 'brand' : 'stone'}
            className="shrink-0"
          >
            {crop.status === 'active'
              ? t('myCrops.active')
              : t('myCrops.harvested')}
          </Badge>
        </div>

        {(crop.land_area !== null || crop.planting_date) && (
          <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-600">
            {crop.land_area !== null && (
              <span className="inline-flex items-center gap-1.5">
                <Ruler className="size-3.5 shrink-0 text-stone-400" />
                {formatNumber(crop.land_area, language)}{' '}
                {t(`myCrops.landUnits.${crop.land_area_unit}`)}
              </span>
            )}
            {crop.planting_date && (
              <span className="inline-flex items-center gap-1.5">
                <CalendarDays className="size-3.5 shrink-0 text-stone-400" />
                {t('myCrops.plantingDate')}:{' '}
                {formatDate(crop.planting_date, language)}
              </span>
            )}
          </div>
        )}

        <div className="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-stone-50 p-3 text-center">
          <div className="min-w-0">
            <p className="text-[10px] font-semibold tracking-wide text-stone-500 uppercase">
              {t('myCrops.expenses')}
            </p>
            <p className="mt-0.5 text-xs leading-tight font-bold break-words text-stone-900 sm:text-sm">
              {formatPrice(crop.total_expenses, language)}
            </p>
          </div>
          <div className="min-w-0">
            <p className="text-[10px] font-semibold tracking-wide text-stone-500 uppercase">
              {t('myCrops.sales')}
            </p>
            <p className="mt-0.5 text-xs leading-tight font-bold break-words text-brand-700 sm:text-sm">
              {formatPrice(crop.total_sales, language)}
            </p>
          </div>
          <div className="min-w-0">
            <p className="text-[10px] font-semibold tracking-wide text-stone-500 uppercase">
              {isLoss ? t('myCrops.loss') : t('myCrops.profit')}
            </p>
            <p
              className={`mt-0.5 text-xs leading-tight font-bold break-words sm:text-sm ${
                isLoss ? 'text-red-600' : 'text-brand-700'
              }`}
            >
              {signedPrice(crop.profit, language)}
            </p>
          </div>
        </div>

        <div className="mt-3 flex flex-wrap items-center gap-1.5">
          <Button
            variant={expanded ? 'primary' : 'secondary'}
            size="sm"
            onClick={onToggle}
            aria-expanded={expanded}
            aria-controls={`crop-ledger-${crop.id}`}
          >
            {expanded ? (
              <ChevronUp className="size-4" />
            ) : (
              <ChevronDown className="size-4" />
            )}
            {expanded ? t('myCrops.closeLedger') : t('myCrops.openLedger')}
          </Button>
          <Button variant="ghost" size="sm" onClick={onEdit}>
            <Pencil className="size-4" />
            {t('common.edit')}
          </Button>
          <Button
            variant="ghost"
            size="sm"
            className="text-red-600 hover:bg-red-50"
            onClick={onDelete}
          >
            <Trash2 className="size-4" />
            {t('common.delete')}
          </Button>
        </div>
      </div>

      {expanded && (
        <div
          id={`crop-ledger-${crop.id}`}
          className="border-t border-stone-200 bg-white p-4"
        >
          <CropLedgerPanel
            crop={crop}
            year={year}
            language={language}
            refreshToken={refreshToken}
            onAddExpense={onAddExpense}
            onEditExpense={onEditExpense}
            onDeleteExpense={onDeleteExpense}
            onAddSale={onAddSale}
            onEditSale={onEditSale}
            onDeleteSale={onDeleteSale}
          />
        </div>
      )}
    </div>
  )
}

function CropLedgerPanel({
  crop,
  year,
  language,
  refreshToken,
  onAddExpense,
  onEditExpense,
  onDeleteExpense,
  onAddSale,
  onEditSale,
  onDeleteSale,
}) {
  const { t } = useTranslation()

  const { data: detail, loading, error, reload } = useApi(
    `my-crop|${crop.id}|${refreshToken}`,
    async (signal) => {
      const { data: payload } = await api.get(`/my-crops/${crop.id}`, {
        signal,
      })

      return payload.data
    },
  )

  if (loading) {
    return <Spinner className="py-8" />
  }

  if (error) {
    return (
      <div className="py-6 text-center">
        <p className="text-sm font-medium text-red-700">{error}</p>
        <Button variant="secondary" size="sm" className="mt-3" onClick={reload}>
          {t('common.retry')}
        </Button>
      </div>
    )
  }

  const matchesYear = (date) => !year || String(date ?? '').startsWith(`${year}-`)
  const expenses = (detail?.expenses ?? []).filter((entry) =>
    matchesYear(entry.expense_date),
  )
  const sales = (detail?.sales ?? []).filter((entry) =>
    matchesYear(entry.sale_date),
  )
  const expenseTotal = expenses.reduce(
    (total, entry) => total + (Number(entry.cost) || 0),
    0,
  )
  const salesTotal = sales.reduce(
    (total, entry) => total + (Number(entry.amount) || 0),
    0,
  )

  return (
    <>
      {year && (
        <p className="mb-4 rounded-xl bg-stone-50 px-3 py-2 text-xs text-stone-600">
          {t('myCrops.yearOnlyHint', {
            year: formatYear(year, language),
          })}
        </p>
      )}

      <div className="grid gap-4 lg:grid-cols-2">
        <div className="rounded-2xl border border-stone-200 p-3 sm:p-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="min-w-0">
              <h3 className="flex items-center gap-1.5 text-sm font-bold text-stone-900">
                <Wallet className="size-4 text-stone-400" />
                {t('myCrops.expenses')}
              </h3>
              <p className="mt-0.5 text-xs text-stone-500">
                {formatPrice(expenseTotal, language)}
              </p>
            </div>
            <Button variant="secondary" size="sm" onClick={onAddExpense}>
              <Plus className="size-4" />
              {t('myCrops.addExpense')}
            </Button>
          </div>

          {expenses.length === 0 ? (
            <p className="mt-3 rounded-xl border border-dashed border-stone-200 px-3 py-4 text-center text-xs text-stone-500">
              {t('myCrops.noExpenses')}
            </p>
          ) : (
            <ul className="mt-3 space-y-2">
              {expenses.map((expense) => (
                <li
                  key={expense.id}
                  className="rounded-xl border border-stone-100 bg-stone-50/70 p-3"
                >
                  <div className="flex items-start justify-between gap-2">
                    <div className="min-w-0 flex-1">
                      <div className="flex flex-wrap items-center gap-1.5">
                        <Badge
                          tone={CATEGORY_TONES[expense.category] ?? 'stone'}
                        >
                          {t(`myCrops.categories.${expense.category}`)}
                        </Badge>
                        <p className="text-sm font-semibold break-words text-stone-900">
                          {expense.item_name}
                        </p>
                      </div>
                      <p className="mt-1 text-xs text-stone-500">
                        {formatDate(expense.expense_date, language)}
                      </p>
                      {expense.notes && (
                        <p className="mt-1 text-xs break-words text-stone-500">
                          {expense.notes}
                        </p>
                      )}
                    </div>

                    <div className="flex shrink-0 flex-col items-end gap-1">
                      <span className="text-sm font-bold whitespace-nowrap text-stone-900">
                        {formatPrice(expense.cost, language)}
                      </span>
                      <div className="flex items-center gap-0.5">
                        <RowAction
                          label={t('common.edit')}
                          icon={Pencil}
                          onClick={() => onEditExpense(expense)}
                        />
                        <RowAction
                          label={t('myCrops.deleteExpense')}
                          icon={Trash2}
                          danger
                          onClick={() => onDeleteExpense(expense)}
                        />
                      </div>
                    </div>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </div>

        <div className="rounded-2xl border border-stone-200 p-3 sm:p-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div className="min-w-0">
              <h3 className="flex items-center gap-1.5 text-sm font-bold text-stone-900">
                <Coins className="size-4 text-stone-400" />
                {t('myCrops.sales')}
              </h3>
              <p className="mt-0.5 text-xs text-stone-500">
                {formatPrice(salesTotal, language)}
              </p>
            </div>
            <Button variant="secondary" size="sm" onClick={onAddSale}>
              <Plus className="size-4" />
              {t('myCrops.addSale')}
            </Button>
          </div>

          {sales.length === 0 ? (
            <p className="mt-3 rounded-xl border border-dashed border-stone-200 px-3 py-4 text-center text-xs text-stone-500">
              {t('myCrops.noSales')}
            </p>
          ) : (
            <ul className="mt-3 space-y-2">
              {sales.map((sale) => (
                <li
                  key={sale.id}
                  className="rounded-xl border border-stone-100 bg-stone-50/70 p-3"
                >
                  <div className="flex items-start justify-between gap-2">
                    <div className="min-w-0 flex-1">
                      <p className="text-xs font-medium text-stone-500">
                        {formatDate(sale.sale_date, language)}
                      </p>
                      {sale.quantity !== null && (
                        <p className="mt-1 text-xs break-words text-stone-600">
                          {formatNumber(sale.quantity, language)}{' '}
                          {t(`myCrops.saleUnits.${sale.unit}`)}
                          {sale.unit_price !== null && (
                            <>
                              {' · '}
                              {formatPrice(sale.unit_price, language)}{' '}
                              {t('common.perUnit', {
                                unit: t(`myCrops.saleUnits.${sale.unit}`),
                              })}
                            </>
                          )}
                        </p>
                      )}
                      {sale.notes && (
                        <p className="mt-1 text-xs break-words text-stone-500">
                          {sale.notes}
                        </p>
                      )}
                    </div>

                    <div className="flex shrink-0 flex-col items-end gap-1">
                      <span className="text-sm font-bold whitespace-nowrap text-brand-700">
                        {formatPrice(sale.amount, language)}
                      </span>
                      <div className="flex items-center gap-0.5">
                        <RowAction
                          label={t('common.edit')}
                          icon={Pencil}
                          onClick={() => onEditSale(sale)}
                        />
                        <RowAction
                          label={t('myCrops.deleteSale')}
                          icon={Trash2}
                          danger
                          onClick={() => onDeleteSale(sale)}
                        />
                      </div>
                    </div>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </>
  )
}

function CropFormModal({ crop, onClose, onSaved }) {
  const { t } = useTranslation()
  const toast = useToast()

  const [form, setForm] = useState(() => ({
    crop_name: crop?.crop_name ?? '',
    variety: crop?.variety ?? '',
    land_area:
      crop?.land_area === null || crop?.land_area === undefined
        ? ''
        : String(crop.land_area),
    land_area_unit: crop?.land_area_unit ?? 'decimal',
    planting_date: crop?.planting_date ?? '',
    status: crop?.status ?? 'active',
  }))
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const updateField = (field, value) => {
    setForm((current) => ({ ...current, [field]: value }))
    setErrors((current) => ({ ...current, [field]: undefined }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()

    const nextErrors = {}
    const cropName = form.crop_name.trim()
    const rawArea = form.land_area.trim()
    const landArea = rawArea === '' ? null : Number(rawArea)
    const areaIsValid =
      rawArea === '' || (Number.isFinite(landArea) && landArea >= 0)

    if (!cropName) {
      nextErrors.crop_name = [t('validation.required')]
    }

    if (!areaIsValid) {
      nextErrors.land_area = [t('myCrops.invalidNumber')]
    }

    if (areaIsValid && landArea !== null && !form.land_area_unit) {
      nextErrors.land_area_unit = [t('validation.required')]
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors)
      return
    }

    const payload = {
      crop_name: cropName,
      variety: form.variety.trim() || null,
      land_area: areaIsValid ? landArea : null,
      land_area_unit:
        areaIsValid && landArea !== null ? form.land_area_unit : null,
      planting_date: form.planting_date || null,
      status: form.status,
    }

    setSaving(true)

    try {
      if (crop?.id) {
        await api.put(`/my-crops/${crop.id}`, payload)
      } else {
        await api.post('/my-crops', payload)
      }

      toast.success(crop?.id ? t('common.updated') : t('common.created'))
      onSaved()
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

  return (
    <Modal
      open
      onClose={onClose}
      title={crop?.id ? t('myCrops.editCrop') : t('myCrops.newCrop')}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            {t('common.cancel')}
          </Button>
          <Button type="submit" form="crop-form" loading={saving}>
            {t('common.save')}
          </Button>
        </>
      }
    >
      <form
        id="crop-form"
        onSubmit={handleSubmit}
        noValidate
        className="space-y-4"
      >
        <Field
          label={t('myCrops.cropName')}
          htmlFor="crop_name"
          required
          error={fieldError(errors, 'crop_name')}
        >
          <Input
            id="crop_name"
            value={form.crop_name}
            onChange={(event) => updateField('crop_name', event.target.value)}
            invalid={Boolean(errors.crop_name)}
            maxLength={100}
            placeholder={t('myCrops.cropNamePlaceholder')}
            autoComplete="off"
          />
        </Field>

        <Field
          label={t('myCrops.variety')}
          htmlFor="crop_variety"
          error={fieldError(errors, 'variety')}
        >
          <Input
            id="crop_variety"
            value={form.variety}
            onChange={(event) => updateField('variety', event.target.value)}
            invalid={Boolean(errors.variety)}
            maxLength={100}
            placeholder={t('myCrops.varietyPlaceholder')}
            autoComplete="off"
          />
        </Field>

        <div className="grid gap-4 sm:grid-cols-2">
          <Field
            label={t('myCrops.landArea')}
            htmlFor="crop_land_area"
            error={fieldError(errors, 'land_area')}
          >
            <Input
              id="crop_land_area"
              type="text"
              inputMode="decimal"
              value={form.land_area}
              onChange={(event) =>
                updateField('land_area', toEnglishDigits(event.target.value))
              }
              invalid={Boolean(errors.land_area)}
              placeholder="0"
              autoComplete="off"
            />
          </Field>

          <Field
            label={t('myCrops.landAreaUnit')}
            htmlFor="crop_land_area_unit"
            error={fieldError(errors, 'land_area_unit')}
          >
            <Select
              id="crop_land_area_unit"
              value={form.land_area_unit}
              onChange={(event) =>
                updateField('land_area_unit', event.target.value)
              }
              invalid={Boolean(errors.land_area_unit)}
            >
              {LAND_AREA_UNITS.map((unit) => (
                <option key={unit} value={unit}>
                  {t(`myCrops.landUnits.${unit}`)}
                </option>
              ))}
            </Select>
          </Field>
        </div>

        <div className="grid gap-4 sm:grid-cols-2">
          <Field
            label={t('myCrops.plantingDate')}
            htmlFor="crop_planting_date"
            error={fieldError(errors, 'planting_date')}
          >
            <Input
              id="crop_planting_date"
              type="date"
              value={form.planting_date}
              onChange={(event) =>
                updateField('planting_date', event.target.value)
              }
              invalid={Boolean(errors.planting_date)}
            />
          </Field>

          <Field
            label={t('myCrops.status')}
            htmlFor="crop_status"
            error={fieldError(errors, 'status')}
          >
            <Select
              id="crop_status"
              value={form.status}
              onChange={(event) => updateField('status', event.target.value)}
              invalid={Boolean(errors.status)}
            >
              {CROP_STATUSES.map((status) => (
                <option key={status} value={status}>
                  {status === 'active'
                    ? t('myCrops.active')
                    : t('myCrops.harvested')}
                </option>
              ))}
            </Select>
          </Field>
        </div>
      </form>
    </Modal>
  )
}

function ExpenseFormModal({ cropId, expense, defaultDate, onClose, onSaved }) {
  const { t } = useTranslation()
  const toast = useToast()

  const [form, setForm] = useState(() => ({
    expense_date: expense?.expense_date ?? defaultDate,
    category: expense?.category ?? CROP_EXPENSE_CATEGORIES[0],
    item_name: expense?.item_name ?? '',
    cost:
      expense?.cost === null || expense?.cost === undefined
        ? ''
        : String(expense.cost),
    notes: expense?.notes ?? '',
  }))
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const updateField = (field, value) => {
    setForm((current) => ({ ...current, [field]: value }))
    setErrors((current) => ({ ...current, [field]: undefined }))
  }

  const handleSubmit = async (event) => {
    event.preventDefault()

    const nextErrors = {}
    const itemName = form.item_name.trim()
    const rawCost = form.cost.trim()
    const cost = rawCost === '' ? null : Number(rawCost)
    const costIsValid =
      rawCost === '' || (Number.isFinite(cost) && cost >= 0)

    if (!form.expense_date) {
      nextErrors.expense_date = [t('validation.required')]
    }

    if (!form.category) {
      nextErrors.category = [t('validation.required')]
    }

    if (!itemName) {
      nextErrors.item_name = [t('validation.required')]
    }

    if (!costIsValid) {
      nextErrors.cost = [t('myCrops.invalidNumber')]
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors)
      return
    }

    const payload = {
      expense_date: form.expense_date,
      category: form.category,
      item_name: itemName,
      cost: costIsValid ? cost : null,
      notes: form.notes.trim() || null,
    }

    setSaving(true)

    try {
      if (expense?.id) {
        await api.put(`/my-crops/expenses/${expense.id}`, payload)
      } else {
        await api.post(`/my-crops/${cropId}/expenses`, payload)
      }

      toast.success(expense?.id ? t('common.updated') : t('common.created'))
      onSaved()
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

  return (
    <Modal
      open
      onClose={onClose}
      title={
        expense?.id ? t('myCrops.editExpense') : t('myCrops.addExpense')
      }
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            {t('common.cancel')}
          </Button>
          <Button type="submit" form="expense-form" loading={saving}>
            {t('common.save')}
          </Button>
        </>
      }
    >
      <form
        id="expense-form"
        onSubmit={handleSubmit}
        noValidate
        className="space-y-4"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Field
            label={t('myCrops.expenseDate')}
            htmlFor="expense_date"
            required
            error={fieldError(errors, 'expense_date')}
          >
            <Input
              id="expense_date"
              type="date"
              value={form.expense_date}
              onChange={(event) =>
                updateField('expense_date', event.target.value)
              }
              invalid={Boolean(errors.expense_date)}
            />
          </Field>

          <Field
            label={t('myCrops.category')}
            htmlFor="expense_category"
            required
            error={fieldError(errors, 'category')}
          >
            <Select
              id="expense_category"
              value={form.category}
              onChange={(event) =>
                updateField('category', event.target.value)
              }
              invalid={Boolean(errors.category)}
            >
              {CROP_EXPENSE_CATEGORIES.map((category) => (
                <option key={category} value={category}>
                  {t(`myCrops.categories.${category}`)}
                </option>
              ))}
            </Select>
          </Field>
        </div>

        <Field
          label={t('myCrops.itemName')}
          htmlFor="expense_item_name"
          required
          error={fieldError(errors, 'item_name')}
        >
          <Input
            id="expense_item_name"
            value={form.item_name}
            onChange={(event) =>
              updateField('item_name', event.target.value)
            }
            invalid={Boolean(errors.item_name)}
            maxLength={255}
            placeholder={t('myCrops.itemNamePlaceholder')}
            autoComplete="off"
          />
        </Field>

        <Field
          label={t('myCrops.cost')}
          htmlFor="expense_cost"
          hint={t('myCrops.costHint')}
          error={fieldError(errors, 'cost')}
        >
          <Input
            id="expense_cost"
            type="text"
            inputMode="decimal"
            value={form.cost}
            onChange={(event) =>
              updateField('cost', toEnglishDigits(event.target.value))
            }
            invalid={Boolean(errors.cost)}
            placeholder="0"
            autoComplete="off"
          />
        </Field>

        <Field
          label={t('myCrops.notes')}
          htmlFor="expense_notes"
          error={fieldError(errors, 'notes')}
        >
          <Textarea
            id="expense_notes"
            rows={3}
            value={form.notes}
            onChange={(event) => updateField('notes', event.target.value)}
            invalid={Boolean(errors.notes)}
            maxLength={1000}
            placeholder={t('myCrops.notesPlaceholder')}
          />
        </Field>
      </form>
    </Modal>
  )
}

function SaleFormModal({ cropId, sale, defaultDate, onClose, onSaved }) {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [form, setForm] = useState(() => ({
    sale_date: sale?.sale_date ?? defaultDate,
    amount:
      sale?.amount === null || sale?.amount === undefined
        ? ''
        : String(sale.amount),
    quantity:
      sale?.quantity === null || sale?.quantity === undefined
        ? ''
        : String(sale.quantity),
    unit: sale?.unit ?? '',
    notes: sale?.notes ?? '',
  }))
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const updateField = (field, value) => {
    setForm((current) => ({ ...current, [field]: value }))
    setErrors((current) => ({ ...current, [field]: undefined }))
  }

  const previewAmount = Number(form.amount.trim())
  const previewQuantity = Number(form.quantity.trim())
  const previewUnitPrice =
    form.amount.trim() !== '' &&
    form.quantity.trim() !== '' &&
    form.unit &&
    Number.isFinite(previewAmount) &&
    Number.isFinite(previewQuantity) &&
    previewQuantity > 0
      ? previewAmount / previewQuantity
      : null

  const handleSubmit = async (event) => {
    event.preventDefault()

    const nextErrors = {}
    const rawAmount = form.amount.trim()
    const amount = rawAmount === '' ? null : Number(rawAmount)
    const rawQuantity = form.quantity.trim()
    const quantity = rawQuantity === '' ? null : Number(rawQuantity)
    const quantityIsValid =
      rawQuantity === '' || (Number.isFinite(quantity) && quantity >= 0)

    if (!form.sale_date) {
      nextErrors.sale_date = [t('validation.required')]
    }

    if (rawAmount === '') {
      nextErrors.amount = [t('validation.required')]
    } else if (!Number.isFinite(amount) || amount < 0) {
      nextErrors.amount = [t('myCrops.invalidNumber')]
    }

    if (!quantityIsValid) {
      nextErrors.quantity = [t('myCrops.invalidNumber')]
    }

    if (quantityIsValid && quantity !== null && !form.unit) {
      nextErrors.unit = [t('validation.required')]
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors)
      return
    }

    const payload = {
      sale_date: form.sale_date,
      amount,
      quantity: quantityIsValid ? quantity : null,
      unit: quantityIsValid && quantity !== null ? form.unit : null,
      notes: form.notes.trim() || null,
    }

    setSaving(true)

    try {
      if (sale?.id) {
        await api.put(`/my-crops/sales/${sale.id}`, payload)
      } else {
        await api.post(`/my-crops/${cropId}/sales`, payload)
      }

      toast.success(sale?.id ? t('common.updated') : t('common.created'))
      onSaved()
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

  return (
    <Modal
      open
      onClose={onClose}
      title={sale?.id ? t('myCrops.editSale') : t('myCrops.addSale')}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>
            {t('common.cancel')}
          </Button>
          <Button type="submit" form="sale-form" loading={saving}>
            {t('common.save')}
          </Button>
        </>
      }
    >
      <form
        id="sale-form"
        onSubmit={handleSubmit}
        noValidate
        className="space-y-4"
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Field
            label={t('myCrops.expenseDate')}
            htmlFor="sale_date"
            required
            error={fieldError(errors, 'sale_date')}
          >
            <Input
              id="sale_date"
              type="date"
              value={form.sale_date}
              onChange={(event) =>
                updateField('sale_date', event.target.value)
              }
              invalid={Boolean(errors.sale_date)}
            />
          </Field>

          <Field
            label={t('myCrops.amount')}
            htmlFor="sale_amount"
            required
            error={fieldError(errors, 'amount')}
          >
            <Input
              id="sale_amount"
              type="text"
              inputMode="decimal"
              value={form.amount}
              onChange={(event) =>
                updateField('amount', toEnglishDigits(event.target.value))
              }
              invalid={Boolean(errors.amount)}
              placeholder="0"
              autoComplete="off"
            />
          </Field>
        </div>

        <div className="grid gap-4 sm:grid-cols-2">
          <Field
            label={t('myCrops.quantity')}
            htmlFor="sale_quantity"
            error={fieldError(errors, 'quantity')}
          >
            <Input
              id="sale_quantity"
              type="text"
              inputMode="decimal"
              value={form.quantity}
              onChange={(event) =>
                updateField('quantity', toEnglishDigits(event.target.value))
              }
              invalid={Boolean(errors.quantity)}
              placeholder={t('common.optional')}
              autoComplete="off"
            />
          </Field>

          <Field
            label={t('myCrops.unit')}
            htmlFor="sale_unit"
            error={fieldError(errors, 'unit')}
          >
            <Select
              id="sale_unit"
              value={form.unit}
              onChange={(event) => updateField('unit', event.target.value)}
              invalid={Boolean(errors.unit)}
            >
              <option value="">{t('myCrops.selectUnit')}</option>
              {CROP_SALE_UNITS.map((unit) => (
                <option key={unit} value={unit}>
                  {t(`myCrops.saleUnits.${unit}`)}
                </option>
              ))}
            </Select>
          </Field>
        </div>

        {previewUnitPrice !== null && previewUnitPrice >= 0 && (
          <p className="text-xs font-medium text-stone-500">
            {t('myCrops.unitPriceHint', {
              price: formatPrice(previewUnitPrice, language),
              unit: t(`myCrops.saleUnits.${form.unit}`),
            })}
          </p>
        )}

        <Field
          label={t('myCrops.notes')}
          htmlFor="sale_notes"
          error={fieldError(errors, 'notes')}
        >
          <Textarea
            id="sale_notes"
            rows={3}
            value={form.notes}
            onChange={(event) => updateField('notes', event.target.value)}
            invalid={Boolean(errors.notes)}
            maxLength={1000}
            placeholder={t('myCrops.notesPlaceholder')}
          />
        </Field>
      </form>
    </Modal>
  )
}
