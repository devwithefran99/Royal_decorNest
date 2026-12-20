// Catalog data access. Today it reads the sample data; in Phase 1B each function
// becomes an API call (e.g. GET /api/v1/products) and the pages stay the same.
import { categories, products, testimonials } from '../data/catalog'

export function getCategories() {
  return categories
}

export function getCategory(slug) {
  return categories.find((c) => c.slug === slug) ?? null
}

export function getProduct(slug) {
  return products.find((p) => p.slug === slug) ?? null
}

export function getFeatured(limit = 8) {
  return products.filter((p) => p.isFeatured).slice(0, limit)
}

export function getNewArrivals(limit = 4) {
  return products.filter((p) => p.isNew).slice(0, limit)
}

export function getRelated(product, limit = 4) {
  return products
    .filter((p) => p.category === product.category && p.slug !== product.slug)
    .slice(0, limit)
}

export function getTestimonials() {
  return testimonials
}

/**
 * Filter + sort for the Shop page.
 * @param {{category?: string, sub?: string, q?: string, sort?: string, maxPrice?: number}} opts
 */
export function listProducts({ category, sub, q, sort = 'featured', maxPrice } = {}) {
  let list = [...products]
  if (category) list = list.filter((p) => p.category === category)
  if (sub) list = list.filter((p) => p.subcategory === sub)
  if (q) {
    const term = q.toLowerCase()
    list = list.filter((p) => `${p.name} ${p.short} ${p.material}`.toLowerCase().includes(term))
  }
  if (maxPrice) list = list.filter((p) => finalPrice(p) <= maxPrice)

  const sorters = {
    featured: (a, b) => Number(b.isFeatured) - Number(a.isFeatured),
    newest: (a, b) => Number(b.isNew) - Number(a.isNew),
    'price-asc': (a, b) => finalPrice(a) - finalPrice(b),
    'price-desc': (a, b) => finalPrice(b) - finalPrice(a),
  }
  return list.sort(sorters[sort] ?? sorters.featured)
}

export function finalPrice(product) {
  return product.salePrice ?? product.price
}
