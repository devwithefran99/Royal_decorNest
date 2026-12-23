import { useLocation, useParams } from 'react-router'
import { motion } from 'framer-motion'
import { LuCheck as Check } from 'react-icons/lu'
import Button from '../components/ui/Button'
import { formatPriceBn, SHOP } from '../lib/format'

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
      <p className="mt-5 max-w-md leading-relaxed text-muted">
        আপনার অর্ডার <strong className="text-fg">#{number}</strong> নেওয়া হয়েছে। ডেলিভারির আগে আমরা
        {state?.phone ? <> <strong className="text-fg">{state.phone}</strong> নম্বরে</> : ' আপনাকে'} কল করে কনফার্ম করব।
        {state?.total ? <> অনুগ্রহ করে <strong className="text-fg">{formatPriceBn(state.total)}</strong> নগদ প্রস্তুত রাখুন।</> : null}
      </p>
      <div className="mt-10 flex flex-wrap justify-center gap-4">
        <Button to="/shop">আরও কেনাকাটা করুন</Button>
        <Button variant="outline" onClick={() => window.open(`https://wa.me/${SHOP.phoneIntl}?text=Order%20${number}`, '_blank')}>
          WhatsApp এ জিজ্ঞেস করুন
        </Button>
      </div>
    </section>
  )
}
