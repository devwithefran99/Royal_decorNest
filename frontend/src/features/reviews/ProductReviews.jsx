import { useEffect, useState } from 'react'
import { LuCircleCheck as CircleCheck, LuPenLine as Pen } from 'react-icons/lu'
import { api } from '../../api/client'
import Button from '../../components/ui/Button'
import Lightbox from '../../components/ui/Lightbox'
import { SectionHeading } from '../home/HomeSections'
import ReviewForm from './ReviewForm'
import Stars from './Stars'

const day = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Dhaka' })

/** The approved reviews of a product, and the form to write one. */
export default function ProductReviews({ product }) {
  const [summary, setSummary] = useState(null)
  const [reviews, setReviews] = useState([])
  const [page, setPage] = useState(1)
  const [hasMore, setHasMore] = useState(false)
  const [state, setState] = useState('loading') // loading, ready, failed
  const [writing, setWriting] = useState(false)
  const [sent, setSent] = useState('')
  const [viewer, setViewer] = useState({ shots: [], index: null })

  useEffect(() => {
    let gone = false
    api(`/products/${product.slug}/reviews?page=${page}`, { timeout: 15000 })
      .then((data) => {
        if (gone) return
        setSummary(data.summary)
        // A review approved in the meantime moves the pages, so one may come twice
        setReviews((old) => [...old, ...data.reviews.filter((r) => !old.some((o) => o.id === r.id))])
        setHasMore(data.has_more)
        setState('ready')
      })
      .catch(() => !gone && setState('failed'))
    return () => {
      gone = true
    }
  }, [product.slug, page])

  function openPhotos(review, index) {
    setViewer({ shots: review.photos.map((src, i) => ({ src, alt: `Photo ${i + 1} from ${review.name}` })), index })
  }

  return (
    <section id="reviews" className="container-x mt-12 scroll-mt-24 sm:mt-16 lg:mt-24">
      <SectionHeading eyebrow="From our customers" title="Customer reviews" />

      <div className="grid items-start gap-8 lg:grid-cols-[20rem_1fr] lg:gap-12">
        <div className="rounded-3xl border border-line bg-surface p-5 sm:p-7">
          {summary?.count > 0 && (
            <div className="mb-6">
              <div className="flex items-center gap-4">
                <span className="font-display text-5xl">{summary.average}</span>
                <span>
                  <Stars value={summary.average} size={18} />
                  <span className="mt-1 block text-sm text-muted">{summary.count} {summary.count === 1 ? 'review' : 'reviews'}</span>
                </span>
              </div>
              <ul className="mt-5 space-y-2 text-sm text-muted">
                {summary.stars.map(({ star, count }) => (
                  <li key={star} className="flex items-center gap-3">
                    <span className="w-7 shrink-0 tabular-nums">{star} ★</span>
                    <span aria-hidden className="h-2 flex-1 overflow-hidden rounded-full bg-surface-2">
                      <span className="block h-full rounded-full bg-gold-400" style={{ width: `${(count / summary.count) * 100}%` }} />
                    </span>
                    <span className="w-6 shrink-0 text-right tabular-nums">{count}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}
          <p className="text-sm text-muted">Used this product? Tell others what you think.</p>
          <Button type="button" onClick={() => { setWriting(true); setSent('') }} disabled={writing} className="mt-4 w-full">
            <Pen size={16} /> Write a review
          </Button>
        </div>

        <div className="min-w-0">
          <div role="status">
            {sent && (
              <p className="mb-5 flex items-center gap-3 rounded-2xl bg-emerald-500/10 p-4 text-sm font-medium text-emerald-700 dark:text-emerald-400">
                <CircleCheck size={20} className="shrink-0" /> {sent}
              </p>
            )}
          </div>
          <div className="space-y-5">
            {writing && (
              <ReviewForm
                product={product}
                onCancel={() => setWriting(false)}
                onSent={(message) => {
                  setWriting(false)
                  setSent(message)
                }}
              />
            )}

            {state === 'ready' && !reviews.length && !writing && !sent && (
              <p className="rounded-3xl border border-dashed border-line p-8 text-center text-muted">No reviews yet. Be the first to write one.</p>
            )}
            {reviews.map((review) => <ReviewCard key={review.id} review={review} onOpen={(i) => openPhotos(review, i)} />)}

            {state === 'failed' && <p className="text-sm text-muted">The reviews could not be loaded. Refresh the page to try again.</p>}
            {hasMore && state !== 'failed' && (
              <Button type="button" variant="outline" disabled={state === 'loading'} onClick={() => { setState('loading'); setPage(page + 1) }} className="w-full">
                {state === 'loading' ? 'Loading…' : 'Show more reviews'}
              </Button>
            )}
          </div>
        </div>
      </div>

      <Lightbox shots={viewer.shots} index={viewer.index} onChange={(next) => setViewer((v) => ({ ...v, index: typeof next === 'function' ? next(v.index) : next }))} label="Customer photo" />
    </section>
  )
}

function ReviewCard({ review, onOpen }) {
  return (
    <article className="rounded-3xl border border-line bg-surface p-5 sm:p-6">
      <div className="flex items-center justify-between gap-4">
        <Stars value={review.rating} />
        <time dateTime={review.date} className="shrink-0 text-xs text-muted">{day.format(new Date(review.date))}</time>
      </div>
      <p className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1">
        <span className="font-semibold break-words">{review.name}</span>
      </p>
      <p className="mt-2 leading-relaxed break-words whitespace-pre-line text-muted">{review.comment}</p>
      {review.photos.length > 0 && (
        <div className="mt-4 flex gap-3">
          {review.photos.map((src, i) => (
            <button key={src} type="button" onClick={() => onOpen(i)} aria-label={`Open photo ${i + 1} from ${review.name}`} className="h-20 w-20 overflow-hidden rounded-xl border border-line transition hover:border-gold-400">
              <img src={src} alt="" loading="lazy" className="h-full w-full object-cover" />
            </button>
          ))}
        </div>
      )}
    </article>
  )
}
