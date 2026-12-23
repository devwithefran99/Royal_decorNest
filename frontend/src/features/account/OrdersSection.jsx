import { LuPackage as Package, LuShoppingBag as ShoppingBag } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import { SHOP } from '../../lib/format'
import { Panel } from './parts'

// Order history comes with the Orders module; until then we say so instead of showing "0 orders".
export default function OrdersSection() {
  return (
    <Panel title="My orders" subtitle="Track your orders and see past ones.">
      <div className="flex flex-col items-center rounded-2xl bg-surface-2/60 px-5 py-12 text-center">
        <span className="grid h-16 w-16 place-items-center rounded-full bg-gold-400/20 text-gold-600 dark:text-gold-400">
          <Package size={28} />
        </span>
        <p className="mt-5 text-lg font-semibold">Order history is coming soon</p>
        <p className="mt-2 max-w-sm text-sm text-muted">
          Already ordered? Call us at{' '}
          <a href={`tel:+${SHOP.phoneIntl}`} className="font-medium whitespace-nowrap text-fg underline">{SHOP.phone}</a> for an update.
        </p>
        <Button to="/shop" className="mt-6"><ShoppingBag size={16} /> Browse the shop</Button>
      </div>
    </Panel>
  )
}
