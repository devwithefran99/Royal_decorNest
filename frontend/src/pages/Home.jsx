import Hero from '../features/home/Hero'
import CategoryShowcase from '../features/home/CategoryShowcase'
import {
  FeaturedProducts,
  Marquee,
  Newsletter,
  Promises,
  StorySplit,
} from '../features/home/HomeSections'
import ReviewWall from '../features/home/ReviewWall'

export default function Home() {
  return (
    <>
      <Hero />
      <Marquee />
      <CategoryShowcase />
      <FeaturedProducts />
      <StorySplit />
      <Promises />
      <ReviewWall />
      <Newsletter />
    </>
  )
}
