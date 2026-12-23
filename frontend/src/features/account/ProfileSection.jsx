import { useState } from 'react'
import { LuMail as Mail, LuPencil as Pencil, LuPhone as Phone, LuUser as User } from 'react-icons/lu'
import Button from '../../components/ui/Button'
import { useAuth } from '../../store/authStore'
import { Detail, EditButton, Field, FormError, Panel, PasswordField, SavedNote } from './parts'
import { useSave } from './useSave'

export default function ProfileSection({ customer }) {
  const [editing, setEditing] = useState(false)
  const [saved, setSaved] = useState(false)

  return (
    <Panel
      title="Personal details"
      subtitle="Your name and how we reach you."
      action={!editing && <EditButton onClick={() => { setSaved(false); setEditing(true) }}><Pencil size={15} /> Edit</EditButton>}
    >
      <SavedNote>{saved && 'Your details are saved.'}</SavedNote>
      {editing ? (
        <ProfileForm customer={customer} onClose={(ok) => { setSaved(ok); setEditing(false) }} />
      ) : (
        <dl className="divide-y divide-line">
          <Detail icon={<User size={18} />} label="Full name" value={customer.name} />
          <Detail icon={<Phone size={18} />} label="Mobile number" value={customer.phone} />
          <Detail icon={<Mail size={18} />} label="Email" value={customer.email} />
        </dl>
      )}
    </Panel>
  )
}

function ProfileForm({ customer, onClose }) {
  const updateProfile = useAuth((s) => s.updateProfile)
  const { busy, errors, formError, save, clearError } = useSave()
  const [form, setForm] = useState({ name: customer.name, phone: customer.phone ?? '', email: customer.email ?? '', current_password: '' })
  // Customers who signed up with Google/Facebook may have no password to ask for
  const askPassword = customer.has_password !== false && (form.phone.trim() !== (customer.phone ?? '') || form.email.trim() !== (customer.email ?? ''))

  const input = (key) => ({
    value: form[key],
    onChange: (e) => {
      setForm((f) => ({ ...f, [key]: e.target.value }))
      clearError(key)
    },
    'aria-invalid': !!errors[key],
  })

  async function submit(e) {
    e.preventDefault()
    if (await save(() => updateProfile(form), ['name', 'phone', 'email', 'current_password'])) onClose(true)
  }

  return (
    <form onSubmit={submit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field label="Full name" error={errors.name} className="sm:col-span-2">
        <input className="input" autoComplete="name" {...input('name')} />
      </Field>
      <Field label="Mobile number" error={errors.phone}>
        <input className="input" inputMode="tel" autoComplete="tel" placeholder="01XXXXXXXXX" {...input('phone')} />
      </Field>
      <Field label="Email" error={errors.email}>
        <input className="input" type="email" autoComplete="email" placeholder="you@email.com" {...input('email')} />
      </Field>
      {askPassword && (
        <PasswordField
          label="Current password"
          error={errors.current_password}
          hint="You sign in with your mobile or email, so we check it is really you."
          className="sm:col-span-2"
          autoComplete="current-password"
          {...input('current_password')}
        />
      )}
      <div className="grid gap-3 sm:col-span-2">
        <FormError>{formError}</FormError>
        <div className="flex flex-wrap gap-3">
          <Button type="submit" disabled={busy}>{busy ? 'Saving…' : 'Save changes'}</Button>
          <Button type="button" variant="ghost" onClick={() => onClose(false)} disabled={busy}>Cancel</Button>
        </div>
      </div>
    </form>
  )
}
