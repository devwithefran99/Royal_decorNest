// The shop's categories. The slugs are the same as Product::CATEGORIES and
// Product::SUBCATEGORIES in the backend. The products come from the API (src/api/catalog.js).
// `art` is the drawing shown when a product has no photo or the photo fails to load.

export const categories = [
  {
    slug: 'home-decor',
    name: 'Home Decor',
    tagline: 'Vases, lamps & statement pieces',
    art: { shape: 'vase', palette: 'gold' },
    image: '/Image/Ornate Golden Lantern Trio.webp', // optional real photo (transparent PNG/WebP)
    subcategories: [
      { slug: 'table-lamp', name: 'Table Lamp' },
      { slug: 'candle-stand', name: 'Candle Stand' },
      { slug: 'vase', name: 'Vases' },
      { slug: 'wall-decor', name: 'Wall Decor' },
      { slug: 'showpiece', name: 'Showpieces' },
    ],
  },
  {
    slug: 'kitchen',
    name: 'Kitchen Delights',
    tagline: 'Jars, serveware & dining',
    art: { shape: 'jar', palette: 'ivory' },
    subcategories: [
      { slug: 'cooker', name: 'Cooker' },
      { slug: 'spoon', name: 'Spoon & Cutlery' },
      { slug: 'blender', name: 'Blender' },
      { slug: 'masala-jar', name: 'Masala Jar' },
      { slug: 'serveware', name: 'Dinner & Serveware' },
    ],
  },
  {
    slug: 'gifts',
    name: 'Gifts',
    tagline: 'Thoughtful, beautifully boxed',
    art: { shape: 'gift', palette: 'rose' },
    subcategories: [
      { slug: 'gift-hamper', name: 'Gift Hamper' },
      { slug: 'scented-candle', name: 'Scented Candles' },
      { slug: 'couple-gift', name: 'Couple Gifts' },
      { slug: 'home-gift', name: 'Home Gifts' },
      { slug: 'corporate-gift', name: 'Corporate Gifts' },
    ],
  },
]
