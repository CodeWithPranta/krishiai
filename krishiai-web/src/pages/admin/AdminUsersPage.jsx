import { BadgeCheck, Search, ShieldCheck, UserCheck } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  Input,
  Pagination,
  Select,
  Spinner,
  Toggle,
} from '../../components/ui'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'
import { useApi } from '../../hooks/useApi'
import { formatDate, initials, locationLabel } from '../../lib/format'

export default function AdminUsersPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [search, setSearch] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [role, setRole] = useState('')
  const [verifiedOnly, setVerifiedOnly] = useState(false)
  const [page, setPage] = useState(1)

  const { data, loading, error, reload } = useApi(
    `admin-users|${appliedSearch}|${role}|${verifiedOnly}|${page}`,
    async (signal) => {
      const { data: payload } = await api.get('/admin/users', {
        params: {
          per_page: 15,
          page,
          ...(appliedSearch ? { search: appliedSearch } : {}),
          ...(role ? { role } : {}),
          ...(verifiedOnly ? { verified: 1 } : {}),
        },
        signal,
      })

      return { users: payload.data ?? [], meta: payload.meta ?? null }
    },
  )

  const users = data?.users ?? []
  const meta = data?.meta ?? null

  const [busyId, setBusyId] = useState(null)

  const verifySeller = async (user) => {
    setBusyId(user.id)

    try {
      await api.patch(`/admin/users/${user.id}/verify-seller`)
      toast.success(t('common.updated'))
      reload()
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setBusyId(null)
    }
  }

  return (
    <>
      <Seo title={t('admin.usersTitle')} noIndex />

      <div>
        <h2 className="text-lg font-bold text-stone-900">{t('admin.usersTitle')}</h2>
        <p className="mt-1 text-sm text-stone-500">{t('admin.usersSubtitle')}</p>
      </div>

      <form
        onSubmit={(event) => {
          event.preventDefault()
          setAppliedSearch(search.trim())
          setPage(1)
        }}
        className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_160px_auto_auto]"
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
          value={role}
          onChange={(event) => {
            setRole(event.target.value)
            setPage(1)
          }}
        >
          <option value="">
            {t('admin.role')}: {t('common.all')}
          </option>
          <option value="user">{t('admin.roleUser')}</option>
          <option value="admin">{t('admin.roleAdmin')}</option>
        </Select>

        <div className="flex items-center rounded-xl border border-stone-200 bg-stone-50 px-3 py-2">
          <Toggle
            checked={verifiedOnly}
            onChange={(checked) => {
              setVerifiedOnly(checked)
              setPage(1)
            }}
            label={t('admin.verified')}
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
      ) : (
        <>
          <div className="mt-4 space-y-3 lg:hidden">
            {users.map((user) => (
              <div key={user.id} className="surface-card p-4">
                <div className="flex items-start gap-3">
                  {user.avatar ? (
                    <img
                      src={user.avatar}
                      alt=""
                      className="size-10 shrink-0 rounded-full object-cover"
                    />
                  ) : (
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                      {initials(user.name)}
                    </span>
                  )}
                  <div className="min-w-0 flex-1">
                    <p className="truncate font-semibold text-stone-900">
                      {user.name}
                    </p>
                    <p className="truncate text-xs text-stone-500">
                      {user.email || '—'}
                    </p>
                    <Badge
                      tone={user.role === 'admin' ? 'amber' : 'stone'}
                      className="mt-1.5"
                    >
                      {user.role === 'admin' && <ShieldCheck className="size-3" />}
                      {user.role === 'admin' ? t('admin.roleAdmin') : t('admin.roleUser')}
                    </Badge>
                  </div>
                </div>

                <div className="mt-3 grid grid-cols-2 gap-2 text-xs">
                  <div>
                    <p className="text-stone-400">{t('admin.phone')}</p>
                    <p className="mt-0.5 text-stone-700" dir="ltr">
                      {user.phone || '—'}
                    </p>
                  </div>
                  <div>
                    <p className="text-stone-400">{t('admin.joined')}</p>
                    <p className="mt-0.5 text-stone-700">
                      {formatDate(user.created_at, language)}
                    </p>
                  </div>
                  <div className="col-span-2">
                    <p className="text-stone-400">{t('marketplace.locationLabel')}</p>
                    <p className="mt-0.5 text-stone-700">
                      {locationLabel(user.location, language) || '—'}
                    </p>
                  </div>
                </div>

                <div className="mt-3 flex justify-end">
                  <Button
                    variant={user.is_verified_seller ? 'ghost' : 'secondary'}
                    size="sm"
                    loading={busyId === user.id}
                    onClick={() => verifySeller(user)}
                    className={
                      user.is_verified_seller
                        ? 'text-brand-700 hover:bg-brand-50'
                        : ''
                    }
                  >
                    {user.is_verified_seller ? (
                      <>
                        <BadgeCheck className="size-4" />
                        {t('admin.unverify')}
                      </>
                    ) : (
                      <>
                        <UserCheck className="size-4" />
                        {t('admin.verify')}
                      </>
                    )}
                  </Button>
                </div>
              </div>
            ))}

            {users.length === 0 && (
              <div className="surface-card p-8 text-center text-sm text-stone-500">
                {t('common.noResults')}
              </div>
            )}

            <Pagination meta={meta} onPageChange={setPage} />
          </div>

          <div className="mt-4 hidden overflow-hidden rounded-2xl border border-stone-200 bg-white lg:block">
            <div className="overflow-x-auto">
              <table className="w-full min-w-[820px] text-left text-sm">
              <thead className="border-b border-stone-200 bg-stone-50 text-[11px] font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                  <th className="px-4 py-3">{t('admin.usersTitle')}</th>
                  <th className="px-4 py-3">{t('admin.phone')}</th>
                  <th className="px-4 py-3">{t('admin.role')}</th>
                  <th className="px-4 py-3">{t('marketplace.locationLabel')}</th>
                  <th className="px-4 py-3">{t('admin.joined')}</th>
                  <th className="px-4 py-3 text-right">{t('marketplace.sellerVerified')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {users.map((user) => (
                  <tr key={user.id} className="align-top hover:bg-stone-50/60">
                    <td className="px-4 py-3">
                      <div className="flex items-center gap-2.5">
                        {user.avatar ? (
                          <img
                            src={user.avatar}
                            alt=""
                            className="size-9 rounded-full object-cover"
                          />
                        ) : (
                          <span className="flex size-9 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                            {initials(user.name)}
                          </span>
                        )}
                        <div className="min-w-0">
                          <p className="truncate font-semibold text-stone-900">
                            {user.name}
                          </p>
                          <p className="truncate text-[11px] text-stone-500">
                            {user.email || '—'}
                          </p>
                        </div>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-xs text-stone-600">
                      {user.phone || '—'}
                    </td>
                    <td className="px-4 py-3">
                      <Badge tone={user.role === 'admin' ? 'amber' : 'stone'}>
                        {user.role === 'admin' && <ShieldCheck className="size-3" />}
                        {user.role === 'admin' ? t('admin.roleAdmin') : t('admin.roleUser')}
                      </Badge>
                    </td>
                    <td className="max-w-52 px-4 py-3 text-xs text-stone-600">
                      {locationLabel(user.location, language) || '—'}
                    </td>
                    <td className="px-4 py-3 text-xs text-stone-500">
                      {formatDate(user.created_at, language)}
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex justify-end">
                        <Button
                          variant={user.is_verified_seller ? 'ghost' : 'secondary'}
                          size="sm"
                          loading={busyId === user.id}
                          onClick={() => verifySeller(user)}
                          className={
                            user.is_verified_seller
                              ? 'text-brand-700 hover:bg-brand-50'
                              : ''
                          }
                        >
                          {user.is_verified_seller ? (
                            <>
                              <BadgeCheck className="size-4" />
                              {t('admin.unverify')}
                            </>
                          ) : (
                            <>
                              <UserCheck className="size-4" />
                              {t('admin.verify')}
                            </>
                          )}
                        </Button>
                      </div>
                    </td>
                  </tr>
                ))}
                {users.length === 0 && (
                  <tr>
                    <td colSpan={6} className="px-4 py-10 text-center text-sm text-stone-500">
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
    </>
  )
}
