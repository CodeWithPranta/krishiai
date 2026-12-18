import { useEffect } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import InstallPrompt from './InstallPrompt'
import MobileTabBar from './MobileTabBar'
import SiteFooter from './SiteFooter'
import SiteHeader from './SiteHeader'

function ScrollToTop() {
  const { pathname } = useLocation()

  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' })
  }, [pathname])

  return null
}

export default function PublicLayout() {
  return (
    <div className="flex min-h-svh flex-col">
      <ScrollToTop />
      <SiteHeader />
      <main id="main" className="flex-1">
        <Outlet />
      </main>
      <SiteFooter />
      <MobileTabBar />
      <InstallPrompt />
    </div>
  )
}
