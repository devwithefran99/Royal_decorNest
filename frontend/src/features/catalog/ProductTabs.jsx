import ProductReviews from '../reviews/ProductReviews'

/** Below the product: its full description and the customer reviews, one at a time. */
export default function ProductTabs({ ref, product, tab, onChange }) {
  const tabs = [
    // Without a text there is nothing to open
    ...(product.description ? [{ id: 'description', label: 'Description' }] : []),
    { id: 'reviews', label: 'Customer reviews', count: product.reviewsCount },
  ]

  function onKeyDown(e) {
    if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return
    const next = tabs.find((t) => t.id !== tab)
    if (!next) return
    e.preventDefault()
    onChange(next.id)
    document.getElementById(`tab-${next.id}`)?.focus()
  }

  return (
    <section ref={ref} aria-label="More about this product" className="container-x mt-12 scroll-mt-20 sm:mt-16 lg:mt-24">
      <div role="tablist" aria-label="Description and reviews" onKeyDown={onKeyDown} className="flex gap-6 border-b border-line sm:gap-10">
        {tabs.map(({ id, label, count }) => (
          <button
            key={id}
            id={`tab-${id}`}
            type="button"
            role="tab"
            aria-selected={tab === id}
            aria-controls={`panel-${id}`}
            tabIndex={tab === id ? 0 : -1}
            onClick={() => onChange(id)}
            className={`-mb-px border-b-2 py-4 font-display text-lg whitespace-nowrap transition sm:text-2xl ${tab === id ? 'border-gold-400 text-fg' : 'border-transparent text-muted hover:text-fg'}`}
          >
            {label}{count > 0 && ` (${count})`}
          </button>
        ))}
      </div>

      {product.description && (
        <div role="tabpanel" id="panel-description" aria-labelledby="tab-description" hidden={tab !== 'description'} className="pt-6 sm:pt-10">
          <p className="max-w-3xl leading-relaxed break-words whitespace-pre-line text-muted">{product.description}</p>
        </div>
      )}
      {/* Only hidden, so a half-written review is still there after a look at the description */}
      <div role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" hidden={tab !== 'reviews'} className="pt-6 sm:pt-10">
        <ProductReviews product={product} />
      </div>
    </section>
  )
}
