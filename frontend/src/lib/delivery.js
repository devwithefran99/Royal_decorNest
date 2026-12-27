// Delivery charge by zone. The backend has the same numbers (OrderService::DELIVERY)
// and refuses an order when the total does not match.
export const DEFAULT_FEES = { inside: 80, suburb: 100, outside: 150 }

export const ZONES = [
  { id: 'inside', label: 'Inside Dhaka city', eta: '1–2 days' },
  // Dhaka district, but outside the city
  { id: 'suburb', label: 'Dhaka suburbs (Savar, Keraniganj, Dhamrai, Dohar, Nawabganj)', eta: '2–4 days' },
  { id: 'outside', label: 'All other districts, including Gazipur and Narayanganj', eta: '2–4 days' },
]
