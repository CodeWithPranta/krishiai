import { Home, Sprout, Stethoscope, Store, UserRound } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Link, useLocation } from 'react-router-dom'
import { useAuth } from '../../contexts/auth-context'

/**
 * Fixed bottom navigation shown on phones only.
 *
 * The spacer below the footer keeps the last section clear of the bar, while
 * the bar itself respects the iPhone home-indicator safe area.
 */
export default function MobileTabBar() {
  const { t } = useTranslation()
  const { isAuthenticated } = useAuth()
  const { pathname } = useLocation()

  const hidden =
    pathname.startsWith('/admin') ||
    pathname === '/login' ||
    pathname.startsWith('/auth/')

  if (hidden) {
    return null
  }

  const inSection = (prefix) =>
    pathname === prefix || pathname.startsWith(`${prefix}/`)

  // Detail pages keep their section tab highlighted so the bar always shows
  // where the visitor is.
  const items = [
    {
      to: '/',
      label: t('nav.tabs.home'),
      ariaLabel: t('nav.home'),
      icon: Home,
      active: pathname === '/',
    },
    {
      to: '/crop-doctor',
      label: t('nav.tabs.doctor'),
      ariaLabel: t('nav.cropDoctor'),
      icon: Stethoscope,
      active: inSection('/crop-doctor'),
    },
    {
      to: '/marketplace',
      label: t('nav.tabs.marketplace'),
      ariaLabel: t('nav.marketplace'),
      icon: Store,
      active: inSection('/marketplace') || inSection('/listings'),
    },
    {
      to: '/medicines',
      label: t('nav.tabs.medicines'),
      ariaLabel: t('nav.medicines'),
      icon: Sprout,
      active: inSection('/medicines'),
    },
    {
      to: isAuthenticated ? '/profile' : '/login',
      label: t('nav.tabs.account'),
      ariaLabel: t('nav.account'),
      icon: UserRound,
      active:
        inSection('/profile') ||
        inSection('/messages') ||
        inSection('/my-listings') ||
        inSection('/my-crops'),
    },
  ]

  // The bar is 3.5rem of content plus its 1px top border and the safe-area
  // inset, so the spacer mirrors that exact height.
  const barHeight = 'calc(3.5rem + 1px + env(safe-area-inset-bottom))'

  return (
    <>
      <div
        aria-hidden="true"
        className="md:hidden"
        style={{ height: barHeight }}
      />

      <nav
        className="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white/95 backdrop-blur md:hidden"
        style={{ paddingBottom: 'env(safe-area-inset-bottom)' }}
        aria-label={t('nav.mobileNav')}
      >
        <div className="mx-auto flex h-14 max-w-md items-stretch">
          {items.map(({ to, label, ariaLabel, icon: Icon, active }) => (
            <Link
              key={to}
              to={to}
              aria-label={ariaLabel}
              aria-current={active ? 'page' : undefined}
              className={`flex min-w-0 flex-1 flex-col items-center justify-center gap-0.5 px-1 text-[10px] leading-tight font-semibold transition ${
                active ? 'text-brand-700' : 'text-stone-500 hover:text-stone-800'
              }`}
            >
              <span
                className={`flex h-7 w-10 items-center justify-center rounded-full transition ${
                  active ? 'bg-brand-50' : ''
                }`}
              >
                <Icon className="size-5" />
              </span>
              <span className="w-full truncate text-center">{label}</span>
            </Link>
          ))}
        </div>
      </nav>
    </>
  )
}
