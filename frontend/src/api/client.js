// Small fetch wrapper for the Laravel API (same domain, under /api).
// Errors come back as ApiError with `status`, `message` and per-field `errors`.

export class ApiError extends Error {
  constructor(status, message, data = {}) {
    super(message)
    this.status = status
    this.errors = data.errors ?? {}
    this.data = data
  }

  /** First message for a field, e.g. err.field('login') */
  field(name) {
    return this.errors?.[name]?.[0] ?? ''
  }
}

let authToken = null

export function setAuthToken(token) {
  authToken = token
}

/**
 * @param {string} path  e.g. '/customer/login'
 * @param {{method?: string, body?: object | FormData, timeout?: number}} [opts]  timeout in milliseconds
 */
export async function api(path, { method = 'GET', body, timeout } = {}) {
  const isForm = body instanceof FormData // with photos; the browser sets its content type
  let res
  try {
    res = await fetch(`/api${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        ...(authToken ? { Authorization: `Bearer ${authToken}` } : {}),
      },
      body: isForm ? body : body ? JSON.stringify(body) : undefined,
      signal: timeout ? AbortSignal.timeout(timeout) : undefined,
    })
  } catch {
    throw new ApiError(0, 'Could not reach the server. Check your internet and try again.')
  }

  const data = await res.json().catch(() => null)
  if (res.ok && data) return data

  const message =
    res.status === 429
      ? 'Too many tries. Please wait a minute and try again.'
      : data?.message || 'Something went wrong. Please try again.'
  throw new ApiError(res.status, message, data ?? {})
}
