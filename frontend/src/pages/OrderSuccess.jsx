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
      <div className="mt-5 max-w-md space-y-2 leading-relaxed text-muted">
        <p>
          আপনার অর্ডারটি আমরা পেয়েছি। অর্ডার নম্বর <strong className="whitespace-nowrap text-fg">#{number}</strong>।
        </p>
        <p>
          খুব শিগগিরই {state?.phone ? <><strong className="text-fg">{state.phone}</strong> নম্বরে</> : 'আপনাকে'} কল করে আমরা অর্ডারটি কনফার্ম করব।
        </p>
      </div>
      {state?.total && (
        <div className="mt-6 max-w-md leading-relaxed text-muted">
          <p className="text-fg">
            সর্বমোট <strong className="ml-1 font-display text-3xl text-gold-500 dark:text-gold-400">{formatPriceBn(state.total)}</strong>
          </p>
          <p className="mt-1">পণ্য হাতে পেয়ে, দেখে তারপর মূল্য পরিশোধ করবেন।</p>
        </div>
      )}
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
