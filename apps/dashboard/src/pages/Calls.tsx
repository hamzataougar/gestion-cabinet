import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Check, MessageCircle, MoveRight, Phone, PhoneMissed, Printer, RotateCcw, X } from 'lucide-react'
import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { MoveAppointment } from '../components/MoveAppointment'
import { Button, Card, CardTitle, Empty, ErrorBox, inputCls, PageHeader, Spinner } from '../components/ui'
import { api, qs } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, phone, time } from '../lib/format'
import { formError } from '../lib/settings'
import type { Appointment } from '../lib/types'

type ContactStatus = 'to_notify' | 'message_sent' | 'no_answer' | 'confirmed' | 'cancelled' | null
type Outcome = 'confirmed' | 'message_sent' | 'no_answer' | 'cancelled' | 'notified' | 'reset'
type Row = Appointment & { contact: { status: ContactStatus; at: string | null; by: string | null; attempts: number; auto: boolean }; todo: boolean; whatsapp_url: string | null; whatsapp_refused: boolean }
interface CallsData { date: string; next: string; reminders: Row[]; notices: Row[] }

const action = 'inline-flex h-9 items-center justify-center gap-1.5 rounded-[10px] border px-3 text-sm font-semibold whitespace-nowrap disabled:opacity-60 print:hidden'
const plain = `${action} border-line bg-card hover:border-accent`
const primary = `${action} border-accent bg-accent text-white hover:opacity-90`
const tag = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold'

