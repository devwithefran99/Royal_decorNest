import { useParams } from 'react-router'
import PageHeader from '../components/ui/PageHeader'
import NotFound from './NotFound'

// Simple text pages. [guess] Draft wording; the owner should review before launch.
// Google gets the same words from backend/config/seo.php: change both.
const PAGES = {
  faq: {
    title: 'Frequently asked questions',
    sections: [
      ['How do I pay?', 'We accept Cash on Delivery everywhere in Bangladesh. Pay the delivery rider when your order arrives. Orders over ৳5,000 and fragile items, such as table lamps and glass pieces, need a part payment in advance. We tell you the amount when we call to confirm. Online payment is coming soon.'],
      ['How much is delivery?', '৳80 inside Dhaka city, ৳100 in the Dhaka suburbs (Savar, Keraniganj, Dhamrai, Dohar and Nawabganj), and ৳150 in all other districts, including Gazipur and Narayanganj.'],
      ['How long does delivery take?', 'Usually 1–2 days inside Dhaka city and 2–4 days outside.'],
      ['Do I need an account?', 'No. You can order as a guest with just your name, mobile number and address.'],
    ],
  },
  'shipping-returns': {
    title: 'Shipping & returns',
    sections: [
      ['Delivery', 'We deliver to all 64 districts. You will receive a call to confirm your order before it ships.'],
      ['Damaged items', 'Check your parcel in front of the rider before you pay. If anything is broken or wrong, show the rider and call or WhatsApp us right then, and we will replace it. Once the rider has left, we cannot replace or exchange a damaged or wrong item.'],
      ['Returns', 'You can return or exchange an item only while the rider is with you. Give it back to the rider and call us right then. We send the exchange after the item comes back to us. We do not give refunds.'],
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
