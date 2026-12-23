import Hero from '../features/home/Hero'
import CategoryShowcase from '../features/home/CategoryShowcase'
import {
  BestSellers,
  Marquee,
  NewArrivals,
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
      <BestSellers />
      <NewArrivals />
      <StorySplit />
      <Promises />
      <ReviewWall />
      <Newsletter />
    </>
  )
}
