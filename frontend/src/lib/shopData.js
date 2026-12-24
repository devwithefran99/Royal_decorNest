import { useRouteLoaderData } from 'react-router'
import { catalogLoaded, loadCatalog } from '../api/catalog'
import { useCart } from '../store/cartStore'

/** Gets the products from the shop and brings the cart's prices and stock up to date. */
export async function refreshShop() {
  await loadCatalog()
  useCart.getState().refresh()
}

/** Loader of the main layout. It never fails: pages that need no products still open. */
export async function shopLoader() {
  try {
    await refreshShop()
  } catch {
    // CatalogError offers to try again
  }
  return { ready: catalogLoaded() }
}

/** False when the products could not be loaded. */
export function useCatalogReady() {
  return useRouteLoaderData('root')?.ready ?? false
}
