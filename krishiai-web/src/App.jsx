import { lazy } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import PublicLayout from './components/layout/PublicLayout'
import ProtectedRoute from './components/layout/ProtectedRoute'
import HomePage from './pages/HomePage'

// Only the home page is needed for the first paint. Every other route is
// loaded on demand so the initial JavaScript bundle stays small.
const AuthCallbackPage = lazy(() => import('./pages/AuthCallbackPage'))
const ChatPage = lazy(() => import('./pages/ChatPage'))
const ConversationsPage = lazy(() => import('./pages/ConversationsPage'))
const LegalPage = lazy(() => import('./pages/LegalPage'))
const ListingDetailPage = lazy(() => import('./pages/ListingDetailPage'))
const ListingFormPage = lazy(() => import('./pages/ListingFormPage'))
const LoginPage = lazy(() => import('./pages/LoginPage'))
const MarketplacePage = lazy(() => import('./pages/MarketplacePage'))
const MedicineDetailPage = lazy(() => import('./pages/MedicineDetailPage'))
const MedicinesPage = lazy(() => import('./pages/MedicinesPage'))
const MyCropsPage = lazy(() => import('./pages/MyCropsPage'))
const MyListingsPage = lazy(() => import('./pages/MyListingsPage'))
const NotFoundPage = lazy(() => import('./pages/NotFoundPage'))
const ProfilePage = lazy(() => import('./pages/ProfilePage'))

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
              <AdminLayout />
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
