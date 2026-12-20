import Hero from '../features/home/Hero'
import CategoryShowcase from '../features/home/CategoryShowcase'
import {
  FeaturedProducts,
  Marquee,
  Newsletter,
  Promises,
  StorySplit,
  Testimonials,
} from '../features/home/HomeSections'

export default function Home() {
  return (
    <>
      <Hero />
      <Marquee />
      <CategoryShowcase />
      <FeaturedProducts />
      <StorySplit />
      <Promises />
      <Testimonials />
      <Newsletter />
    </>
  )
}
