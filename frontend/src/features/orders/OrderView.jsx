import {
  LuCheck as Check,
  LuCircleX as CircleX,
  LuClipboardList as ClipboardList,
  LuHouse as House,
  LuPackageCheck as PackageCheck,
  LuTruck as Truck,
  LuUndo2 as Undo,
} from 'react-icons/lu'
import { formatPriceBn, formatTimeBn, toBnDigits } from '../../lib/format'

// In order. `date` is the field with its time; the shop does not record when a parcel left.
const STEPS = [
  { status: 'pending', label: 'অর্ডার পেয়েছি', text: 'আমরা কল করে অর্ডারটি কনফার্ম করব।', Icon: ClipboardList, date: 'placed_at' },
  { status: 'confirmed', label: 'কনফার্ম হয়েছে', text: 'আপনার পণ্য প্যাক করা হচ্ছে।', Icon: PackageCheck, date: 'confirmed_at' },
  { status: 'shipped', label: 'ডেলিভারির পথে', text: 'পণ্য আপনার ঠিকানায় যাচ্ছে।', Icon: Truck },
  { status: 'delivered', label: 'ডেলিভারি হয়েছে', text: 'আমাদের সাথে কেনাকাটার জন্য ধন্যবাদ।', Icon: House, date: 'delivered_at' },
]

// These end the order, so the steps are not shown
const ENDED = {
  cancelled: { label: 'অর্ডারটি বাতিল হয়েছে', text: 'কোনো প্রশ্ন থাকলে আমাদের কল করুন।', Icon: CircleX },
  returned: { label: 'অর্ডারটি ফেরত এসেছে', text: 'কোনো প্রশ্ন থাকলে আমাদের কল করুন।', Icon: Undo },
}

/** One order in full, as a card with its number. */
export default function OrderView({ order }) {
  return (
    <section className="rounded-3xl border border-line bg-surface p-5 sm:p-7">
      <h2 className="font-display text-2xl">অর্ডার #{order.number}</h2>
      {ENDED[order.status] && order.placed_at && <p className="mt-1 text-sm text-muted">অর্ডারের সময়: {formatTimeBn(order.placed_at)}</p>}
      <OrderDetails order={order} />
    </section>
  )
}

/** Where the order is, its products and the money. */
export function OrderDetails({ order }) {
  const ended = ENDED[order.status]

  return (
    <>
      {ended ? <Ended {...ended} /> : <Steps order={order} />}

      <ul className="mt-6 space-y-3 border-t border-line pt-6 text-sm">
        {order.items.map((item, i) => (
          <li key={i} className="flex justify-between gap-4">
            <span className="min-w-0">
              <span className="block font-medium break-words">{item.name}</span>
              <span className="text-xs text-muted">
                {item.option !== 'Standard' && `${item.option} · `}
                {toBnDigits(item.quantity)}টি
              </span>
            </span>
            <span className="shrink-0 font-semibold">{formatPriceBn(item.total)}</span>
          </li>
        ))}
      </ul>
      <dl className="mt-5 space-y-2 border-t border-line pt-5 text-sm">
        <Row label="সাবটোটাল" value={formatPriceBn(order.subtotal)} />
        <Row label="ডেলিভারি চার্জ" value={formatPriceBn(order.delivery_charge)} />
        {order.discount > 0 && <Row label="ছাড়" value={`−${formatPriceBn(order.discount)}`} />}
        <div className="flex items-baseline justify-between border-t border-line pt-3 text-base">
          <dt className="font-semibold">মোট</dt>
          <dd className="font-display text-2xl text-gold-500 dark:text-gold-400">{formatPriceBn(order.total)}</dd>
        </div>
        {order.advance > 0 && (
          <>
            <Row label="অগ্রিম পেয়েছি" value={`−${formatPriceBn(order.advance)}`} />
            {!ended && order.status !== 'delivered' && (
              <div className="flex justify-between gap-4 text-base font-semibold">
                <dt>ডেলিভারির সময় দিতে হবে</dt>
                <dd>{formatPriceBn(order.to_collect)}</dd>
              </div>
            )}
          </>
        )}
      </dl>
    </>
  )
}

function Steps({ order }) {
  const now = STEPS.findIndex((s) => s.status === order.status)

  return (
    <ol className="mt-6">
      {STEPS.map(({ status, label, text, Icon, date }, i) => {
        const done = i <= now
        const time = date && order[date]
        return (
          <li key={status} aria-current={i === now ? 'step' : undefined} className="relative flex gap-4 pb-7 last:pb-0">
            {i < STEPS.length - 1 && <span aria-hidden className={`absolute top-10 bottom-0 left-5 w-0.5 -translate-x-1/2 ${i < now ? 'bg-gold-400' : 'bg-line'}`} />}
            <span className={`grid h-10 w-10 shrink-0 place-items-center rounded-full ${done ? 'bg-gold-400 text-ink' : 'border border-line text-muted'} ${i === now ? 'ring-4 ring-gold-400/25' : ''}`}>
              {i < now ? <Check size={18} /> : <Icon size={18} />}
            </span>
            <div className="pt-1.5">
              <p className={done ? 'font-semibold' : 'text-muted'}>{label}</p>
              {done && time && <p className="mt-0.5 text-xs text-muted">{formatTimeBn(time)}</p>}
              {i === now && <p className="mt-1 text-sm text-muted">{text}</p>}
            </div>
          </li>
        )
      })}
    </ol>
  )
}

function Ended({ label, text, Icon }) {
  return (
    <div className="mt-6 flex items-center gap-4 rounded-2xl border border-red-500/40 bg-red-500/10 p-4">
      <Icon size={26} className="shrink-0 text-red-500" />
      <div>
        <p className="font-semibold">{label}</p>
        <p className="text-sm text-muted">{text}</p>
      </div>
    </div>
  )
}

/** The status in a few words, for a list of orders. */
export function OrderStatus({ status }) {
  const { label } = ENDED[status] ?? STEPS.find((s) => s.status === status) ?? {}
  if (!label) return null
  return (
    <span className={`inline-block rounded-full px-2.5 py-1 text-xs font-medium ${ENDED[status] ? 'bg-red-500/10 text-red-500' : 'bg-gold-400/20 text-gold-600 dark:text-gold-400'}`}>
      {label}
    </span>
  )
}

function Row({ label, value }) {
  return (
    <div className="flex justify-between">
      <dt className="text-muted">{label}</dt>
      <dd>{value}</dd>
    </div>
  )
}
