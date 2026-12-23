import { useMatch } from 'react-router'
import { getProduct } from '../api/catalog'

/**
 * True on a real product's page. There, phones show "Buy now" and "Add to cart"
 * instead of the bottom nav, and the header shows the cart. A wrong product
 * address keeps the normal nav.
 */
export function useOnProductPage() {
  const match = useMatch('/products/:slug')
  return Boolean(match && getProduct(match.params.slug))
}
