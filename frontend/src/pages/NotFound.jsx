import Button from '../components/ui/Button'

export default function NotFound() {
  return (
    <section className="container-x flex min-h-[min(80vh,48rem)] flex-col items-center justify-center pt-24 text-center">
      <p className="text-gold-shine font-display text-[10rem] leading-none">404</p>
      <h1 className="mt-4 font-display text-3xl">This page has moved out</h1>
      <p className="mt-3 text-muted">The page you’re looking for doesn’t exist.</p>
      <Button to="/" className="mt-8">Back to home</Button>
    </section>
  )
}
