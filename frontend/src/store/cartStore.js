import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { finalPrice, getProduct } from '../api/catalog'

/** A cart line: what the customer sees of the variant today. */
const toLine = (product, variant, qty) => {
  const { id, design, color, size, image, available } = variant
  return { id, product, design, color, size, image, available, price: finalPrice(variant), qty }
}

const clamp = (qty, available) => Math.max(1, Math.min(qty, available || 1))

// The cart lives in the browser. Each line is one variant (design + colour + size) of a product.
export const useCart = create(
  persist(
    (set, get) => ({
      items: [], // { id (variant id), product, design, color, size, image, available, price, qty }
      isOpen: false,

      open: () => set({ isOpen: true }),
      close: () => set({ isOpen: false }),

      add: (product, { variant, qty = 1, silent = false }) => {
        const inCart = get().items.find((i) => i.id === variant.id)?.qty ?? 0
        get().setLines(product, [{ variant, qty: inCart + qty }])
        if (!silent) set({ isOpen: true })
      },
      /** Exactly these quantities, as chosen in the "Buy now" pop-up. Everything else in the cart stays. */
      setLines: (product, chosen) => {
        const items = [...get().items]
        for (const { variant, qty } of chosen) {
          if (variant.available < 1) continue
          const line = toLine(product, variant, clamp(qty, variant.available))
          const at = items.findIndex((i) => i.id === variant.id)
          if (at < 0) items.push(line)
          else items[at] = line
        }
        set({ items })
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
            return variant ? toLine(product, variant, i.qty) : { ...i, available: 0 }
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

/** For one piece. A line saved before sizes had prices has none until the products load. */
export const linePrice = (item) => item.price ?? finalPrice(item.product)
export const cartCount = (items) => items.reduce((n, i) => n + i.qty, 0)
export const cartSubtotal = (items) => items.reduce((n, i) => n + linePrice(i) * i.qty, 0)
/** A line that cannot be ordered as it is: finished, or fewer left than chosen. */
export const isShort = (item) => item.qty > item.available
/** The photo of the chosen design or colour, or the product's own. */
export const lineImage = (item) => item.image ?? item.product.image
