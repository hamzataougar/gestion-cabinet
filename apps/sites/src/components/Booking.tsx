'use client'
import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import type { Locale, SiteData } from '@/lib/api'
import { fmtDate, fmtPhone, href, pick, t } from '@/lib/i18n'
import { track } from './Tracker'

type Day = { date: string; slots: string[] }
type Done = { reference: string; status: string; starts_at: string; practitioner: string; type: string }

const field = 'h-12 w-full rounded-xl border-0 bg-paper px-4 text-base text-ink outline-none focus:ring-2 focus:ring-[var(--primary)]'

/** Réservation en 3 temps : motif → jour et heure → coordonnées. Créneaux lus en temps réel dans l'agenda du cabinet. */
export function Booking({ locale, types, booking }: { locale: Locale; types: SiteData['appointment_types']; booking: SiteData['booking'] }) {
  const L = t(locale)
  const [type, setType] = useState(types[0]?.id ?? 0)
  const [from, setFrom] = useState(0) // décalage en jours
  const [days, setDays] = useState<Day[] | null>(null)
  const [loading, setLoading] = useState(false)
  const [day, setDay] = useState<string | null>(null)
  const [slot, setSlot] = useState<string | null>(null)
  const [form, setForm] = useState({ first_name: '', last_name: '', phone: '', email: '', message: '', consent: false, website: '' })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [sending, setSending] = useState(false)
  const [done, setDone] = useState<Done | null>(null)
  const confirmation = useRef<HTMLDivElement>(null)
  // Le formulaire disparaît : sans cela, le patient se retrouve plus bas dans la page, sans voir sa confirmation.
  useEffect(() => { if (done) { confirmation.current?.focus({ preventScroll: true }); confirmation.current?.scrollIntoView({ block: 'center' }) } }, [done])
  const [started, setStarted] = useState(false)
  // Vérification du numéro : un code part sur WhatsApp. Sans code, la demande reste possible : le cabinet rappelle.
  const verify = !!booking?.verify_phone
  const [step, setStep] = useState<'form' | 'code'>('form')
  const [code, setCode] = useState('')
  const [demoCode, setDemoCode] = useState<string | null>(null)
  const [wait, setWait] = useState(0)
  const [offerNoCode, setOfferNoCode] = useState(false)
  const [unverified, setUnverified] = useState(false)
  useEffect(() => { if (wait <= 0) return; const id = setTimeout(() => setWait((w) => w - 1), 1000); return () => clearTimeout(id) }, [wait])

  const load = useCallback(async () => {
    setLoading(true)
    const start = new Date(Date.now() + from * 86400000).toISOString().slice(0, 10)
    try {
      const r = await fetch(`/api/public/availability?type=${type}&from=${start}&days=7`, { headers: { Accept: 'application/json' } })
      const d = r.ok ? await r.json() : { days: [] }
      setDays(d.days)
      setDay((cur) => (d.days.some((x: Day) => x.date === cur) ? cur : d.days[0]?.date ?? null))
    } finally {
      setLoading(false)
    }
  }, [type, from])
  useEffect(() => { load() }, [load])
  useEffect(() => { setSlot(null) }, [type, day])

  const current = useMemo(() => days?.find((d) => d.date === day), [days, day])
  const begin = () => { if (!started) { setStarted(true); track('booking_started') } }

  /** Contrôle avant l'envoi du code : inutile d'en consommer un si la demande est incomplète. */
  function missing() {
    const e: Record<string, string> = {}
    for (const k of ['first_name', 'last_name', 'phone'] as const) if (!form[k].trim()) e[k] = L.required
    if (!form.consent) e.consent = L.consentRequired
    setErrors(e)
    return Object.keys(e).length > 0
  }

  async function sendCode() {
    if (missing()) return
    setSending(true)
    try {
      const r = await fetch('/api/public/verifications', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ phone: form.phone, locale }) })
      const d = await r.json().catch(() => ({}))
      if (r.ok) { setDemoCode(d.dev_code ?? null); setCode(''); setWait(60); setOfferNoCode(false); setStep('code'); return }
      if (r.status === 422) setErrors({ phone: d.errors?.phone?.[0] ?? L.error })
      else setErrors({ _: r.status === 429 ? L.tooMany : L.error })
      setOfferNoCode(true)
    } catch {
      setErrors({ _: L.error })
    } finally {
      setSending(false)
    }
  }

  function submit(e: React.FormEvent) {
    e.preventDefault()
    if (verify && step === 'form') sendCode()
    else send(false)
  }

  async function send(withoutCode: boolean) {
    if (!day || !slot || missing()) return
    setSending(true)
    setErrors({})
    try {
      const r = await fetch('/api/public/bookings', {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...form, type, date: day, time: slot, locale, code: verify && !withoutCode ? code : undefined, unverified: withoutCode || undefined }),
      })
      const d = await r.json().catch(() => ({}))
      if (r.status === 201) { setUnverified(withoutCode); setStep('form'); setCode(''); setDone(d); return }
      if (r.status === 422 && d.errors) {
        setErrors(Object.fromEntries(Object.entries(d.errors as Record<string, string[]>).map(([k, v]) => [k, v[0]])))
        // Le code reste valable : il suffit de choisir un autre créneau.
        if (d.errors.time) { setSlot(null); load() }
        else if (!d.errors.code) setStep('form')
      } else setErrors({ _: r.status === 429 ? L.tooMany : L.error })
    } catch {
      setErrors({ _: L.error })
    } finally {
      setSending(false)
    }
  }

  if (done) {
    return (
      <div ref={confirmation} tabIndex={-1} className="rounded-3xl bg-ink-2 p-8 text-center outline-none" role="status">
        <div className="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-mint-2 text-2xl text-ink">✓</div>
        <h3 className="font-serif text-3xl">{L.booked}</h3>
        <p className="mt-3 text-lg">{fmtDate(locale, done.starts_at.slice(0, 10))} · {done.starts_at.slice(11, 16)}</p>
        <p className="text-[#C6DCD6]">{done.type} · {done.practitioner}</p>
        <p className="mx-auto mt-4 max-w-md text-[#C6DCD6]">{unverified ? L.bookedUnverified : done.status === 'pending' ? L.bookedPending : L.bookedOk}</p>
        <p className="mt-4 text-sm text-[#C6DCD6]">{L.reference} : <b className="tracking-widest text-white">{done.reference}</b></p>
        {booking?.message_fr && <p className="mt-4 text-sm text-[#C6DCD6]">{pick(locale, booking.message_fr, booking.message_ar)}</p>}
        <button className="mt-6 font-semibold text-white underline" onClick={() => { setDone(null); setSlot(null); load() }}>{L.another}</button>
      </div>
    )
  }

  return (
    <div className="grid gap-6 lg:grid-cols-[1fr_2fr]" onFocusCapture={begin} onPointerDown={begin}>
      <div>
        <label className="mb-2 block text-sm text-[#C6DCD6]" htmlFor="motif">{L.reason}</label>
        <select id="motif" className={field} value={type} onChange={(e) => setType(Number(e.target.value))}>
          {types.map((x) => <option key={x.id} value={x.id}>{pick(locale, x.name_fr, x.name_ar)} · {x.duration_minutes} {L.min}</option>)}
        </select>
      </div>
      <div className="rounded-3xl bg-ink-2 p-5 sm:p-7">
        <div className="mb-4 flex items-center justify-between gap-2">
          <button type="button" className="rounded-full px-3 py-1 text-sm text-[#C6DCD6] disabled:opacity-30" disabled={from === 0} onClick={() => setFrom((f) => Math.max(0, f - 7))}>← {L.prevDays}</button>
          <button type="button" className="rounded-full px-3 py-1 text-sm text-[#C6DCD6] disabled:opacity-30" disabled={from + 7 > (booking?.max_days_ahead ?? 30)} onClick={() => setFrom((f) => f + 7)}>{L.moreDays} →</button>
        </div>
        {loading && !days ? <p className="py-8 text-center text-[#C6DCD6]">…</p> : days && days.length === 0 ? <p className="py-8 text-center text-[#C6DCD6]">{L.noSlot}</p> : (
          <>
            <div className="mb-5 grid grid-cols-3 gap-2.5 sm:grid-cols-5" role="radiogroup" aria-label="Jour">
              {days?.map((d) => (
                <button key={d.date} type="button" role="radio" aria-checked={day === d.date} onClick={() => setDay(d.date)}
                  className={`h-16 rounded-2xl border-[1.5px] font-semibold transition-colors ${day === d.date ? 'border-transparent bg-mint-2 text-ink' : 'border-[#3E6B64] text-mint hover:border-mint'}`}>
                  <span className="block text-sm font-normal opacity-80">{fmtDate(locale, d.date, { weekday: 'short' })}</span>
                  {fmtDate(locale, d.date, { day: 'numeric', month: 'short' })}
                </button>
              ))}
            </div>
            <div className="grid grid-cols-3 gap-2.5 sm:grid-cols-4" role="radiogroup" aria-label={L.choose}>
              {current?.slots.map((s) => (
                <button key={s} type="button" role="radio" aria-checked={slot === s} onClick={() => setSlot(s)}
                  className={`h-12 rounded-xl border-[1.5px] font-semibold tabular-nums transition-colors ${slot === s ? 'border-transparent bg-[var(--primary)] text-white ring-2 ring-mint' : 'border-[#3E6B64] text-mint hover:border-mint'}`}>{s}</button>
              ))}
            </div>
          </>
        )}
        {slot && day && (
          <form className="mt-6 grid gap-3 border-t border-[#3E6B64] pt-6 sm:grid-cols-2" onSubmit={submit} noValidate>
            <p className="sm:col-span-2 text-[#C6DCD6]">{fmtDate(locale, day)} · <b className="text-white">{slot}</b></p>
            {step === 'code' ? (
              <div className="grid gap-3 sm:col-span-2">
                <h3 className="font-serif text-2xl">{L.codeTitle}</h3>
                <p className="text-[#C6DCD6]">{L.codeHint.split('{phone}')[0]}<b dir="ltr" className="text-white">{fmtPhone(form.phone.replace(/\s/g, ''))}</b>{L.codeHint.split('{phone}')[1]}</p>
                {demoCode && <p className="rounded-xl border border-dashed border-mint px-4 py-2 text-sm text-mint">{L.demoCode.replace('{code}', demoCode)}</p>}
                <Field label={L.codeField} error={errors.code}><input autoFocus className={`${field} max-w-[220px] text-center text-2xl tracking-[.35em] tabular-nums`} dir="ltr" inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={code} onChange={(e) => setCode(e.target.value.replace(/\D/g, ''))} /></Field>
                {errors._ && <p role="alert" className="rounded-xl bg-[#5A2A1A] px-4 py-3 text-[#FFD9C4]">{errors._}</p>}
                <button type="submit" disabled={sending || code.length !== 6} className="h-14 rounded-full bg-mint-2 text-lg font-semibold text-ink transition hover:bg-white disabled:opacity-60">{sending ? L.sending : L.confirm}</button>
                <p className="flex flex-wrap gap-x-6 gap-y-2 text-sm text-[#C6DCD6]">
                  <button type="button" className="underline disabled:no-underline disabled:opacity-70" disabled={wait > 0 || sending} onClick={sendCode}>{wait > 0 ? L.resendIn.replace('{n}', String(wait)) : L.resend}</button>
                  <button type="button" className="underline" onClick={() => { setStep('form'); setErrors({}) }}>{L.changePhone}</button>
                </p>
                <NoCode L={L} sending={sending} onSend={() => send(true)} />
              </div>
            ) : (<>
            <Field label={L.firstName} error={errors.first_name}><input className={field} required autoComplete="given-name" value={form.first_name} onChange={(e) => setForm({ ...form, first_name: e.target.value })} /></Field>
            <Field label={L.lastName} error={errors.last_name}><input className={field} required autoComplete="family-name" value={form.last_name} onChange={(e) => setForm({ ...form, last_name: e.target.value })} /></Field>
            <Field label={L.phoneField} error={errors.phone}><input className={field} required type="tel" inputMode="tel" dir="ltr" autoComplete="tel" placeholder="06 12 34 56 78" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} /></Field>
            <Field label={L.email} error={errors.email}><input className={field} type="email" autoComplete="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></Field>
            <div className="sm:col-span-2"><Field label={L.message} error={errors.message}><textarea className={`${field} h-20 py-3`} maxLength={500} value={form.message} onChange={(e) => setForm({ ...form, message: e.target.value })} /></Field></div>
            {/* Champ piège pour les robots : invisible pour les humains. */}
            <input type="text" name="website" tabIndex={-1} autoComplete="off" aria-hidden className="pointer-events-none absolute h-px w-px overflow-hidden opacity-0" style={{ clip: 'rect(0 0 0 0)' }} value={form.website} onChange={(e) => setForm({ ...form, website: e.target.value })} />
            <label className="flex items-start gap-3 text-sm text-[#C6DCD6] sm:col-span-2">
              <input type="checkbox" className="mt-1 size-4 accent-[#E3F0EC]" checked={form.consent} onChange={(e) => setForm({ ...form, consent: e.target.checked })} />
              <span>{L.consent} <a href={href(locale, '/confidentialite')} target="_blank" className="underline hover:text-white">{L.privacyLink}</a>{errors.consent && <span className="block text-[#FFB59E]">{errors.consent}</span>}</span>
            </label>
            {(errors._ || errors.time) && <p role="alert" className="rounded-xl bg-[#5A2A1A] px-4 py-3 text-[#FFD9C4] sm:col-span-2">{errors._ ?? errors.time}</p>}
            <button type="submit" disabled={sending} className="h-14 rounded-full bg-mint-2 text-lg font-semibold text-ink transition hover:bg-white disabled:opacity-60 sm:col-span-2">{sending ? L.sending : verify ? L.toCode : L.confirm}</button>
            {offerNoCode && <div className="sm:col-span-2"><NoCode L={L} sending={sending} onSend={() => send(true)} /></div>}
            </>)}
          </form>
        )}
      </div>
    </div>
  )
}

function NoCode({ L, sending, onSend }: { L: ReturnType<typeof t>; sending: boolean; onSend: () => void }) {
  return (
    <div className="rounded-2xl border border-[#3E6B64] p-4 text-sm text-[#C6DCD6]">
      <p className="font-semibold text-white">{L.noCode}</p>
      <button type="button" disabled={sending} className="mt-1 font-semibold text-mint underline disabled:opacity-60" onClick={onSend}>{L.withoutCode}</button>
      <p className="mt-1">{L.withoutCodeHint}</p>
    </div>
  )
}

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return (
    <label className="flex flex-col gap-1.5 text-sm text-[#C6DCD6]">
      {label}
      {children}
      {error && <span className="text-[#FFB59E]">{error}</span>}
    </label>
  )
}