/** Liste prête chaque jour pour le secrétariat : sans frais, appel ou message WhatsApp déjà écrit. */
export function CallsPage() {
  const { t } = useTranslation()
  const can = useCan()
  const manage = can('appointments.manage')
  const qc = useQueryClient()
  const [day, setDay] = useState<string>()
  const [moving, setMoving] = useState<Row | null>(null)
  const q = useQuery({
    queryKey: ['appointments', 'contacts', day ?? 'next'],
    // Le jour proposé au premier affichage est gardé : traiter le dernier patient ne fait pas sauter au jour suivant.
    queryFn: async () => { const d = await api<CallsData>(`/appointments/contacts${qs({ date: day })}`); if (!day) setDay(d.date); return d },
    placeholderData: (prev) => prev,
    refetchInterval: 60_000,
  })
  const m = useMutation({
    mutationFn: ({ ulid, outcome }: { ulid: string; outcome: Outcome }) => api(`/appointments/${ulid}/contact`, { method: 'PATCH', json: { outcome } }),
    onSettled: () => ['appointments', 'today', 'notifications'].forEach((k) => qc.invalidateQueries({ queryKey: [k] })),
  })
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const { reminders, notices } = q.data
  const todo = reminders.filter((r) => r.todo)
  const waiting = reminders.filter((r) => !r.todo && r.contact.status === 'message_sent')
  const done = reminders.filter((r) => !r.todo && r.contact.status !== 'message_sent')
  const contacted = reminders.length - todo.length
  const set = (r: Row, outcome: Outcome) => m.mutate({ ulid: r.ulid, outcome })
  const severalDoctors = new Set([...reminders, ...notices].map((r) => r.practitioner?.ulid)).size > 1

  const line = (r: Row, opts: { notice?: boolean; closed?: boolean }) => {
    const p = r.patient
    return (
      <li key={r.ulid} data-call={p?.full_name} className="flex flex-col gap-x-4 gap-y-2.5 border-t border-line-soft py-3.5 first:border-0 xl:flex-row xl:items-center print:flex-row print:break-inside-avoid">
        <div className="flex min-w-0 flex-1 items-start gap-4">
          <p className="tabular w-14 shrink-0 font-display text-lg font-bold text-ink">{time(r.starts_at)}</p>
          <div className="min-w-0">
            <p className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
              {p && <Link to="/patients/$ulid" params={{ ulid: p.ulid }} className="font-semibold hover:text-accent">{p.full_name}</Link>}
              {p?.phone ? <span dir="ltr" className="tabular text-sm text-muted">{phone(p.phone)}</span> : <span className={`${tag} bg-danger-soft text-danger`}>{t('calls.noPhone')}</span>}
            </p>
            <p className="text-[13px] text-muted">
              {opts.notice && <span className="font-semibold text-text">{date(r.starts_at, { weekday: 'long', day: 'numeric', month: 'long' })} · </span>}
              {[r.type?.name, severalDoctors && r.practitioner?.name].filter(Boolean).join(' · ')}
            </p>
            <p className="mt-1 flex flex-wrap gap-1.5 empty:hidden">
              {opts.notice && <span className={`${tag} ${r.status === 'cancelled' ? 'bg-danger-soft text-danger' : 'bg-accent-soft text-[#145746]'}`}>{t(r.status === 'cancelled' ? 'calls.cancelledBadge' : 'calls.fixedBadge')}</span>}
              {!opts.notice && r.status === 'pending' && <span className={`${tag} bg-cta-soft text-[#8A3D12]`}>{t('calls.pending')}</span>}
              {r.contact.attempts > 0 && !opts.closed && <span className={`${tag} bg-cta-soft text-[#8A3D12]`}>{t('calls.attempts', { count: r.contact.attempts })}</span>}
              {r.whatsapp_refused && <span className={`${tag} bg-line-soft text-muted`}>{t('calls.refused')}</span>}
              {!r.whatsapp_url && !r.whatsapp_refused && p?.phone && <span className={`${tag} bg-line-soft text-muted`}>{t('calls.landline')}</span>}
            </p>
          </div>
        </div>
        <span aria-hidden className="hidden shrink-0 gap-4 text-sm print:flex">{(opts.closed ? [r.contact.status === null ? t('calls.auto') : t(`status.${r.status}`)] : (opts.notice ? [t('calls.notified')] : [t('calls.confirmed'), t('calls.noAnswer'), t('calls.cancel')]).map((x) => `☐ ${x}`)).map((x) => <span key={x}>{x}</span>)}</span>
        {opts.closed ? (
          <div className="flex flex-wrap items-center gap-3 print:hidden">
            <span className={`${tag} ${r.status === 'cancelled' ? 'bg-danger-soft text-danger' : 'bg-accent-soft text-[#145746]'}`}>{r.contact.status === null ? t('calls.auto') : t(`status.${r.status}`)}</span>
            {r.contact.at && <span className="text-[13px] text-muted">{t('calls.by', { name: r.contact.by ?? '—', time: time(r.contact.at) })}</span>}
            {manage && r.status !== 'cancelled' && r.contact.status && <button className="flex items-center gap-1 text-[13px] font-semibold text-accent" disabled={m.isPending} onClick={() => set(r, 'reset')}><RotateCcw size={13} />{t('calls.undo')}</button>}
          </div>
        ) : (
          <div className="flex flex-wrap items-center gap-2 print:hidden">
            {p?.phone && <a href={`tel:${p.phone}`} className={`${plain} text-accent`}><Phone size={15} />{t('calls.call')}</a>}
            {r.whatsapp_url && (
              <a href={r.whatsapp_url} target="_blank" rel="noopener noreferrer" className={`${action} border-[#1E7F4F] bg-card text-[#1E7F4F] hover:bg-accent-soft`}
                onClick={() => { if (manage && !opts.notice) set(r, 'message_sent') }}><MessageCircle size={15} />{t('calls.whatsapp')}</a>
            )}
            {manage && (opts.notice ? (
              <button className={primary} disabled={m.isPending} onClick={() => set(r, 'notified')}><Check size={15} />{t('calls.notified')}</button>
            ) : (
              <>
                <button className={primary} disabled={m.isPending} onClick={() => set(r, 'confirmed')}><Check size={15} />{t('calls.confirmed')}</button>
                <button className={plain} disabled={m.isPending} onClick={() => set(r, 'no_answer')}><PhoneMissed size={15} />{t('calls.noAnswer')}</button>
                <button className={plain} onClick={() => setMoving(r)}><MoveRight size={15} className="rtl:rotate-180" />{t('calls.move')}</button>
                <button className={`${plain} text-danger`} disabled={m.isPending} onClick={() => confirm(t('calls.cancelConfirm')) && set(r, 'cancelled')}><X size={15} />{t('calls.cancel')}</button>
              </>
            ))}
          </div>
        )}
      </li>
    )
  }
  const block = (title: string, rows: Row[], opts: Parameters<typeof line>[1], hint?: string, extra?: ReactNode) => (rows.length > 0 || extra) && (
    <Card className={opts.notice ? 'border-cta' : undefined}>
      <CardTitle action={<span className="tabular rounded-full bg-line-soft px-2.5 py-0.5 text-sm font-semibold text-ink">{rows.length}</span>}>{title}</CardTitle>
      {hint && <p className="-mt-2 mb-2 text-[13px] text-muted">{hint}</p>}
      {extra}
      <ul>{rows.map((r) => line(r, opts))}</ul>
    </Card>
  )

  return (
    <>
      <PageHeader
        eyebrow={date(q.data.date, { weekday: 'long', day: 'numeric', month: 'long' })}
        title={t('calls.title')}
        actions={
          <div className="flex flex-wrap gap-3 print:hidden">
            <input type="date" aria-label={t('calls.day')} className={`${inputCls} w-44`} value={q.data.date} onChange={(e) => e.target.value && setDay(e.target.value)} />
            <Button onClick={() => window.print()}><Printer size={17} />{t('calls.print')}</Button>
          </div>
        }
      />
      <div className="print:hidden">
        <p className="mb-3 max-w-3xl text-muted">{t('calls.intro')}</p>
        {reminders.length > 0 && (
          <div className="flex items-center gap-4">
            <div className="h-2.5 max-w-md flex-1 overflow-hidden rounded-full bg-line-soft"><div className="h-full rounded-full bg-accent transition-[width]" style={{ width: `${(contacted / reminders.length) * 100}%` }} /></div>
            <p role="status" className="tabular text-sm font-semibold text-ink">{t('calls.progress', { done: contacted, total: reminders.length })}</p>
          </div>
        )}
      </div>
      {m.error && <p role="alert" className="rounded-xl bg-danger-soft px-4 py-3 text-sm text-danger">{formError(m.error) ?? t('common.error')}</p>}
      {block(t('calls.notices'), notices, { notice: true }, t('calls.noticesHint'))}
      {block(t('calls.todo'), todo, {}, undefined, todo.length === 0 ? <Empty>{t(reminders.length ? 'calls.allDone' : 'calls.none')}</Empty> : undefined)}
      {block(t('calls.waiting'), waiting, {})}
      {block(t('calls.done'), done, { closed: true })}
      {moving && <MoveAppointment appointment={moving} informed onClose={() => setMoving(null)} />}
    </>
  )
}
