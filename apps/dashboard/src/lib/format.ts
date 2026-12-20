import i18n from './i18n'

const loc = () => (i18n.language === 'ar' ? 'ar-MA' : 'fr-MA')
const TZ = 'Africa/Casablanca'

export const time = (iso?: string | null) =>
  iso ? new Intl.DateTimeFormat(loc(), { hour: '2-digit', minute: '2-digit', timeZone: TZ, numberingSystem: 'latn' }).format(new Date(iso)) : '—'

export const date = (iso?: string | null, opts: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short', year: 'numeric' }) =>
  iso ? new Intl.DateTimeFormat(loc(), { ...opts, timeZone: TZ, numberingSystem: 'latn' }).format(new Date(iso.length === 10 ? `${iso}T12:00:00Z` : iso)) : '—'

export const longDay = (iso: string) => date(iso, { weekday: 'long', day: 'numeric', month: 'long' })

export const money = (n?: number | string | null) =>
  ltr(`${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(n ?? 0))}\u00A0MAD`)

/** Isole « 250 MAD » ou « 84 bpm » pour que l'unité reste après le nombre dans un texte arabe. */
export const ltr = (s: string) => `\u2066${s}\u2069`

/** « GLUCOPHAGE 850 » + « 850 MG » donne « GLUCOPHAGE 850 MG », sans répéter le dosage. */
export const drugLabel = (name: string, dosage?: string | null) => {
  if (!dosage || name.includes(dosage)) return name
  const n = dosage.match(/^[\d.,]+/)?.[0]
  return `${n && name.endsWith(` ${n}`) ? name.slice(0, -n.length - 1) : name} ${dosage}`
}

export const num = (n?: number | null) => new Intl.NumberFormat('fr-FR').format(Number(n ?? 0))

export const minutesSince = (iso?: string | null) => (iso ? Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000)) : null)

export const initials = (name: string) =>
  name.replace(/^Dr\.?\s+/i, '').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase()).join('')

export const ymd = (d: Date) => {
  const p = new Intl.DateTimeFormat('en-CA', { timeZone: TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d)
  return p
}

/** 0612345678 → 06 12 34 56 78 (laisse tel quel ce qui n'est pas un numéro marocain). */
export const phone = (p?: string | null) => (p ?? '').replace(/^(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})$/, '$1 $2 $3 $4 $5')
