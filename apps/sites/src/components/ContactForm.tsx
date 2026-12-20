'use client'
import { useState } from 'react'
import type { Locale } from '@/lib/api'
import { t } from '@/lib/i18n'

const field = 'h-12 w-full rounded-xl border border-line bg-paper px-4 text-ink outline-none focus:border-[var(--primary)]'

export function ContactForm({ locale }: { locale: Locale }) {
  const L = t(locale)
  const [f, setF] = useState({ name: '', phone: '', email: '', subject: '', message: '', website: '' })
  const [state, setState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle')
  const [msg, setMsg] = useState('')
  async function submit(e: React.FormEvent) {
    e.preventDefault()
    setState('sending')
    const r = await fetch('/api/public/contact', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(f) }).catch(() => null)
    if (r?.status === 201) return setState('sent')
    const d = await r?.json().catch(() => ({}))
    setMsg(d?.message ?? L.error)
    setState('error')
  }
  if (state === 'sent') return <p role="status" className="rounded-2xl bg-mint-2 p-6 font-semibold">{L.sent}</p>
  return (
    <form className="grid gap-3 sm:grid-cols-2" onSubmit={submit}>
      <input className={field} required placeholder={L.name} aria-label={L.name} value={f.name} onChange={(e) => setF({ ...f, name: e.target.value })} />
      <input className={field} type="tel" dir="ltr" placeholder={L.phone} aria-label={L.phone} value={f.phone} onChange={(e) => setF({ ...f, phone: e.target.value })} />
      <input className={`${field} sm:col-span-2`} placeholder={L.subject} aria-label={L.subject} value={f.subject} onChange={(e) => setF({ ...f, subject: e.target.value })} />
      <textarea className={`${field} h-32 py-3 sm:col-span-2`} required placeholder="Message" aria-label="Message" value={f.message} onChange={(e) => setF({ ...f, message: e.target.value })} />
      <input type="text" name="website" tabIndex={-1} autoComplete="off" aria-hidden className="pointer-events-none absolute h-px w-px overflow-hidden opacity-0" style={{ clip: 'rect(0 0 0 0)' }} value={f.website} onChange={(e) => setF({ ...f, website: e.target.value })} />
      {state === 'error' && <p role="alert" className="text-[#B4442A] sm:col-span-2">{msg}</p>}
      <button disabled={state === 'sending'} className="bg-primary h-12 rounded-full px-8 font-semibold text-white sm:col-span-2 sm:justify-self-start">{L.send}</button>
    </form>
  )
}
