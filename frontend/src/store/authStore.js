import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { api, setAuthToken } from '../api/client'

// The signed-in customer. The token is kept so the customer stays signed in
// after closing the browser; `check()` confirms it is still valid on app start.
export const useAuth = create(
  persist(
    (set, get) => ({
      token: null,
      customer: null,

      async register({ name, login, password }) {
        const data = await api('/customer/register', { method: 'POST', body: { name, login, password } })
        get().signIn(data)
      },

      async login({ login, password }) {
        const data = await api('/customer/login', { method: 'POST', body: { login, password } })
        get().signIn(data)
      },

      /** Forgot password, last step: the emailed code and a new password. */
      async resetPassword({ login, code, password }) {
        get().signIn(await api('/customer/password/reset', { method: 'POST', body: { login, code, password } }))
      },

      /** Back from Google/Facebook: the server knows who it is from the session cookie. */
      async finishSocial() {
        get().signIn(await api('/customer/social/finish', { method: 'POST' }))
      },

      async logout() {
        try {
          await api('/customer/logout', { method: 'POST' })
        } catch {
          // Signed out locally either way
        }
        get().signOut()
      },

      /** Refresh the customer; signs out if the token was revoked (e.g. the account was blocked). */
      async check() {
        if (!get().token) return
        try {
          const { customer } = await api('/customer/me')
          set({ customer })
        } catch (err) {
          if (err.status === 401) get().signOut()
        }
      },

      updateProfile: (body) => get().update('/customer/profile', 'PATCH', body),
      updateAddress: (body) => get().update('/customer/address', 'PUT', body),
      updatePassword: (body) => get().update('/customer/password', 'PUT', body),

      /** Save a change and keep the fresh customer; signs out if the token was revoked. */
      async update(path, method, body) {
        try {
          const { customer } = await api(path, { method, body })
          set({ customer })
        } catch (err) {
          if (err.status === 401) get().signOut()
          throw err
        }
      },

      signIn({ token, customer }) {
        setAuthToken(token)
        set({ token, customer })
      },

      signOut() {
        setAuthToken(null)
        set({ token: null, customer: null })
      },
    }),
    {
      name: 'rd-auth',
      partialize: (s) => ({ token: s.token, customer: s.customer }),
      onRehydrateStorage: () => (state) => setAuthToken(state?.token ?? null),
    },
  ),
)

/** "Rahim Uddin" → "RU" */
export function initials(name = '') {
  return name.split(' ').filter(Boolean).slice(0, 2).map((w) => w[0].toUpperCase()).join('')
}
