import { Suspense, useEffect } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { Spinner } from '../ui'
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
        <Suspense
          fallback={
            <div className="mx-auto flex min-h-[50vh] max-w-6xl items-center justify-center px-4">
              <Spinner />
            </div>
          }
        >
          <Outlet />
        </Suspense>
      </main>
      <SiteFooter />
      <MobileTabBar />
      <InstallPrompt />
    </div>
  )
}
