import {
  ArrowLeft,
  Database,
  LayoutDashboard,
  Package,
  Pill,
  Settings2,
  Tags,
  Users,
} from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link, NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../../contexts/auth-context'
import { initials } from '../../lib/format'

const NAV = [
  { to: '/admin', key: 'dashboard', icon: LayoutDashboard, end: true },
  { to: '/admin/medicines', key: 'medicines', icon: Pill },
  { to: '/admin/listings', key: 'listings', icon: Package },
  { to: '/admin/categories', key: 'categories', icon: Tags },
  { to: '/admin/users', key: 'users', icon: Users },
  { to: '/admin/ai-caches', key: 'aiCaches', icon: Database },
  { to: '/admin/seo-settings', key: 'settings', icon: Settings2 },
]

function navClass({ isActive }) {
  return `flex min-w-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition ${
    isActive
      ? 'bg-brand-700 text-white shadow-sm'
      : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'
  }`
}

export default function AdminLayout() {
  const { t } = useTranslation()
  const { user } = useAuth()

  return (
    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="text-xs font-bold tracking-widest text-brand-700 uppercase">
            {t('nav.admin')}
          </p>
          <h1 className="mt-0.5 text-2xl font-extrabold text-stone-900">
            {t('admin.title')}
          </h1>
        </div>

        <div className="flex items-center gap-2">
          <Link
            to="/"
            className="inline-flex items-center gap-1.5 rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50"
          >
            <ArrowLeft className="size-4" />
            {t('admin.backToSite')}
          </Link>
          <div className="flex items-center gap-2 rounded-lg bg-white px-3 py-2 ring-1 ring-stone-200">
            <span className="flex size-7 items-center justify-center rounded-full bg-brand-100 text-[11px] font-bold text-brand-800">
              {initials(user?.name)}
            </span>
            <span className="hidden text-xs font-semibold text-stone-700 sm:block">
              {user?.name}
            </span>
          </div>
        </div>
      </div>

      <div className="mt-5 grid gap-5 lg:grid-cols-[220px_1fr]">
        <nav className="grid grid-cols-2 gap-1 rounded-2xl border border-stone-200 bg-white p-2 sm:grid-cols-3 lg:flex lg:h-fit lg:flex-col">
          {NAV.map(({ to, key, icon: Icon, end }) => (
            <NavLink key={to} to={to} end={end} className={navClass}>
              <Icon className="size-4 shrink-0" />
              <span className="truncate">{t(`admin.nav.${key}`)}</span>
            </NavLink>
          ))}
        </nav>

        <section className="min-w-0">
          <Outlet />
        </section>
      </div>
    </div>
  )
}
