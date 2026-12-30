import { formatPriceBn } from './format'

/** Taka off the products. Same rule as Coupon::discountFor() in the backend, which has the last word. */
export function couponDiscount(coupon, subtotal) {
  if (!coupon || subtotal < (coupon.min_subtotal ?? 0)) return 0
  const off = coupon.type === 'percent' ? Math.floor((subtotal * coupon.value) / 100) : coupon.value
  return Math.min(off, subtotal)
}

/** Why the shop refused a coupon, in Bangla. */
const REFUSED = {
  invalid: 'এই কুপন কোডটি সঠিক নয়।',
  expired: 'এই কুপনের মেয়াদ শেষ হয়ে গেছে।',
  used_up: 'এই কুপনটি আর ব্যবহার করা যাবে না।',
  already_used: 'আপনি এই কুপনটি আগে ব্যবহার করেছেন।',
  min: 'এই কুপনের জন্য আরও বেশি টাকার পণ্য লাগবে।',
}

export const couponRefusal = (why) => REFUSED[why] ?? REFUSED.invalid

/** "আরও ৳২০০ এর পণ্য নিলে কুপনটি কাজ করবে।", or nothing when the cart is big enough. */
export function couponShortBy(coupon, subtotal) {
  const missing = (coupon?.min_subtotal ?? 0) - subtotal
  return missing > 0 ? `আরও ${formatPriceBn(missing)} এর পণ্য নিলে কুপনটি কাজ করবে।` : ''
}
