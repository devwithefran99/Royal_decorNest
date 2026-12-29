import { useEffect, useRef, useState } from 'react'
import { LuCamera as Camera, LuStar as Star, LuX as X } from 'react-icons/lu'
import { api } from '../../api/client'
import Button from '../../components/ui/Button'
import { shrinkPhoto } from '../../lib/shrinkPhoto'
import { useAuth } from '../../store/authStore'
import { Field, FormError } from '../account/parts'

const MAX_PHOTOS = 3
const FIELDS = ['name', 'rating', 'comment', 'photos']

/** Everyone can write one. Staff check it before it shows. */
export default function ReviewForm({ product, onCancel, onSent }) {
  const customer = useAuth((s) => s.customer)
  const [form, setForm] = useState({ name: customer?.name ?? '', comment: '', rating: 0, website: '' })
  const [photos, setPhotos] = useState([]) // { file, url }
  const [errors, setErrors] = useState({})
  const [problem, setProblem] = useState('')
  const [busy, setBusy] = useState(false)
  const [reading, setReading] = useState(false)

  const urls = useRef([])
  useEffect(() => () => urls.current.forEach((url) => URL.revokeObjectURL(url)), [])

  function set(key, value) {
    setForm((f) => ({ ...f, [key]: value }))
    setErrors((e) => ({ ...e, [key]: '' }))
  }
  const bind = (key) => ({ className: 'input', value: form[key], onChange: (e) => set(key, e.target.value), 'aria-invalid': !!errors[key] })

  async function addPhotos(e) {
    const files = [...e.target.files]
    e.target.value = '' // so the same photo can be chosen again
    const room = MAX_PHOTOS - photos.length
    let error = files.length > room ? `Add ${MAX_PHOTOS} photos at most.` : ''
    setReading(true)
    const added = []
    for (const file of files.slice(0, room)) {
      try {
        const small = await shrinkPhoto(file)
        const url = URL.createObjectURL(small)
        urls.current.push(url)
        added.push({ file: small, url })
      } catch {
        error = 'One of the photos cannot be used. Try another one.'
      }
    }
    setPhotos((old) => [...old, ...added])
    setErrors((old) => ({ ...old, photos: error }))
    setReading(false)
  }

  async function submit(e) {
    e.preventDefault()
    if (busy || reading) return
    const found = {}
    if (!form.rating) found.rating = 'Choose how many stars.'
    if (form.comment.trim().length < 5) found.comment = 'Write a few words about the product.'
    if (form.name.trim().length < 2) found.name = 'Enter your name.'
    setErrors(found)
    setProblem('')
    if (Object.keys(found).length) return

    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => body.append(key, value))
    photos.forEach(({ file }) => body.append('photos[]', file))

    setBusy(true)
    try {
      const data = await api(`/products/${product.slug}/reviews`, { method: 'POST', body, timeout: 60000 })
      onSent(data.message)
    } catch (err) {
      const fields = Object.fromEntries(FIELDS.map((key) => [key, err.field?.(key) ?? '']))
      fields.photos ||= Object.entries(err.errors ?? {}).find(([key]) => key.startsWith('photos.'))?.[1][0] ?? ''
      setErrors(fields)
      if (!Object.values(fields).some(Boolean)) setProblem(err.message)
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} noValidate className="grid gap-4 rounded-3xl border border-line bg-surface p-5 sm:grid-cols-2 sm:p-7">
      <h3 className="font-display text-xl sm:col-span-2">Your review</h3>

      <fieldset className="sm:col-span-2">
        <legend className="mb-1.5 text-xs font-medium text-muted">How many stars?</legend>
        <div className="-ml-2 flex">
          {[1, 2, 3, 4, 5].map((n) => (
            <label key={n} className="cursor-pointer rounded-full p-2 text-gold-400 has-focus-visible:outline-2 has-focus-visible:outline-gold-400">
              <input type="radio" name="rating" value={n} checked={form.rating === n} onChange={() => set('rating', n)} className="sr-only" />
              <Star size={30} fill={n <= form.rating ? 'currentColor' : 'none'} aria-hidden />
              <span className="sr-only">{n} {n === 1 ? 'star' : 'stars'}</span>
            </label>
          ))}
        </div>
        {errors.rating && <p role="alert" className="mt-1 text-xs text-red-500">{errors.rating}</p>}
      </fieldset>

      <Field label="What do you think of it?" error={errors.comment} className="sm:col-span-2">
        <textarea {...bind('comment')} className="input min-h-28" maxLength={1000} />
      </Field>

      <div className="sm:col-span-2">
        <p className="mb-1.5 text-xs font-medium text-muted">Photos (optional, up to {MAX_PHOTOS})</p>
        <div className="flex flex-wrap gap-3">
          {photos.map(({ url }, i) => (
            <span key={url} className="relative h-20 w-20">
              <img src={url} alt={`Your photo ${i + 1}`} className="h-full w-full rounded-xl border border-line object-cover" />
              <button type="button" onClick={() => setPhotos(photos.filter((p) => p.url !== url))} aria-label={`Remove photo ${i + 1}`} className="absolute -top-2 -right-2 grid h-8 w-8 place-items-center rounded-full bg-ink text-white shadow">
                <X size={15} />
              </button>
            </span>
          ))}
          {photos.length < MAX_PHOTOS && (
            <label className="grid h-20 w-20 cursor-pointer place-items-center rounded-xl border border-dashed border-gold-400/60 text-gold-500 transition hover:bg-gold-400/10 has-focus-visible:outline-2 has-focus-visible:outline-gold-400">
              <Camera size={24} aria-hidden className={reading ? 'animate-pulse' : ''} />
              <input type="file" accept="image/*" multiple disabled={reading} onChange={addPhotos} className="sr-only" aria-label="Add photos" />
            </label>
          )}
        </div>
        {errors.photos && <p role="alert" className="mt-1.5 text-xs text-red-500">{errors.photos}</p>}
      </div>

      <Field label="Your name" hint="Shown with your review." error={errors.name} className="sm:col-span-2">
        <input {...bind('name')} maxLength={60} autoComplete="name" />
      </Field>
      {/* Spam trap: hidden from people and screen readers */}
      <input name="website" value={form.website} onChange={(e) => set('website', e.target.value)} tabIndex={-1} autoComplete="off" aria-hidden="true" className="hidden" />

      <div className="space-y-4 sm:col-span-2">
        <FormError>{problem}</FormError>
        <div className="flex gap-3">
          <Button type="button" variant="outline" onClick={onCancel} disabled={busy}>Cancel</Button>
          <Button type="submit" disabled={busy || reading} className="flex-1">{busy ? 'Sending…' : 'Send review'}</Button>
        </div>
      </div>
    </form>
  )
}
