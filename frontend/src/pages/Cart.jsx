import { Link } from 'react-router'
import { LuX as X } from 'react-icons/lu'
import PageHeader from '../components/ui/PageHeader'
import ProductArt from '../components/ui/ProductArt'
import Button from '../components/ui/Button'
import QtyStepper from '../features/cart/QtyStepper'
import StockWarning from '../features/cart/StockWarning'
import { cartSubtotal, optionText, useCart } from '../store/cartStore'
import { finalPrice } from '../api/catalog'
import { formatPrice } from '../lib/format'
import { DEFAULT_FEES } from '../lib/delivery'

export default function Cart() {
  const { items, setQty, remove } = useCart()
  const subtotal = cartSubtotal(items)

  if (items.length === 0) {
    return (
      <>
        <PageHeader eyebrow="Cart" title="Your cart is empty" subtitle="Discover pieces that make your home feel royal.">
          <Button to="/shop">Browse the collection</Button>
        </PageHeader>
      </>
    )
  }

  return (
    <>
      <PageHeader eyebrow="Cart" title="Your cart" />
      <div className="container-x grid gap-12 lg:grid-cols-[1fr_24rem]">
        <ul className="divide-y divide-line border-y border-line">
          {items.map((i) => (
            <li key={i.id} className="flex gap-5 py-6">
              <Link to={`/products/${i.product.slug}`} className="h-32 w-28 shrink-0 overflow-hidden rounded-2xl">
                <ProductArt image={i.product.image} art={i.product.art} label={i.product.name} className="h-full w-full" />
              </Link>
              <div className="flex flex-1 flex-col">
                <div className="flex justify-between gap-4">
                  <div>
                    <Link to={`/products/${i.product.slug}`} className="font-display text-xl hover:text-gold-400">
                      {i.product.name}
                    </Link>
                    <p className="mt-1 text-sm text-muted">
                      {[optionText(i), `${formatPrice(finalPrice(i.product))} each`].filter(Boolean).join(' · ')}
                    </p>
                    <StockWarning item={i} />
                  </div>
                  <button onClick={() => remove(i.id)} aria-label={`Remove ${i.product.name}`} className="self-start text-muted hover:text-fg">
                    <X size={18} />
                  </button>
                </div>
                <div className="mt-auto flex items-center justify-between pt-4">
                  <QtyStepper value={i.qty} onChange={(q) => setQty(i.id, q)} small />
                  <p className="font-semibold">{formatPrice(finalPrice(i.product) * i.qty)}</p>
                </div>
              </div>
            </li>
          ))}
        </ul>

        <aside className="h-fit rounded-3xl border border-line bg-surface p-7 lg:sticky lg:top-24">
          <h2 className="font-display text-2xl">Summary</h2>
          <dl className="mt-6 space-y-3 text-sm">
            <Row label="Subtotal" value={formatPrice(subtotal)} />
            <Row label="Delivery inside Dhaka city" value={formatPrice(DEFAULT_FEES.inside)} />
            <Row label="Delivery to Dhaka suburbs" value={formatPrice(DEFAULT_FEES.suburb)} />
            <Row label="Delivery to other districts" value={formatPrice(DEFAULT_FEES.outside)} />
          </dl>
          <p className="mt-4 text-xs text-muted">You’ll choose your area at checkout.</p>
          <Button to="/checkout" className="mt-6 w-full">
            Proceed to checkout
          </Button>
          <Link to="/shop" className="mt-4 block text-center text-sm text-muted hover:text-gold-400">
            Continue shopping
          </Link>
        </aside>
      </div>
    </>
  )
}

function Row({ label, value }) {
  return (
    <div className="flex justify-between">
      <dt className="text-muted">{label}</dt>
      <dd className="font-medium">{value}</dd>
    </div>
  )
}
