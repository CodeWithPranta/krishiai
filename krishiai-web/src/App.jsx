import { lazy, Suspense } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import PublicLayout from './components/layout/PublicLayout'
import ProtectedRoute from './components/layout/ProtectedRoute'
import { Spinner } from './components/ui'
import AuthCallbackPage from './pages/AuthCallbackPage'
import ChatPage from './pages/ChatPage'
import ConversationsPage from './pages/ConversationsPage'
import HomePage from './pages/HomePage'
import LegalPage from './pages/LegalPage'
import ListingDetailPage from './pages/ListingDetailPage'
import ListingFormPage from './pages/ListingFormPage'
import LoginPage from './pages/LoginPage'
import MarketplacePage from './pages/MarketplacePage'
import MedicineDetailPage from './pages/MedicineDetailPage'
import MedicinesPage from './pages/MedicinesPage'
import MyCropsPage from './pages/MyCropsPage'
import MyListingsPage from './pages/MyListingsPage'
import NotFoundPage from './pages/NotFoundPage'
import ProfilePage from './pages/ProfilePage'

// The admin panel is only loaded for admins so farmers get a smaller first bundle.
const AdminLayout = lazy(() => import('./pages/admin/AdminLayout'))
const AdminAiCachesPage = lazy(() => import('./pages/admin/AdminAiCachesPage'))
const AdminCategoriesPage = lazy(() => import('./pages/admin/AdminCategoriesPage'))
const AdminDashboardPage = lazy(() => import('./pages/admin/AdminDashboardPage'))
const AdminListingsPage = lazy(() => import('./pages/admin/AdminListingsPage'))
const AdminMedicinesPage = lazy(() => import('./pages/admin/AdminMedicinesPage'))
const AdminSettingsPage = lazy(() => import('./pages/admin/AdminSettingsPage'))
const AdminUsersPage = lazy(() => import('./pages/admin/AdminUsersPage'))

function App() {
  return (
    <Routes>
      <Route element={<PublicLayout />}>
        <Route index element={<HomePage />} />
        <Route path="crop-doctor" element={<ChatPage />} />
        <Route path="marketplace" element={<MarketplacePage />} />
        <Route path="listings/:slug" element={<ListingDetailPage />} />
        <Route path="medicines" element={<MedicinesPage />} />
        <Route path="medicines/:slug" element={<MedicineDetailPage />} />
        <Route path="login" element={<LoginPage />} />
        <Route path="auth/callback" element={<AuthCallbackPage />} />
        <Route path="privacy-policy" element={<LegalPage document="privacy" />} />
        <Route path="terms-and-conditions" element={<LegalPage document="terms" />} />

        <Route
          path="listings/new"
          element={
            <ProtectedRoute>
              <ListingFormPage mode="create" />
            </ProtectedRoute>
          }
        />
        <Route
          path="listings/:slug/edit"
          element={
            <ProtectedRoute>
              <ListingFormPage mode="edit" />
            </ProtectedRoute>
          }
        />
        <Route
          path="profile"
          element={
            <ProtectedRoute>
              <ProfilePage />
            </ProtectedRoute>
          }
        />
        <Route
          path="messages"
          element={
            <ProtectedRoute>
              <ConversationsPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="my-listings"
          element={
            <ProtectedRoute>
              <MyListingsPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="my-crops"
          element={
            <ProtectedRoute>
              <MyCropsPage />
            </ProtectedRoute>
          }
        />

        <Route
          path="admin"
          element={
            <ProtectedRoute adminOnly>
              <Suspense fallback={<Spinner className="py-24" />}>
                <AdminLayout />
              </Suspense>
            </ProtectedRoute>
          }
        >
          <Route index element={<AdminDashboardPage />} />
          <Route path="medicines" element={<AdminMedicinesPage />} />
          <Route path="listings" element={<AdminListingsPage />} />
          <Route path="categories" element={<AdminCategoriesPage />} />
          <Route path="users" element={<AdminUsersPage />} />
          <Route path="ai-caches" element={<AdminAiCachesPage />} />
          <Route path="seo-settings" element={<AdminSettingsPage />} />
          <Route path="settings" element={<Navigate to="/admin/seo-settings" replace />} />
        </Route>

        <Route path="*" element={<NotFoundPage />} />
      </Route>
    </Routes>
  )
}

export default App
