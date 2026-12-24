import { useEffect } from 'react'
import { Link } from 'react-router'
import { AnimatePresence, motion } from 'framer-motion'
import { LuShoppingBag as ShoppingBag, LuX as X } from 'react-icons/lu'
import ProductArt from '../../components/ui/ProductArt'
import Button from '../../components/ui/Button'
import QtyStepper from './QtyStepper'
import StockWarning from './StockWarning'
import { cartSubtotal, optionText, useCart } from '../../store/cartStore'
import { finalPrice } from '../../api/catalog'
import { formatPrice } from '../../lib/format'

export default function CartDrawer() {
  const { items, isOpen, close, setQty, remove } = useCart()
  const subtotal = cartSubtotal(items)

  useEffect(() => {
    if (!isOpen) return
    const onKey = (e) => e.key === 'Escape' && close()
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [isOpen, close])

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          <motion.div
            className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={close}
          />
          <motion.aside
            className="fixed top-0 right-0 bottom-0 z-50 flex w-[80%] max-w-md flex-col overflow-hidden rounded-l-[2rem] border-l border-line bg-bg shadow-[-20px_0_60px_-10px_rgb(0_0_0/0.45)]"
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ type: 'spring', damping: 30, stiffness: 260 }}
            aria-label="Shopping cart"
          >
            <div className="flex items-center justify-between border-b border-line px-6 py-5">
              <h2 className="font-display text-2xl">Your Cart</h2>
              <button onClick={close} aria-label="Close cart" className="grid h-10 w-10 place-items-center rounded-full hover:bg-fg/5">
                <X size={20} />
              </button>
            </div>

            {items.length === 0 ? (
              <div className="flex flex-1 flex-col items-center justify-center gap-4 px-6 text-center">
                <ShoppingBag size={40} className="text-gold-400" />
                <p className="font-display text-xl">Your cart is empty</p>
                <p className="text-sm text-muted">Find something beautiful for your home.</p>
                <Button to="/shop" onClick={close}>
                  Start shopping
                </Button>
              </div>
            ) : (
              <>
                <ul className="flex-1 divide-y divide-line overflow-y-auto px-6">
                  {items.map((i) => (
                    <motion.li layout key={i.id} className="flex gap-4 py-5">
                      <Link to={`/products/${i.product.slug}`} onClick={close} className="h-24 w-20 shrink-0 overflow-hidden rounded-xl">
                        <ProductArt image={i.product.image} art={i.product.art} className="h-full w-full" label={i.product.name} />
                      </Link>
                      <div className="flex flex-1 flex-col">
                        <p className="text-sm font-medium">{i.product.name}</p>
                        <p className="mt-0.5 text-xs text-muted">
                          {optionText(i)}
                        </p>
                        <StockWarning item={i} />
                        <div className="mt-auto flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                          <QtyStepper value={i.qty} onChange={(q) => setQty(i.id, q)} small />
                          <p className="text-sm font-semibold">{formatPrice(finalPrice(i.product) * i.qty)}</p>
                        </div>
                      </div>
                      <button onClick={() => remove(i.id)} className="self-start text-muted hover:text-fg" aria-label={`Remove ${i.product.name}`}>
                        <X size={16} />
                      </button>
                    </motion.li>
                  ))}
                </ul>
                <div className="border-t border-line px-6 py-6">
                  <div className="flex justify-between text-sm">
                    <span className="text-muted">Subtotal</span>
                    <span className="font-semibold">{formatPrice(subtotal)}</span>
                  </div>
                  <p className="mt-1 text-xs text-muted">Delivery charge is calculated at checkout.</p>
                  <div className="mt-5 grid gap-3">
                    <Button to="/checkout" onClick={close} className="w-full">
                      Checkout · Cash on Delivery
                    </Button>
                    <Button to="/cart" variant="outline" onClick={close} className="w-full">
                      View cart
                    </Button>
                  </div>
                </div>
              </>
            )}
          </motion.aside>
        </>
      )}
    </AnimatePresence>
  )
}
