import { useLocation, useParams } from 'react-router'
import { motion } from 'framer-motion'
import { Check } from 'lucide-react'
import Button from '../components/ui/Button'
import { formatPrice, SHOP } from '../lib/format'

export default function OrderSuccess() {
  const { number } = useParams()
  const { state } = useLocation()

  return (
    <section className="container-x flex min-h-[80vh] flex-col items-center justify-center pt-28 text-center">
      <motion.div
        initial={{ scale: 0, rotate: -90 }}
        animate={{ scale: 1, rotate: 0 }}
        transition={{ type: 'spring', stiffness: 200, damping: 14 }}
        className="grid h-24 w-24 place-items-center rounded-full bg-gold-400 text-ink shadow-[0_0_80px_rgb(229_181_46/0.5)]"
      >
        <Check size={44} strokeWidth={2.5} />
      </motion.div>
      <p className="eyebrow mt-10">Order confirmed</p>
      <h1 className="mt-3 font-display text-5xl">Thank you{state?.name ? `, ${state.name.split(' ')[0]}` : ''}!</h1>
      <p className="mt-5 max-w-md text-muted">
        Your order <strong className="text-fg">#{number}</strong> has been placed. We’ll call
        {state?.phone ? ` ${state.phone}` : ' you'} to confirm before delivery.
        {state?.total ? <> Please keep <strong className="text-fg">{formatPrice(state.total)}</strong> ready in cash.</> : null}
      </p>
      <div className="mt-10 flex flex-wrap justify-center gap-4">
        <Button to="/shop">Continue shopping</Button>
        <Button variant="outline" onClick={() => window.open(`https://wa.me/${SHOP.phoneIntl}?text=Order%20${number}`, '_blank')}>
          Ask on WhatsApp
        </Button>
      </div>
    </section>
  )
}
