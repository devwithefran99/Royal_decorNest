import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router'
import { LuChevronDown as ChevronDown, LuPackage as Package, LuShoppingBag as ShoppingBag } from 'react-icons/lu'
import { api } from '../../api/client'
import Button from '../../components/ui/Button'
import { formatPriceBn, formatTimeBn, toBnDigits } from '../../lib/format'
import { useAuth } from '../../store/authStore'
import { OrderDetails, OrderStatus } from '../orders/OrderView'
import { FormError, Panel } from './parts'

// Only orders placed while signed in. Mobile numbers are not verified, so guest and staff orders
// with the same number are left out: anyone could sign up with someone else's number to read them.
export default function OrdersSection() {
  const signOut = useAuth((s) => s.signOut)
  const [orders, setOrders] = useState(null) // null until the first page is here
  const [cursor, setCursor] = useState(null)
  const [busy, setBusy] = useState(true)
  const [problem, setProblem] = useState('')

  const load = useCallback(async (from) => {
    setBusy(true)
    setProblem('')
    try {
      const data = await api(`/customer/orders${from ? `?cursor=${encodeURIComponent(from)}` : ''}`, { timeout: 15000 })
      setOrders((shown) => (from ? [...shown, ...data.orders] : data.orders))
      setCursor(data.next_cursor)
    } catch (err) {
      if (err.status === 401) return signOut()
      setProblem(err.message)
    } finally {
      setBusy(false)
    }
  }, [signOut])

  useEffect(() => { load() }, [load])

  return (
    <Panel title="My orders" subtitle="Orders you placed while signed in.">
      <div className="space-y-4" aria-busy={busy}>
        {!orders && busy && <Loading />}
        {orders?.length === 0 && <Empty />}
        {orders?.length > 0 && (
          <ul className="space-y-3">
            {orders.map((order) => <OrderRow key={order.number} order={order} />)}
          </ul>
        )}
        <FormError>{problem}</FormError>
        {(problem || cursor) && (
          <Button type="button" variant="outline" disabled={busy} onClick={() => load(cursor)} className="w-full">
            {busy ? 'Loading…' : problem ? 'Try again' : 'Show more'}
          </Button>
        )}
      </div>
      <p className="mt-6 border-t border-line pt-5 text-sm text-muted">
        Ordered without signing in?{' '}
        <Link to="/track" className="font-medium text-gold-600 hover:underline dark:text-gold-400">Track it here</Link>
      </p>
    </Panel>
  )
}

function OrderRow({ order }) {
  const [open, setOpen] = useState(false)
  const pieces = order.items.reduce((sum, item) => sum + item.quantity, 0)

  return (
    <li lang="bn" className="rounded-2xl border border-line">
      <button type="button" onClick={() => setOpen(!open)} aria-expanded={open} className="flex w-full items-center gap-3 p-4 text-left">
        <span className="min-w-0 flex-1">
          <span className="flex flex-wrap items-center gap-x-3 gap-y-1.5">
            <span className="font-semibold">#{order.number}</span>
            <OrderStatus status={order.status} />
          </span>
          <span className="mt-1.5 block text-xs text-muted">
            {order.placed_at && `${formatTimeBn(order.placed_at)} · `}{toBnDigits(pieces)}টি পণ্য
          </span>
        </span>
        <span className="shrink-0 font-semibold">{formatPriceBn(order.total)}</span>
        <ChevronDown size={18} className={`shrink-0 text-muted transition-transform ${open ? 'rotate-180' : ''}`} />
      </button>
      {open && <div className="border-t border-line px-4 pb-5"><OrderDetails order={order} /></div>}
    </li>
  )
}

function Loading() {
  return (
    <div role="status" aria-label="Loading your orders" className="space-y-3">
      {[1, 2, 3].map((i) => <div key={i} className="h-20 animate-pulse rounded-2xl bg-surface-2" />)}
    </div>
  )
}

function Empty() {
  return (
    <div className="flex flex-col items-center rounded-2xl bg-surface-2/60 px-5 py-12 text-center">
      <span className="grid h-16 w-16 place-items-center rounded-full bg-gold-400/20 text-gold-600 dark:text-gold-400">
        <Package size={28} />
      </span>
      <p className="mt-5 text-lg font-semibold">No orders yet</p>
      <p className="mt-2 max-w-sm text-sm text-muted">Orders you place while signed in will show here.</p>
      <Button to="/shop" className="mt-6"><ShoppingBag size={16} /> Start shopping</Button>
    </div>
  )
}
