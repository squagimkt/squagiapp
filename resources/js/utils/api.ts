export async function apiFetch(url: string, opts: RequestInit = {}) {
  // Attach CSRF token if not present
  const tokenMeta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  const headers = new Headers(opts.headers || {})
  if (!headers.has('X-CSRF-TOKEN')) headers.set('X-CSRF-TOKEN', tokenMeta)
  if (!headers.has('Accept')) headers.set('Accept', 'application/json')

  const finalOpts: RequestInit = {
    credentials: 'same-origin',
    ...opts,
    headers,
  }

  const res = await fetch(url, finalOpts)
  // Try parse json safely
  let json: any = null
  try { json = await res.json() } catch (e) { /* ignore non-json responses */ }

  if (!res.ok) {
    const err: any = new Error(json?.message || `Request failed with status ${res.status}`)
    err.status = res.status
    err.body = json
    throw err
  }

  return json
}
