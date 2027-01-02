import { useLocation, useParams } from 'react-router'
import { motion } from 'framer-motion'
import { LuCheck as Check } from 'react-icons/lu'
import Button from '../components/ui/Button'
import ProductArt from '../components/ui/ProductArt'
import { formatPriceBn, SHOP, toBnDigits } from '../lib/format'

export default function OrderSuccess() {
  const { number } = useParams()
  const { state } = useLocation()

  return (
    <section lang="bn" className="container-x flex min-h-[min(80vh,48rem)] flex-col items-center justify-center pt-28 text-center">
      <motion.div
        initial={{ scale: 0, rotate: -90 }}
        animate={{ scale: 1, rotate: 0 }}
        transition={{ type: 'spring', stiffness: 200, damping: 14 }}
        className="grid h-24 w-24 place-items-center rounded-full bg-gold-400 text-ink shadow-[0_0_80px_rgb(229_181_46/0.5)]"
      >
        <Check size={44} strokeWidth={2.5} />
      </motion.div>
      <p className="eyebrow mt-10">অর্ডার সম্পন্ন হয়েছে</p>
      <h1 className="mt-3 font-display text-4xl sm:text-5xl">ধন্যবাদ{state?.name ? `, ${state.name.split(' ')[0]}` : ''}!</h1>
      <div className="mt-5 max-w-md space-y-2 leading-relaxed text-muted">
        <p>
          আপনার অর্ডারটি আমরা পেয়েছি। অর্ডার নম্বর <strong className="whitespace-nowrap text-fg">#{number}</strong>।
        </p>
        <p>
          খুব শিগগিরই {state?.phone ? <><strong className="text-fg">{state.phone}</strong> নম্বরে</> : 'আপনাকে'} কল করে আমরা অর্ডারটি কনফার্ম করব।
        </p>
      </div>
      {state?.items && <Ordered {...state} />}
      <div className="mt-10 flex flex-wrap justify-center gap-4">
        <Button to="/track" state={{ number, phone: state?.phone }}>অর্ডার ট্র্যাক করুন</Button>
        <Button to="/shop" variant="outline">আরও কেনাকাটা করুন</Button>
        <Button variant="outline" onClick={() => window.open(`https://wa.me/${SHOP.phoneIntl}?text=Order%20${number}`, '_blank')}>
          WhatsApp এ জিজ্ঞেস করুন
        </Button>
      </div>
    </section>
  )
}

/** What was just ordered, with the photo of the chosen design or colour. */
function Ordered({ items, subtotal, delivery, discount, total, address }) {
  return (
    <div className="mt-10 w-full max-w-xl rounded-3xl border border-line bg-surface p-5 text-left sm:p-7">
      <h2 className="font-display text-2xl">আপনি যা অর্ডার করেছেন</h2>
      <ul className="mt-5 space-y-4">
        {items.map((i) => (
          <li key={i.id} className="flex items-center gap-4">
            <div className="h-24 w-24 shrink-0 overflow-hidden rounded-xl">
              <ProductArt image={i.image} art={i.art} label={i.name} className="h-full w-full" />
            </div>
            <div className="min-w-0 flex-1 text-sm">
              <p className="font-medium break-words">{i.name}</p>
              {i.option && <p className="font-semibold break-words text-gold-600 dark:text-gold-300">{i.option}</p>}
              <p className="mt-1 text-muted">{toBnDigits(i.qty)}টি × {formatPriceBn(i.price)}</p>
            </div>
            <p className="shrink-0 text-sm font-semibold">{formatPriceBn(i.price * i.qty)}</p>
          </li>
        ))}
      </ul>
      <dl className="mt-5 space-y-2 border-t border-line pt-5 text-sm">
        <div className="flex justify-between"><dt className="text-muted">সাবটোটাল</dt><dd>{formatPriceBn(subtotal)}</dd></div>
        <div className="flex justify-between"><dt className="text-muted">ডেলিভারি চার্জ</dt><dd>{formatPriceBn(delivery)}</dd></div>
        {discount > 0 && <div className="flex justify-between"><dt className="text-muted">কুপন ছাড়</dt><dd>−{formatPriceBn(discount)}</dd></div>}
        <div className="flex items-baseline justify-between border-t border-line pt-3 text-base">
          <dt className="font-semibold">সর্বমোট</dt>
          <dd className="font-display text-2xl text-gold-500 dark:text-gold-400">{formatPriceBn(total)}</dd>
        </div>
      </dl>
      <p className="mt-2 text-sm text-muted">পণ্য হাতে পেয়ে, দেখে তারপর মূল্য পরিশোধ করবেন।</p>
      <p className="mt-4 border-t border-line pt-4 text-sm break-words"><span className="text-muted">যেখানে পাঠানো হবে: </span>{address}</p>
    </div>
  )
}
