import { useState } from 'react'
import { LuMapPin as MapPin, LuPencil as Pencil, LuPlus as Plus } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import ThanaSelect from '../../components/ui/ThanaSelect'
import { DISTRICTS_EN, startDistrict } from '../../lib/districts'
import { findThana } from '../../lib/thanas'
import { useAuth } from '../../store/authStore'
import { EditButton, Field, FormError, Panel, SavedNote } from './parts'
import { useSave } from './useSave'

const FIELDS = ['district', 'area', 'address']

export default function AddressSection({ customer }) {
  const [editing, setEditing] = useState(false)
  const [note, setNote] = useState('')

  function edit() {
    setNote('')
    setEditing(true)
  }

  return (
    <Panel
      title="Delivery address"
      subtitle="We fill this in for you at checkout."
      action={!editing && customer.address && <EditButton onClick={edit}><Pencil size={15} /> Edit</EditButton>}
    >
      <SavedNote>{note}</SavedNote>
      {editing ? (
        <AddressForm customer={customer} onClose={(message) => { setNote(message); setEditing(false) }} />
      ) : customer.address ? (
        <div className="flex gap-4 rounded-2xl border border-gold-400/40 bg-gold-400/5 p-5">
          <MapPin size={20} className="mt-0.5 shrink-0 text-gold-600 dark:text-gold-400" />
          <address className="min-w-0 break-words text-sm leading-relaxed not-italic">
            <span className="block text-base font-semibold">{customer.name}</span>
            <span className="mt-1 block whitespace-pre-line">{customer.address}</span>
            <span className="block text-muted">{customer.area}, {customer.district}</span>
            {customer.phone && <span className="mt-1 block text-muted">{customer.phone}</span>}
          </address>
        </div>
      ) : (
        <button
          type="button"
          onClick={edit}
          className="flex w-full flex-col items-center gap-3 rounded-2xl border border-dashed border-gold-400/60 px-5 py-10 text-center transition-colors hover:bg-gold-400/5"
        >
          <span className="grid h-12 w-12 place-items-center rounded-full bg-gold-400 text-ink"><Plus size={22} /></span>
          <span className="font-medium">Add your address</span>
          <span className="text-sm text-muted">Save it once and check out faster next time.</span>
        </button>
      )}
    </Panel>
  )
}

function AddressForm({ customer, onClose }) {
  const updateAddress = useAuth((s) => s.updateAddress)
  const { busy, errors, formError, save, clearError } = useSave()
  const [form, setForm] = useState({ district: startDistrict(customer.district), area: findThana(customer.district, customer.area), address: customer.address ?? '' })

  function change(changes) {
    setForm((f) => ({ ...f, ...changes }))
    Object.keys(changes).forEach(clearError)
  }

  const input = (key) => ({
    value: form[key],
    onChange: (e) => change({ [key]: e.target.value }),
    'aria-invalid': !!errors[key],
  })

  async function submit(e) {
    e.preventDefault()
    if (await save(() => updateAddress(form), FIELDS)) onClose('Your address is saved.')
  }

  async function remove() {
    if (await save(() => updateAddress({ district: null, area: null, address: null }), FIELDS)) onClose('Your address is removed.')
  }

  return (
    <form onSubmit={submit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field label="District" error={errors.district}>
        <select className="input" {...input('district')} onChange={(e) => change({ district: e.target.value, area: '' })}>
          {!form.district && <option value="">Choose your district</option>}
          {DISTRICTS_EN.map((value) => <option key={value}>{value}</option>)}
        </select>
      </Field>
      <Field label="Thana / upazila" error={errors.area}>
        <ThanaSelect district={form.district} value={form.area} onChange={(area) => change({ area })} invalid={!!errors.area} />
      </Field>
      <Field label="Full address" error={errors.address} className="sm:col-span-2">
        <textarea className="input min-h-28" autoComplete="street-address" maxLength={500} placeholder="House, road and a nearby landmark" {...input('address')} />
      </Field>
      <div className="grid gap-3 sm:col-span-2">
        <FormError>{formError}</FormError>
        <div className="flex flex-wrap items-center gap-3">
          <Button type="submit" disabled={busy}>{busy ? 'Saving…' : 'Save address'}</Button>
          <Button type="button" variant="ghost" onClick={() => onClose('')} disabled={busy}>Cancel</Button>
          {customer.address && (
            <button type="button" onClick={remove} disabled={busy} className="px-3 py-3 text-sm text-red-500 hover:underline disabled:opacity-50 sm:ml-auto">
              Remove address
            </button>
          )}
        </div>
      </div>
    </form>
  )
}
