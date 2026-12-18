import { createContext, useContext } from 'react'

export const CategoriesContext = createContext(null)

export const useCategories = () => {
  const context = useContext(CategoriesContext)

  if (context === null) {
    throw new Error('useCategories must be used inside <CategoriesProvider>')
  }

  return context
}
