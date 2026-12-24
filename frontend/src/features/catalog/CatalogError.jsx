import { useRevalidator } from 'react-router'
import Button from '../../components/ui/Button'

/** Shown in place of products when the shop could not be reached. */
export default function CatalogError() {
  const { revalidate, state } = useRevalidator()
  const loading = state === 'loading'
  return (
    <div className="container-x py-16 text-center" role="alert">
      <p className="font-display text-2xl">Could not load the products</p>
      <p className="mt-2 text-muted">Please check your internet and try again.</p>
      <Button onClick={() => revalidate()} disabled={loading} className="mt-6">
        {loading ? 'Loading…' : 'Try again'}
      </Button>
    </div>
  )
}
