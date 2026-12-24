// Delivery charge by zone. The backend has the same numbers (OrderService::DELIVERY)
// and refuses an order when the total does not match.
export const DEFAULT_FEES = { inside: 80, outside: 150 }

export const ZONES = [
  { id: 'inside', label: 'Inside Dhaka', eta: '1–2 days' },
  { id: 'outside', label: 'Outside Dhaka', eta: '2–4 days' },
]
