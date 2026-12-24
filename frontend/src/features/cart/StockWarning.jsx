import { isShort } from '../../store/cartStore'

/** Under a cart line that cannot be ordered as it is. */
export default function StockWarning({ item }) {
  if (!isShort(item)) return null
  return (
    <p className="mt-1 text-xs font-medium text-red-500">
      {item.available === 0 ? 'Out of stock. Please remove it.' : `Only ${item.available} left. Please lower the quantity.`}
    </p>
  )
}
