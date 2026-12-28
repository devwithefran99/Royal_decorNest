import { LuPackage as Package, LuTruck as Truck } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import { Panel } from './parts'

// No list of past orders yet: mobile numbers are not verified, so anyone could sign up with
// someone else's number and read their orders. Tracking asks for the order number as well.
export default function OrdersSection() {
  return (
    <Panel title="My orders" subtitle="See where your order is.">
      <div className="flex flex-col items-center rounded-2xl bg-surface-2/60 px-5 py-12 text-center">
        <span className="grid h-16 w-16 place-items-center rounded-full bg-gold-400/20 text-gold-600 dark:text-gold-400">
          <Package size={28} />
        </span>
        <p className="mt-5 text-lg font-semibold">Track an order</p>
        <p className="mt-2 max-w-sm text-sm text-muted">Use your order number (like RD10001) and the mobile number you ordered with.</p>
        <Button to="/track" className="mt-6"><Truck size={16} /> Track order</Button>
      </div>
    </Panel>
  )
}
