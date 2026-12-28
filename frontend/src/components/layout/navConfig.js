import { getCategories } from '../../api/catalog'
import { useCatalogReady } from '../../lib/shopData'

// Main menu, used by the desktop navbar and the mobile sidebar.
// Items with `children` open a dropdown (desktop) or an accordion (mobile).
const nav = (categories) => [
  { label: 'Home', to: '/' },
  {
    label: 'Shop',
    to: '/shop',
    children: [
      { label: 'Shop All', to: '/shop', desc: 'Every piece in the collection' },
      ...categories.map((c) => ({ label: c.name, to: `/category/${c.slug}`, desc: c.tagline })),
    ],
  },
  {
    label: 'Pages',
    children: [
      { label: 'My Account', to: '/account' },
      { label: 'Track Order', to: '/track' },
      { label: 'Cart', to: '/cart' },
      { label: 'FAQ', to: '/page/faq' },
      { label: 'Shipping & Returns', to: '/page/shipping-returns' },
      { label: 'Privacy Policy', to: '/page/privacy' },
      { label: 'Terms & Conditions', to: '/page/terms' },
    ],
  },
  { label: 'About Us', to: '/about' },
  { label: 'Contact', to: '/contact' },
]

export function useNav() {
  useCatalogReady() // the categories appear after a retry
  return nav(getCategories())
}

/** True when the current path belongs to this menu item (or one of its children). */
export function isActive(item, pathname) {
  if (item.to === '/') return pathname === '/'
  if (item.to && pathname.startsWith(item.to)) return true
  return (item.children ?? []).some((c) => c.to !== '/' && pathname.startsWith(c.to))
}
