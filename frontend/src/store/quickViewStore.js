import { create } from 'zustand'

// Which product the quick-view pop-up shows (features/catalog/QuickView.jsx).
export const useQuickView = create((set) => ({
  product: null,
  open: (product) => set({ product }),
  close: () => set({ product: null }),
}))
