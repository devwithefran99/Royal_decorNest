import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { motion } from 'framer-motion'
import { LuLock as Lock, LuLogOut as LogOut, LuMapPin as MapPin, LuPackage as Package, LuUser as User } from 'react-icons/lu'
import { initials, useAuth } from '../../store/authStore'
import AddressSection from './AddressSection'
import OrdersSection from './OrdersSection'
import PasswordSection from './PasswordSection'
import ProfileSection from './ProfileSection'

const TABS = [
  { id: 'profile', label: 'Profile', icon: User, Section: ProfileSection },
  { id: 'address', label: 'Address', icon: MapPin, Section: AddressSection },
  { id: 'orders', label: 'Orders', icon: Package, Section: OrdersSection },
  { id: 'password', label: 'Password', icon: Lock, Section: PasswordSection },
]

/** The signed-in customer's account. The open section is kept in the URL (?tab=address). */
export default function AccountDashboard({ customer }) {
  const [params, setParams] = useSearchParams()
  const { id: active, Section } = TABS.find((t) => t.id === params.get('tab')) ?? TABS[0]
  const open = (tab) => setParams({ tab }, { replace: true, preventScrollReset: true })

  return (
    <section className="container-x max-w-6xl pt-24 pb-12 sm:pt-32">
      <ProfileCard customer={customer} onOpen={open} />
      <div className="mt-5 grid gap-5 lg:mt-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8">
        <nav
          aria-label="Account sections"
          className="grid grid-cols-4 gap-1 rounded-3xl border border-line bg-surface p-1.5 lg:sticky lg:top-24 lg:h-fit lg:grid-cols-1 lg:gap-2 lg:p-3"
        >
          {TABS.map(({ id, label, icon: Icon }) => (
            <button
              key={id}
              type="button"
              onClick={() => open(id)}
              aria-current={active === id ? 'page' : undefined}
              className={`relative flex min-w-0 flex-col items-center gap-1.5 rounded-2xl px-1 py-3 text-xs font-medium transition-colors lg:flex-row lg:gap-2.5 lg:px-4 lg:text-sm ${
                active === id ? 'text-ink' : 'text-muted hover:text-fg'
              }`}
            >
              {active === id && <motion.span layoutId="account-tab" className="absolute inset-0 rounded-2xl bg-gold-400" />}
              <Icon size={17} className="relative" />
              <span className="relative">{label}</span>
            </button>
          ))}
          <SignOutButton className="hidden lg:flex" />
        </nav>
        <motion.div key={active} initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.3 }} className="min-w-0">
          <Section customer={customer} />
        </motion.div>
        <SignOutButton className="flex justify-center border border-line lg:hidden" />
      </div>
    </section>
  )
}

function ProfileCard({ customer, onOpen }) {
  const since = customer.created_at ? new Date(customer.created_at).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }) : null
  const steps = [
    { done: !!customer.name, label: 'Add your name', tab: 'profile' },
    { done: !!customer.phone, label: 'Add your mobile number', tab: 'profile' },
    { done: !!customer.email, label: 'Add your email', tab: 'profile' },
    { done: !!customer.address, label: 'Add your delivery address', tab: 'address' },
  ]
  const percent = Math.round((steps.filter((s) => s.done).length / steps.length) * 100)
  const next = steps.find((s) => !s.done)

  return (
    <motion.div
      initial={{ opacity: 0, y: 16 }}
      animate={{ opacity: 1, y: 0 }}
      className="grain relative overflow-hidden rounded-3xl border border-line bg-surface p-5 sm:p-8"
    >
      <div aria-hidden className="absolute -top-24 -right-16 h-72 w-72 rounded-full bg-gold-400/25 blur-[80px]" />
      <div className="relative z-10 flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div className="flex min-w-0 items-center gap-4 sm:gap-6">
          <span className="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-gradient-to-br from-gold-300 to-gold-500 text-xl font-semibold text-ink ring-4 ring-gold-400/20 sm:h-20 sm:w-20 sm:text-2xl">
            {initials(customer.name)}
          </span>
          <div className="min-w-0">
            <p className="eyebrow">My account</p>
            <h1 className="mt-1 font-display text-2xl break-words sm:text-3xl">{customer.name}</h1>
            {since && <p className="mt-1 text-sm text-muted">Member since {since}</p>}
          </div>
        </div>
        <div className="w-full md:max-w-64">
          <div className="flex justify-between text-sm">
            <span className="text-muted">Profile complete</span>
            <span className="font-semibold">{percent}%</span>
          </div>
          <div role="progressbar" aria-label="Profile complete" aria-valuenow={percent} aria-valuemin={0} aria-valuemax={100} className="mt-2 h-2 overflow-hidden rounded-full bg-surface-2">
            <motion.div initial={{ width: 0 }} animate={{ width: `${percent}%` }} transition={{ duration: 0.8, ease: 'easeOut' }} className="h-full rounded-full bg-gold-400" />
          </div>
          {next && (
            <button type="button" onClick={() => onOpen(next.tab)} className="mt-2 text-sm font-medium text-gold-600 hover:underline dark:text-gold-400">
              {next.label} →
            </button>
          )}
        </div>
      </div>
    </motion.div>
  )
}

function SignOutButton({ className }) {
  const logout = useAuth((s) => s.logout)
  const [busy, setBusy] = useState(false)

  return (
    <button
      type="button"
      disabled={busy}
      onClick={() => { setBusy(true); logout() }}
      className={`items-center gap-2.5 rounded-2xl px-4 py-3 text-sm font-medium text-muted transition-colors hover:text-red-500 disabled:opacity-50 ${className}`}
    >
      <LogOut size={17} /> {busy ? 'Signing out…' : 'Sign out'}
    </button>
  )
}
