import { create } from 'zustand'

// Which product the "Buy now" pop-up shows (features/catalog/BuySheet.jsx), and what the
// customer had already chosen on the page: { variant, qty }.
export const useBuySheet = create((set) => ({
  product: null,
  start: null,
  open: (product, start = null) => set({ product, start }),
  close: () => set({ product: null }),
}))
