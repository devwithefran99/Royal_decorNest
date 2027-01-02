import { create } from 'zustand'

// "Fly to cart" animation: a copy of the product picture flies from where it was
// added into the floating cart button (see features/cart/FlyToCart.jsx).
let nextId = 1

// id of the cart button in the mobile bottom nav, the landing spot on phones.
export const MOBILE_CART_ID = 'mobile-cart'

export const useFly = create((set) => ({
  flights: [], // { id, from: {x, y, w, h}, image, art }
  landed: 0, // goes up each time a flight reaches the cart, so the button can bounce

  launch: (from, product, image) => set((s) => ({ flights: [...s.flights, { id: nextId++, from, image, art: product.art }] })),
  land: (id) => set((s) => ({ flights: s.flights.filter((f) => f.id !== id), landed: s.landed + 1 })),
}))

/** Start a flight from an element on the page (the product picture that was clicked). */
export function flyToCart(element, product, image = product.image) {
  const { launch } = useFly.getState()
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  if (!element || reduce) {
    // No animation: just make the cart button bounce.
    useFly.setState((s) => ({ landed: s.landed + 1 }))
    return
  }
  const r = element.getBoundingClientRect()
  // The flight removes itself when its animation ends (FlyToCart calls land).
  launch({ x: r.left, y: r.top, w: r.width, h: r.height }, product, image)
}
