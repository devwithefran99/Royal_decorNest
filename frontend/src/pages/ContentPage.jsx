import { useParams } from 'react-router'
import PageHeader from '../components/ui/PageHeader'
import NotFound from './NotFound'

// Simple text pages. [guess] Draft wording; the owner should review before launch.
const PAGES = {
  faq: {
    title: 'Frequently asked questions',
    sections: [
      ['How do I pay?', 'We accept Cash on Delivery everywhere in Bangladesh. Pay the delivery rider when your order arrives. Online payment is coming soon.'],
      ['How much is delivery?', '৳80 inside Dhaka and ৳150 outside Dhaka. Some products have free delivery, shown on the product page.'],
      ['How long does delivery take?', 'Usually 1–2 days inside Dhaka and 2–4 days outside Dhaka.'],
      ['Do I need an account?', 'No. You can order as a guest with just your name, mobile number and address.'],
    ],
  },
  'shipping-returns': {
    title: 'Shipping & returns',
    sections: [
      ['Delivery', 'We deliver to all 64 districts. You will receive a call to confirm your order before it ships.'],
      ['Damaged items', 'Please check your parcel in front of the rider. If anything arrives broken, tell us within 24 hours with a photo and we will replace it.'],
      ['Returns', 'Unused items in original packaging can be returned within 3 days. Delivery charges are not refundable.'],
    ],
  },
  privacy: {
    title: 'Privacy policy',
    sections: [
      ['What we collect', 'Your name, phone number, address and optional email, only to process and deliver your orders.'],
      ['What we never do', 'We never sell your information. We share your address only with our delivery partner.'],
    ],
  },
  terms: {
    title: 'Terms & conditions',
    sections: [
      ['Orders', 'An order is confirmed after our team calls you. Prices are in Bangladeshi Taka (BDT).'],
      ['Product colours', 'Colours may look slightly different on screen than in real life.'],
    ],
  },
}

export default function ContentPage() {
  const { page } = useParams()
  const data = PAGES[page]
  if (!data) return <NotFound />
  return (
    <>
      <PageHeader eyebrow="Help" title={data.title} />
      <section className="container-x max-w-3xl space-y-10">
        {data.sections.map(([h, p]) => (
          <div key={h} className="border-b border-line pb-8">
            <h2 className="font-display text-2xl">{h}</h2>
            <p className="mt-3 leading-relaxed text-muted">{p}</p>
          </div>
        ))}
      </section>
    </>
  )
}
