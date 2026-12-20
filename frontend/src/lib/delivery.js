// Delivery charge rules. The backend will use the same rules (Phase 1B);
// on the frontend this is only for showing the customer an estimate.

// Shop default fees (confirmed by the owner).
export const DEFAULT_FEES = { inside: 80, outside: 150 }

export const ZONES = [
  { id: 'inside', label: 'Inside Dhaka', eta: '1–2 days' },
  { id: 'outside', label: 'Outside Dhaka', eta: '2–4 days' },
]

/**
 * An order pays the highest delivery charge among its paid-delivery items, once.
 * Free if every item has free delivery.
 * @param {Array<{product: object}>} items
 * @param {'inside'|'outside'} zone
 */
export function deliveryCharge(items, zone) {
  const paid = items.filter((i) => !i.product.isFreeDelivery)
  if (paid.length === 0) return 0
  const key = zone === 'inside' ? 'deliveryInsideDhaka' : 'deliveryOutsideDhaka'
  return Math.max(...paid.map((i) => i.product[key] ?? DEFAULT_FEES[zone]))
}
