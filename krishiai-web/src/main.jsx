import { HelmetProvider } from 'react-helmet-async'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import './index.css'
import { initI18n } from './i18n'
import App from './App.jsx'
import { AuthProvider } from './contexts/AuthProvider'
import { CategoriesProvider } from './contexts/CategoriesProvider'
import { SettingsProvider } from './contexts/SettingsProvider'
import { ToastProvider } from './contexts/ToastProvider'

initI18n().finally(() => {
  createRoot(document.getElementById('root')).render(
    <StrictMode>
      <HelmetProvider>
        <BrowserRouter>
          <SettingsProvider>
            <CategoriesProvider>
              <AuthProvider>
                <ToastProvider>
                  <App />
                </ToastProvider>
              </AuthProvider>
            </CategoriesProvider>
          </SettingsProvider>
        </BrowserRouter>
      </HelmetProvider>
    </StrictMode>,
  )
})
