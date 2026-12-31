// Products and categories from the shop (GET /api/catalog). They are loaded once, before the pages
// show (lib/shopData.js), so everything below can simply read them.
import { categoryArt } from '../lib/categoryIcons'
import { api } from './client'

let products = []
let categories = []
let numbers = {}
let sectionPhotos = {}
let heroSlides = []
let reviewShots = []
let loaded = false

export async function loadCatalog() {
  const data = await api('/catalog', { timeout: 15000 })
  categories = data.categories // { slug, name, tagline, icon, subcategories }; before the products, which use them
  products = data.products.map(toProduct)
  numbers = data.numbers ?? {}
  sectionPhotos = data.photos ?? {}
  heroSlides = (data.hero ?? []).map(({ image, ...slide }) => ({ ...slide, src: image }))
  reviewShots = (data.review_shots ?? []).map(({ image, source }) => ({ src: image, source }))
  loaded = true
}

export function catalogLoaded() {
  return loaded
}

/** { followers, products, rating }: texts like "230K+" from the admin. A missing one is not shown. */
export function getShopNumbers() {
  return numbers
}

/** Photos staff uploaded: { kitchen_1, kitchen_2, about_hero, about_story_1, about_story_2 }. For a missing one, show the built-in photo. */
export function getSectionPhotos() {
  return sectionPhotos
}

/** The home page's big slides from the admin, in the same shape as builtInSlides (HeroSlider.jsx). */
export function getHeroSlides() {
  return heroSlides
}

/** Review images from the admin, newest first: { src, source }. */
export function getReviewShots() {
  return reviewShots
}

function toProduct(p) {
  return {
    slug: p.slug,
    name: p.name,
    category: p.category,
    subcategory: p.subcategory,
    short: p.short_description ?? '', // under the price
    description: p.description ?? '', // the Description tab
    images: p.images,
    image: p.images[0] ?? null,
    art: categoryArt(getCategory(p.category)?.icon),
    price: p.price,
    salePrice: p.selling_price < p.price ? p.selling_price : null,
    isFeatured: p.is_featured,
    isNew: p.is_new,
    rating: p.rating, // average of the approved reviews, null without any
    reviewsCount: p.reviews_count ?? 0,
    variants: p.variants, // { id, color, size, available }
    inStock: p.variants.some((v) => v.available > 0),
  }
}

/** The one to start with: in stock if possible. */
export function firstVariant(variants) {
  return variants.find((v) => v.available > 0) ?? variants[0]
}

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

/** Same-category pieces first, topped up from other categories so the row is always full. */
export function getRelated(product, limit = 4) {
  const others = products.filter((p) => p.slug !== product.slug)
  const same = others.filter((p) => p.category === product.category)
  const rest = others.filter((p) => p.category !== product.category && p.isFeatured)
  return [...same, ...rest].slice(0, limit)
}

/**
 * Filter + sort for the Shop page.
 * @param {{category?: string, sub?: string, q?: string, sort?: string, maxPrice?: number, onSale?: boolean}} opts
 */
export function listProducts({ category, sub, q, sort = 'featured', maxPrice, onSale } = {}) {
  let list = [...products]
  if (category) list = list.filter((p) => p.category === category)
  if (sub) list = list.filter((p) => p.subcategory === sub)
  if (q) {
    const term = q.toLowerCase()
    list = list.filter((p) => `${p.name} ${p.short} ${p.description}`.toLowerCase().includes(term))
  }
  if (maxPrice) list = list.filter((p) => finalPrice(p) <= maxPrice)
  if (onSale) list = list.filter((p) => p.salePrice && p.salePrice < p.price)

  const sorters = {
    featured: (a, b) => Number(b.isFeatured) - Number(a.isFeatured),
    newest: () => 0, // the API sends the newest first
    'price-asc': (a, b) => finalPrice(a) - finalPrice(b),
    'price-desc': (a, b) => finalPrice(b) - finalPrice(a),
  }
  return list.sort(sorters[sort] ?? sorters.featured)
}

/** How many products are in a category (or one of its subcategories). */
export function countProducts({ category, sub } = {}) {
  return products.filter((p) => (!category || p.category === category) && (!sub || p.subcategory === sub)).length
}

export function finalPrice(product) {
  return product.salePrice ?? product.price
}
