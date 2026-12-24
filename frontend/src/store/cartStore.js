import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { finalPrice, getProduct } from '../api/catalog'

const clamp = (qty, available) => Math.max(1, Math.min(qty, available || 1))

// The cart lives in the browser. Each line is one variant (colour + size) of a product.
export const useCart = create(
  persist(
    (set, get) => ({
      items: [], // { id (variant id), product, color, size, available, qty }
      isOpen: false,

      open: () => set({ isOpen: true }),
      close: () => set({ isOpen: false }),

      add: (product, { variant, qty = 1, silent = false }) => {
        const { id, color, size, available } = variant
        if (available < 1) return
        const inCart = get().items.find((i) => i.id === id)
        const line = { id, product, color, size, available, qty: clamp((inCart?.qty ?? 0) + qty, available) }
        set({
          isOpen: !silent,
          items: inCart ? get().items.map((i) => (i.id === id ? line : i)) : [...get().items, line],
        })
      },
      /**
       * For "Buy now": make sure the cart has at least `qty` of it. Unlike `add`,
       * something already in the cart is not counted twice.
       */
      ensure: (product, { variant, qty = 1 }) => {
        const inCart = get().items.find((i) => i.id === variant.id)?.qty ?? 0
        if (qty > inCart) get().add(product, { variant, qty: qty - inCart, silent: true })
      },
      setQty: (id, qty) =>
        set({
          items: get().items.map((i) => (i.id === id ? { ...i, qty: clamp(qty, i.available) } : i)),
        }),
      remove: (id) => set({ items: get().items.filter((i) => i.id !== id) }),
      clear: () => set({ items: [] }),

      /** After the products load: today's prices and stock. Quantities stay, so the customer sees what changed. */
      refresh: () =>
        set({
          items: get().items.map((i) => {
            const product = getProduct(i.product.slug)
            const variant = product?.variants.find((v) => v.id === i.id)
            return variant ? { ...i, product, color: variant.color, size: variant.size, available: variant.available } : { ...i, available: 0 }
          }),
        }),
    }),
    {
      name: 'rd-cart',
      version: 1, // 0 held sample products that were never for sale
      migrate: () => ({ items: [] }),
      partialize: (s) => ({ items: s.items }),
    },
  ),
)

export const cartCount = (items) => items.reduce((n, i) => n + i.qty, 0)
export const cartSubtotal = (items) => items.reduce((n, i) => n + finalPrice(i.product) * i.qty, 0)
/** A line that cannot be ordered as it is: finished, or fewer left than chosen. */
export const isShort = (item) => item.qty > item.available
/** "Gold · Small", or nothing when there is only one kind. */
export const optionText = (item) => [item.color, item.size].filter(Boolean).join(' · ')
