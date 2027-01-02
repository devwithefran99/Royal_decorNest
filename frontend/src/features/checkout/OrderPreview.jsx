import { useCallback, useRef } from 'react'
import { motion } from 'framer-motion'
import ProductArt from '../../components/ui/ProductArt'
import Button from '../../components/ui/Button'
import { optionText } from '../../api/catalog'
import { formatPriceBn, toBnDigits } from '../../lib/format'
import { useModal } from '../../lib/useModal'
import { lineImage, linePrice } from '../../store/cartStore'

/** The last look before ordering: exactly what was chosen, in big photos, and where it goes. */
export default function OrderPreview({ items, form, district, amounts, placing, onConfirm, onClose }) {
  const change = useRef(null)
  // While the order is being sent it cannot be closed
  const close = useCallback(() => !placing && onClose(), [placing, onClose])
  useModal(close, change)
  const row = (label, value) => (
    <div className="flex justify-between gap-4"><dt className="text-muted">{label}</dt><dd>{value}</dd></div>
  )

  return (
    <div lang="bn" className="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="preview-title">
      <motion.div className="absolute inset-0 bg-black/55 backdrop-blur-sm" initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }} onClick={close} />
      <motion.div
        initial={{ opacity: 0, y: 60 }}
        animate={{ opacity: 1, y: 0 }}
        exit={{ opacity: 0, y: 60 }}
        transition={{ type: 'spring', stiffness: 380, damping: 36 }}
        className="relative flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-t-[2rem] border border-line bg-bg shadow-2xl sm:rounded-[2rem]"
      >
        <div className="shrink-0 border-b border-line px-5 py-4 short:py-2 sm:px-7">
          <h2 id="preview-title" className="font-display text-2xl short:text-lg">অর্ডারটি একবার দেখে নিন</h2>
          <p className="text-sm text-muted short:hidden">সব ঠিক থাকলে নিশ্চিত করুন।</p>
        </div>

        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5 sm:px-7">
          <ul className="grid gap-4 sm:grid-cols-2">
            {items.map((i) => (
              <li key={i.id} className="flex gap-4 rounded-2xl border border-line bg-surface p-3 sm:flex-col short:flex-row!">
                <div className="h-32 w-32 shrink-0 overflow-hidden rounded-xl bg-ink sm:aspect-square sm:h-auto sm:w-full short:h-28! short:w-28!">
                  <ProductArt image={lineImage(i)} art={i.product.art} label={i.product.name} className="h-full w-full" />
                </div>
                <div className="min-w-0 flex-1 text-sm">
                  {optionText(i) && <p className="text-base font-semibold break-words text-gold-600 dark:text-gold-300">{optionText(i)}</p>}
                  <p className="line-clamp-2">{i.product.name}</p>
                  <p className="mt-1 text-muted">{toBnDigits(i.qty)}টি × {formatPriceBn(linePrice(i))}</p>
                  <p className="font-semibold">{formatPriceBn(linePrice(i) * i.qty)}</p>
                </div>
              </li>
            ))}
          </ul>

          <section className="mt-5 rounded-2xl border border-line p-4 text-sm break-words">
            <h3 className="font-semibold">যেখানে পাঠানো হবে</h3>
            <p className="mt-1">{form.name} · {toBnDigits(form.phone)}</p>
            <p className="text-muted">{form.address}, {form.area}, {district}</p>
            {form.note.trim() && <p className="mt-1 text-muted">নোট: {form.note}</p>}
          </section>

          <dl className="mt-5 space-y-2 text-sm">
            {row('সাবটোটাল', formatPriceBn(amounts.subtotal))}
            {row('ডেলিভারি চার্জ', formatPriceBn(amounts.delivery))}
            {amounts.discount > 0 && row('কুপন ছাড়', `−${formatPriceBn(amounts.discount)}`)}
          </dl>
        </div>

        <div className="shrink-0 border-t border-line px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] short:pb-2 sm:px-7">
          <p className="mb-3 flex items-baseline justify-between gap-4 short:mb-1.5">
            <span className="text-sm font-semibold">মোট, হাতে পেয়ে দেবেন</span>
            <span className="font-display text-2xl text-gold-500 dark:text-gold-300">{formatPriceBn(amounts.total)}</span>
          </p>
          <div className="grid gap-2 sm:grid-cols-[1fr_2fr] short:grid-cols-2">
            <Button onClick={onConfirm} disabled={placing} className="w-full sm:order-2 short:order-2">{placing ? 'অর্ডার হচ্ছে…' : 'অর্ডার নিশ্চিত করুন'}</Button>
            <button ref={change} type="button" onClick={close} disabled={placing} className="rounded-full border border-line py-2.5 text-sm font-semibold transition hover:border-gold-400 disabled:opacity-50">পরিবর্তন করুন</button>
          </div>
        </div>
      </motion.div>
    </div>
  )
}
