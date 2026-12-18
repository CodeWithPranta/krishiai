import { Database, Leaf, Search, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  EmptyState,
  Input,
  Modal,
  Pagination,
  Select,
  Spinner,
  Toggle,
} from '../../components/ui'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'
import { useApi } from '../../hooks/useApi'
import { formatDate } from '../../lib/format'

export default function AdminAiCachesPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [search, setSearch] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [cacheLanguage, setCacheLanguage] = useState('')
  const [organicOnly, setOrganicOnly] = useState(false)
  const [page, setPage] = useState(1)

  const { data, loading, error, reload } = useApi(
    `admin-ai-caches|${appliedSearch}|${cacheLanguage}|${organicOnly}|${page}`,
    async (signal) => {
      const { data: payload } = await api.get('/admin/ai-caches', {
        params: {
          per_page: 10,
          page,
          ...(appliedSearch ? { search: appliedSearch } : {}),
          ...(cacheLanguage ? { language: cacheLanguage } : {}),
          ...(organicOnly ? { organic_fallback: 1 } : {}),
        },
        signal,
      })

      return { caches: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const caches = data?.caches ?? []
  const meta = data?.meta ?? null

  const [pendingDelete, setPendingDelete] = useState(null)
  const [deleting, setDeleting] = useState(false)

  const handleDelete = async () => {
    setDeleting(true)

    try {
      await api.delete(`/admin/ai-caches/${pendingDelete.id}`)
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
      <Seo title={t('admin.aiCachesTitle')} noIndex />

      <div>
        <h2 className="text-lg font-bold text-stone-900">{t('admin.aiCachesTitle')}</h2>
        <p className="mt-1 text-sm text-stone-500">{t('admin.aiCachesSubtitle')}</p>
      </div>

      <form
        onSubmit={(event) => {
          event.preventDefault()
          setAppliedSearch(search.trim())
          setPage(1)
        }}
        className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_140px_auto_auto]"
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
          value={cacheLanguage}
          onChange={(event) => {
            setCacheLanguage(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('admin.language')}: {t('common.all')}
          </option>
          <option value="bn">বাংলা</option>
          <option value="en">English</option>
        </Select>

        <div className="flex items-center rounded-xl border border-stone-200 bg-stone-50 px-3 py-2">
          <Toggle
            checked={organicOnly}
            onChange={(checked) => {
              setOrganicOnly(checked)
              setPage(1)
            }}
            label={t('admin.statOrganicFallback')}
          />
        </div>

        <Button type="submit" variant="secondary">
          {t('common.search')}
        </Button>
      </form>

      {loading ? (
        <Spinner className="py-16" />
      ) : error ? (
        <div className="surface-card mt-4 p-6 text-sm text-red-700">{error}</div>
      ) : caches.length === 0 ? (
        <div className="mt-4">
          <EmptyState icon={Database} title={t('common.noResults')} />
        </div>
      ) : (
        <>
          <div className="mt-4 space-y-3">
            {caches.map((cache) => (
              <div key={cache.id} className="surface-card p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-1.5">
                      <Badge tone="stone">
                        {cache.language === 'bn' ? 'বাংলা' : 'English'}
                      </Badge>
                      <Badge tone="amber">
                        {t('admin.hits')}: {cache.hit_count}
                      </Badge>
                      {cache.is_organic_fallback && (
                        <Badge tone="brand">
                          <Leaf className="size-3" />
                          {t('chat.organicFallback')}
                        </Badge>
                      )}
                      <span className="text-[11px] text-stone-400">
                        {formatDate(cache.updated_at, language)}
                      </span>
                    </div>

                    <p className="mt-2 text-sm font-semibold text-stone-900">
                      {cache.normalized_question}
                    </p>
                  </div>

                  <Button
                    variant="ghost"
                    size="sm"
                    className="text-red-600 hover:bg-red-50"
                    onClick={() => setPendingDelete(cache)}
                    aria-label={`${t('admin.clearCache')}: ${cache.normalized_question}`}
                    title={t('admin.clearCache')}
                  >
                    <Trash2 className="size-4" />
                  </Button>
                </div>

                <details className="group mt-2">
                  <summary className="cursor-pointer text-xs font-semibold text-brand-700 select-none">
                    {t('admin.viewAnswer')}
                  </summary>
                  <p className="mt-2 rounded-lg bg-stone-50 px-3 py-2.5 text-xs leading-relaxed whitespace-pre-line text-stone-700">
                    {cache.cached_reply}
                  </p>
                </details>
              </div>
            ))}
          </div>

          <Pagination meta={meta} onPageChange={setPage} />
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
        <p className="text-sm text-stone-600">{pendingDelete?.normalized_question}</p>
      </Modal>
    </>
  )
}
