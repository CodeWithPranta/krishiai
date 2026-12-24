import {
  Bell,
  BellRing,
  ChevronDown,
  Globe2,
  LogOut,
  Menu,
  MessageCircle,
  Package,
  ShieldCheck,
  Sprout,
  Stethoscope,
  Store,
  UserRound,
  X,
} from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, NavLink, useNavigate } from 'react-router-dom'
import { useAuth } from '../../contexts/auth-context'
import { useSettings } from '../../contexts/settings-context'
import { useToast } from '../../contexts/toast-context'
import { changeLanguage } from '../../i18n'
import { apiError } from '../../lib/api'
import { initials } from '../../lib/format'
import {
  disablePush,
  enablePush,
  existingPushSubscription,
  pushSupported,
} from '../../lib/push'
import { Badge, Button } from '../ui'

const NAV_ITEMS = [
  { to: '/crop-doctor', key: 'cropDoctor', icon: Stethoscope },
  { to: '/marketplace', key: 'marketplace', icon: Store },
  { to: '/medicines', key: 'medicines', icon: Sprout },
]

function navClass({ isActive }) {
  return `inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold transition ${
    isActive
      ? 'bg-brand-50 text-brand-800'
      : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'
  }`
}

export default function SiteHeader() {
  const { t, i18n } = useTranslation()
  const { settings } = useSettings()
  const { user, isAuthenticated, isAdmin, logout } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const [mobileOpen, setMobileOpen] = useState(false)
  const [menuOpen, setMenuOpen] = useState(false)
  const [pushOn, setPushOn] = useState(false)
  const [pushBusy, setPushBusy] = useState(false)
  const menuRef = useRef(null)
  const mobileMenuRef = useRef(null)
  const mobileToggleRef = useRef(null)

  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const siteName = settings[`site_name_${language}`] || 'KrishiAI'
  const logo = settings.logo_url

  const closeMenus = () => {
    setMobileOpen(false)
    setMenuOpen(false)
  }

  useEffect(() => {
    const close = (event) => {
      if (menuRef.current && !menuRef.current.contains(event.target)) {
        setMenuOpen(false)
      }
    }

    document.addEventListener('pointerdown', close)

    return () => document.removeEventListener('pointerdown', close)
  }, [])

  useEffect(() => {
    if (!mobileOpen) {
      return undefined
    }

    const closeOnOutsideClick = (event) => {
      if (
        mobileMenuRef.current?.contains(event.target) ||
        mobileToggleRef.current?.contains(event.target)
      ) {
        return
      }

      setMobileOpen(false)
    }

    const closeOnScroll = () => setMobileOpen(false)

    const closeOnKeyDown = (event) => {
      if (
        event.key === 'Escape' ||
        ['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End'].includes(
          event.key,
        )
      ) {
        setMobileOpen(false)
      }
    }

    document.addEventListener('pointerdown', closeOnOutsideClick)
    window.addEventListener('touchmove', closeOnScroll, { passive: true })
    window.addEventListener('wheel', closeOnScroll, { passive: true })
    window.addEventListener('keydown', closeOnKeyDown)

    return () => {
      document.removeEventListener('pointerdown', closeOnOutsideClick)
      window.removeEventListener('touchmove', closeOnScroll)
      window.removeEventListener('wheel', closeOnScroll)
      window.removeEventListener('keydown', closeOnKeyDown)
    }
  }, [mobileOpen])

  const toggleLanguage = useCallback(() => {
    changeLanguage(language === 'bn' ? 'en' : 'bn')
  }, [language])

  useEffect(() => {
    if (!isAuthenticated || !pushSupported()) {
      return undefined
    }

    let active = true

    existingPushSubscription()
      .then((subscription) => {
        if (active) {
          setPushOn(Boolean(subscription))
        }
      })
      .catch(() => {})

    return () => {
      active = false
    }
  }, [isAuthenticated])

  const togglePush = useCallback(async () => {
    setPushBusy(true)

    try {
      if (pushOn) {
        await disablePush()
        setPushOn(false)
        toast.success(t('push.disabled'))
      } else {
        const result = await enablePush()

        if (result.ok) {
          setPushOn(true)
          toast.success(t('push.enabled'))
        } else if (result.reason === 'denied') {
          toast.error(
            window.Notification.permission === 'denied'
              ? t('push.blocked')
              : t('push.denied'),
          )
        } else if (result.reason === 'no-service-worker') {
          toast.error(t('push.noServiceWorker'))
        } else {
          toast.error(t('push.denied'))
        }
      }
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setPushBusy(false)
    }
  }, [pushOn, t, toast])

  const handleLogout = useCallback(async () => {
    closeMenus()
    await logout()
    toast.success(t('auth.loggedOut'))
    navigate('/')
  }, [logout, navigate, t, toast])

  return (
    <header className="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-white"
      >
        {t('common.skipToContent', 'Skip to content')}
      </a>

      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-2 px-4 sm:gap-4 sm:px-6">
        <Link to="/" className="flex min-w-0 items-center gap-2 sm:gap-2.5">
          {logo ? (
            <img src={logo} alt={siteName} className="h-9 w-auto max-w-36" />
          ) : (
            <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-lg text-white shadow-sm">
              🌾
            </span>
          )}
          <span className="truncate text-lg font-extrabold tracking-tight text-stone-900">
            {siteName}
          </span>
        </Link>

        <nav className="hidden items-center gap-1 lg:flex" aria-label="Primary">
          {NAV_ITEMS.map(({ to, key, icon: Icon }) => (
            <NavLink
              key={to}
              to={to}
              className={({ isActive }) => `${navClass({ isActive })} whitespace-nowrap`}
              onClick={closeMenus}
            >
              <Icon className="size-4 shrink-0" />
              {t(`nav.${key}`)}
            </NavLink>
          ))}
        </nav>

        <div className="flex shrink-0 items-center gap-1.5">
          {isAuthenticated && pushSupported() && (
            <button
              type="button"
              onClick={togglePush}
              disabled={pushBusy}
              className={`inline-flex min-h-10 shrink-0 items-center rounded-lg px-2 py-2 transition hover:bg-stone-100 sm:px-2.5 ${
                pushOn ? 'text-brand-700' : 'text-stone-600'
              }`}
              aria-label={t('push.toggle')}
              aria-pressed={pushOn}
              title={t('push.toggle')}
            >
              {pushOn ? <BellRing className="size-4" /> : <Bell className="size-4" />}
            </button>
          )}

          <button
            type="button"
            onClick={toggleLanguage}
            className="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-lg px-2 py-2 text-sm font-semibold text-stone-600 transition hover:bg-stone-100 sm:px-2.5"
            aria-label={`${t('footer.language')}: ${t('nav.language')}`}
          >
            <Globe2 className="size-4" />
            <span className="whitespace-nowrap">{t('nav.language')}</span>
          </button>

          {isAuthenticated ? (
            <div className="relative" ref={menuRef}>
              <button
                type="button"
                onClick={() => setMenuOpen((open) => !open)}
                className="flex items-center gap-2 rounded-lg py-1.5 pr-1 pl-1 transition hover:bg-stone-100 sm:pr-2"
                aria-expanded={menuOpen}
                aria-haspopup="menu"
              >
                {user?.avatar ? (
                  <img
                    src={user.avatar}
                    alt=""
                    className="size-8 rounded-full object-cover"
                  />
                ) : (
                  <span className="flex size-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                    {initials(user?.name)}
                  </span>
                )}
                <span className="hidden max-w-28 truncate text-sm font-semibold text-stone-700 sm:block">
                  {user?.name?.split(' ')[0]}
                </span>
                <ChevronDown className="hidden size-4 text-stone-400 sm:block" />
              </button>

              {menuOpen && (
                <div
                  role="menu"
                  className="animate-float-in absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-stone-200 bg-white py-1.5 shadow-xl"
                >
                  <div className="border-b border-stone-100 px-4 py-2.5">
                    <p className="truncate text-sm font-semibold text-stone-900">
                      {user?.name}
                    </p>
                    <p className="truncate text-xs text-stone-500">
                      {user?.email || user?.phone}
                    </p>
                  </div>

                  <Link
                    to="/profile"
                    role="menuitem" onClick={closeMenus}
                    className="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                  >
                    <UserRound className="size-4 text-stone-400" />
                    {t('nav.profile')}
                  </Link>
                  <Link
                    to="/my-listings"
                    role="menuitem" onClick={closeMenus}
                    className="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                  >
                    <Package className="size-4 text-stone-400" />
                    {t('nav.myListings')}
                  </Link>
                  <Link
                    to="/my-crops"
                    role="menuitem" onClick={closeMenus}
                    className="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                  >
                    <Sprout className="size-4 text-stone-400" />
                    {t('nav.myCrops')}
                  </Link>
                  <Link
                    to="/messages"
                    role="menuitem" onClick={closeMenus}
                    className="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                  >
                    <MessageCircle className="size-4 text-stone-400" />
                    {t('nav.messages')}
                  </Link>

                  {isAdmin && (
                    <Link
                      to="/admin"
                      role="menuitem" onClick={closeMenus}
                      className="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                    >
                      <ShieldCheck className="size-4 text-brand-600" />
                      {t('nav.admin')}
                    </Link>
                  )}

                  <button
                    type="button"
                    role="menuitem"
                    onClick={handleLogout}
                    className="flex w-full items-center gap-2.5 border-t border-stone-100 px-4 py-2 text-sm text-stone-700 hover:bg-stone-50"
                  >
                    <LogOut className="size-4 text-stone-400" />
                    {t('nav.logout')}
                  </button>
                </div>
              )}
            </div>
          ) : (
            <div className="hidden items-center gap-2 sm:flex">
              <Link
                to="/login"
                className="rounded-lg px-3 py-2 text-sm font-semibold whitespace-nowrap text-stone-700 transition hover:bg-stone-100"
              >
                {t('nav.login')}
              </Link>
            </div>
          )}

          <button
            ref={mobileToggleRef}
            type="button"
            onClick={() => setMobileOpen((open) => !open)}
            className="rounded-lg p-2 text-stone-600 transition hover:bg-stone-100 lg:hidden"
            aria-label={mobileOpen ? t('common.close') : 'Menu'}
            aria-expanded={mobileOpen}
          >
            {mobileOpen ? <X className="size-5" /> : <Menu className="size-5" />}
          </button>
        </div>
      </div>

      {mobileOpen && (
        <div
          ref={mobileMenuRef}
          className="animate-float-in border-t border-stone-200 bg-white px-4 pt-2 pb-4 lg:hidden"
        >
          <nav className="flex flex-col gap-1" aria-label="Mobile">
            {NAV_ITEMS.map(({ to, key, icon: Icon }) => (
              <NavLink key={to} to={to} className={navClass} onClick={closeMenus}>
                <Icon className="size-4" />
                {t(`nav.${key}`)}
              </NavLink>
            ))}
          </nav>

          {isAuthenticated ? (
            <div className="mt-3 flex flex-col gap-1 border-t border-stone-100 pt-3">
              <div className="flex items-center justify-between px-3 py-2">
                <div className="flex items-center gap-2">
                  <span className="flex size-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                    {initials(user?.name)}
                  </span>
                  <span className="text-sm font-semibold text-stone-800">
                    {user?.name}
                  </span>
                </div>
                {user?.is_verified_seller && (
                  <Badge tone="brand">{t('marketplace.sellerVerified')}</Badge>
                )}
              </div>
              <NavLink to="/profile" className={navClass} onClick={closeMenus}>
                <UserRound className="size-4" />
                {t('nav.profile')}
              </NavLink>
              <NavLink to="/my-listings" className={navClass} onClick={closeMenus}>
                <Package className="size-4" />
                {t('nav.myListings')}
              </NavLink>
              <NavLink to="/my-crops" className={navClass} onClick={closeMenus}>
                <Sprout className="size-4" />
                {t('nav.myCrops')}
              </NavLink>
              <NavLink to="/messages" className={navClass} onClick={closeMenus}>
                <MessageCircle className="size-4" />
                {t('nav.messages')}
              </NavLink>
              {isAdmin && (
                <NavLink to="/admin" className={navClass} onClick={closeMenus}>
                  <ShieldCheck className="size-4" />
                  {t('nav.admin')}
                </NavLink>
              )}
              <button
                type="button"
                onClick={handleLogout}
                className="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-semibold text-stone-600 hover:bg-stone-100"
              >
                <LogOut className="size-4" />
                {t('nav.logout')}
              </button>
            </div>
          ) : (
            <div className="mt-3 flex flex-col gap-2 border-t border-stone-100 pt-3">
              <Button as={Link} to="/login" variant="secondary" onClick={closeMenus}>
                <UserRound className="size-4" />
                {t('nav.login')}
              </Button>
            </div>
          )}
        </div>
      )}
    </header>
  )
}
