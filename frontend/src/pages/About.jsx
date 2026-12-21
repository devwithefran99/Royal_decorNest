import PageHeader from '../components/ui/PageHeader'
import Reveal from '../components/ui/Reveal'
import ProductArt from '../components/ui/ProductArt'
import Button from '../components/ui/Button'

const values = [
  ['Hand-picked', 'Every piece is chosen by our team for quality, finish and how it feels in a real home.'],
  ['Fair prices', 'Premium style should not need a premium budget. We keep margins honest.'],
  ['Careful delivery', 'Fragile items are packed layer by layer and checked before they leave Mugda.'],
]

export default function About() {
  return (
    <>
      <PageHeader eyebrow="Our story" title="Bringing elegance to every corner" subtitle="Decor, gifts and kitchen delights under one roof, from Dhaka to all of Bangladesh." />
      <section className="container-x grid items-center gap-16 py-10 lg:grid-cols-2">
        <Reveal className="overflow-hidden rounded-3xl">
          <ProductArt art={{ shape: 'lamp', palette: 'gold' }} className="aspect-[4/5] w-full" label="Royal DecorNest studio" />
        </Reveal>
        <Reveal delay={0.1}>
          <h2 className="font-display text-4xl leading-tight">A small Dhaka shop with a big family</h2>
          <p className="mt-6 leading-relaxed text-muted">
            Royal DecorNest started with a simple idea: beautiful homes should not be hard to build. What began as a
            Facebook page grew into a community of over 226,000 people who share our love for warm, elegant spaces.
          </p>
          <p className="mt-4 leading-relaxed text-muted">
            Today we offer 500+ products across home decor, kitchen and gifts, delivered with Cash on Delivery to every
            district in Bangladesh.
          </p>
          <Button to="/shop" className="mt-8">Explore the collection</Button>
        </Reveal>
      </section>
      <section className="container-x mt-12 grid gap-4 sm:mt-20 sm:gap-6 md:grid-cols-3">
        {values.map(([t, d], i) => (
          <Reveal key={t} delay={i * 0.1} className="rounded-3xl border border-line bg-surface p-8">
            <p className="font-display text-5xl text-gold-400">0{i + 1}</p>
            <h3 className="mt-6 font-display text-2xl">{t}</h3>
            <p className="mt-3 text-sm leading-relaxed text-muted">{d}</p>
          </Reveal>
        ))}
      </section>
    </>
  )
}
