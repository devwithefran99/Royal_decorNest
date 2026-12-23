import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { finalPrice } from '../api/catalog'

// Cart lives in the browser for now; Phase 1C syncs it with the API.
// Each line is one product + colour + size combination.
const lineId = (slug, color, size) => `${slug}|${color}|${size}`

export const useCart = create(
  persist(
    (set, get) => ({
      items: [], // { id, product, color, size, qty }
      isOpen: false,

      open: () => set({ isOpen: true }),
      close: () => set({ isOpen: false }),

      add: (product, { color, size, qty = 1, silent = false }) => {
        const id = lineId(product.slug, color, size)
        const existing = get().items.find((i) => i.id === id)
        set({
          isOpen: !silent,
          items: existing
            ? get().items.map((i) => (i.id === id ? { ...i, qty: i.qty + qty } : i))
            : [...get().items, { id, product, color, size, qty }],
        })
      },
      /**
       * For "Buy now": make sure the cart has at least `qty` of it. Unlike `add`,
       * something already in the cart is not counted twice.
       */
      ensure: (product, { color, size, qty = 1 }) => {
        const inCart = get().items.find((i) => i.id === lineId(product.slug, color, size))?.qty ?? 0
        if (qty > inCart) get().add(product, { color, size, qty: qty - inCart, silent: true })
      },
      setQty: (id, qty) =>
        set({
          items: get().items.map((i) => (i.id === id ? { ...i, qty: Math.max(1, qty) } : i)),
        }),
      remove: (id) => set({ items: get().items.filter((i) => i.id !== id) }),
      clear: () => set({ items: [] }),
    }),
    { name: 'rd-cart', partialize: (s) => ({ items: s.items }) },
  ),
)

export const cartCount = (items) => items.reduce((n, i) => n + i.qty, 0)
export const cartSubtotal = (items) => items.reduce((n, i) => n + finalPrice(i.product) * i.qty, 0)
