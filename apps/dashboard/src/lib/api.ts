// Client HTTP : session Sanctum par cookie, même origine (nginx route /api et /sanctum vers Laravel).
export class ApiError extends Error {
  status: number
  errors?: Record<string, string[]>
  code?: string
  constructor(status: number, message: string, errors?: Record<string, string[]>, code?: string) {
    super(message)
    this.status = status
    this.errors = errors
    this.code = code
  }
}

function xsrfToken(): string | null {
  const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
  return m ? decodeURIComponent(m[1]) : null
}

let csrfReady: Promise<void> | null = null
export function ensureCsrf(force = false): Promise<void> {
  if (force || !csrfReady || !xsrfToken()) {
    csrfReady = fetch('/sanctum/csrf-cookie', { credentials: 'include' }).then(() => undefined)
  }
  return csrfReady
}

/** Cabinet choisi par un membre de plusieurs cabinets (vide : le premier). */
const CABINET_KEY = 'tabibpro.cabinet'
export const currentCabinet = () => localStorage.getItem(CABINET_KEY)
export const setCabinet = (ulid: string | null) => (ulid ? localStorage.setItem(CABINET_KEY, ulid) : localStorage.removeItem(CABINET_KEY))
/** Un autre onglet a changé de cabinet : on recharge, pour ne jamais écrire dans le mauvais. */
export const onCabinetChange = (fn: () => void) => {
  const h = (e: StorageEvent) => e.key === CABINET_KEY && e.oldValue !== e.newValue && fn()
  window.addEventListener('storage', h)
  return () => window.removeEventListener('storage', h)
}
/** Adresse ouverte dans un onglet (PDF, pièce jointe) : pas d'en-tête possible, le cabinet passe dans l'adresse. */
export const fileUrl = (url: string) => {
  const c = currentCabinet()
  return c ? `${url}${url.includes('?') ? '&' : '?'}cabinet=${c}` : url
}

/** Requête POST dont la réponse est un fichier à enregistrer. */
export async function download(path: string, json?: unknown) {
  await ensureCsrf()
  const headers = new Headers({ Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrfToken() ?? '' })
  const cabinet = currentCabinet()
  if (cabinet) headers.set('X-Cabinet', cabinet)
  const res = await fetch(`/api${path}`, { method: 'POST', headers, body: JSON.stringify(json ?? {}), credentials: 'include' })
  if (!res.ok) {
    const data = await res.json().catch(() => ({}))
    throw new ApiError(res.status, data.message ?? res.statusText, data.errors)
  }
  const a = document.createElement('a')
  a.href = URL.createObjectURL(await res.blob())
  a.download = /filename="?([^";]+)/.exec(res.headers.get('Content-Disposition') ?? '')?.[1] ?? 'export.zip'
  a.click()
  setTimeout(() => URL.revokeObjectURL(a.href), 60_000)
}

export async function api<T>(path: string, init: RequestInit & { json?: unknown } = {}): Promise<T> {
  const method = (init.method ?? 'GET').toUpperCase()
  if (method !== 'GET') await ensureCsrf()
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  const token = xsrfToken()
  if (token) headers.set('X-XSRF-TOKEN', token)
  const cabinet = currentCabinet()
  if (cabinet) headers.set('X-Cabinet', cabinet)
  let body = init.body
  if (init.json !== undefined) {
    headers.set('Content-Type', 'application/json')
    body = JSON.stringify(init.json)
  }
  const res = await fetch(`/api${path}`, { ...init, method, headers, body, credentials: 'include' })
  if (res.status === 204) return undefined as T
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    if (res.status === 419) await ensureCsrf(true)
    throw new ApiError(res.status, data.message ?? res.statusText, data.errors, data.code)
  }
  return data as T
}

export const qs = (params: Record<string, string | number | undefined | null>) => {
  const p = new URLSearchParams()
  for (const [k, v] of Object.entries(params)) if (v !== undefined && v !== null && v !== '') p.set(k, String(v))
  const s = p.toString()
  return s ? `?${s}` : ''
}
