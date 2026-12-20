import { useQuery } from '@tanstack/react-query'
import { Link, useNavigate, useSearch } from '@tanstack/react-router'
import clsx from 'clsx'
import { ChevronLeft, ChevronRight, MoveRight, PhoneOff } from 'lucide-react'
import { useMemo, useState, type DragEvent, type MouseEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { AppointmentModal } from '../components/AppointmentModal'
import { MoveAppointment, useBookingOptions, type MoveTarget } from '../components/MoveAppointment'
import { Button, Card, ErrorBox, inputCls, PageHeader, Spinner, StatusBadge } from '../components/ui'
import { api, qs } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, time, ymd, phone } from '../lib/format'
import type { Appointment } from '../lib/types'
import { NEXT_STATUS, useUpdateStatus } from '../lib/useStatus'
import { useStartConsultation } from '../lib/useConsultation'
import { InvoiceModal } from '../components/InvoiceModal'

const START_H = 8
const END_H = 20
const PX_PER_MIN = 1.1

const addDays = (s: string, n: number) => {
  const d = new Date(`${s}T12:00:00Z`)
  d.setUTCDate(d.getUTCDate() + n)
  return d.toISOString().slice(0, 10)
}
const mondayOf = (s: string) => {
  const d = new Date(`${s}T12:00:00Z`)
  const wd = (d.getUTCDay() + 6) % 7
  return addDays(s, -wd)
}
/** Minutes depuis minuit, heure du cabinet. */
const minutesOfDay = (iso: string) => {
  const [h, m] = time(iso).split(':').map(Number)
  return h * 60 + m
}
const clock = (min: number) => `${String(Math.floor(min / 60)).padStart(2, '0')}:${String(min % 60).padStart(2, '0')}`
/** Range côte à côte les rendez-vous qui se chevauchent (plusieurs praticiens, annulés remplacés). */
function lanes(list: Appointment[]) {
  const out = new Map<string, { i: number; n: number }>()
  let group: { ulid: string; end: number; i: number }[] = []
  let until = 0
  const flush = () => { const n = Math.max(0, ...group.map((g) => g.i + 1)); group.forEach((g) => out.set(g.ulid, { i: g.i, n })); group = [] }
  for (const a of [...list].sort((x, y) => x.starts_at.localeCompare(y.starts_at))) {
    const [s, e] = [minutesOfDay(a.starts_at), minutesOfDay(a.ends_at)]
    if (s >= until) flush()
    const busy = new Set(group.filter((g) => g.end > s).map((g) => g.i))
    let i = 0
    while (busy.has(i)) i++
    group.push({ ulid: a.ulid, end: e, i })
    until = Math.max(until, e)
  }
  flush()
  return out
}
const dayOf = (iso: string) => ymd(new Date(iso))

export function AgendaPage() {
  const { t } = useTranslation()
  const can = useCan()
  const search = useSearch({ from: '/app/agenda' })
  const navigate = useNavigate({ from: '/agenda' })
  const view = search.view ?? 'week'
  const anchor = search.date ?? ymd(new Date())
  const from = view === 'week' ? mondayOf(anchor) : anchor
  const days = useMemo(() => Array.from({ length: view === 'week' ? 6 : 1 }, (_, i) => addDays(from, i)), [from, view])
  const to = days[days.length - 1]
  const [selected, setSelected] = useState<Appointment | null>(null)
  const [create, setCreate] = useState<MoveTarget | null>(null)
  const [moving, setMoving] = useState<{ a: Appointment; target?: MoveTarget } | null>(null)
  const [drag, setDrag] = useState<{ a: Appointment; grab: number } | null>(null)
  const options = useBookingOptions(can('appointments.manage') || can('appointments.view'))
  const staff = options.data?.practitioners ?? []
  const snap = options.data?.slot_minutes ?? 15
  const manage = can('appointments.manage')
  const status = useUpdateStatus()
  const start = useStartConsultation()
  const [billFor, setBillFor] = useState<string | null>(null)

  const q = useQuery({ queryKey: ['appointments', from, to, search.practitioner], queryFn: () => api<{ data: Appointment[] }>(`/appointments${qs({ from, to, practitioner: search.practitioner })}`), refetchInterval: 60_000 })
  // Vue jour avec plusieurs praticiens : une colonne par praticien. Sinon, une colonne par jour.
  const split = view === 'day' && staff.length > 1 && !search.practitioner
  const cols = split ? staff.map((p) => ({ key: p.ulid, day: from, practitioner: p as { ulid: string; name: string; color: string } | undefined })) : days.map((d) => ({ key: d, day: d, practitioner: undefined }))
  const byCol = useMemo(() => {
    const m: Record<string, Appointment[]> = {}
    for (const a of q.data?.data ?? []) (m[split ? a.practitioner?.ulid ?? '' : dayOf(a.starts_at)] ??= []).push(a)
    return m
  }, [q.data, split])
  /** Horaire visé dans une colonne, calé sur le pas de l'agenda. */
  const minuteAt = (e: MouseEvent | DragEvent, grab = 0) => {
    const y = e.clientY - e.currentTarget.getBoundingClientRect().top - grab
    return Math.min(END_H * 60 - snap, Math.max(START_H * 60, Math.round((y / PX_PER_MIN + START_H * 60) / snap) * snap))
  }
  const today = ymd(new Date())
  const step = view === 'week' ? 7 : 1
  const nowMin = minutesOfDay(new Date().toISOString())

  return (
    <>
      <PageHeader
        eyebrow={view === 'week' ? `${date(from, { day: 'numeric', month: 'long' })} – ${date(to, { day: 'numeric', month: 'long', year: 'numeric' })}` : date(from, { weekday: 'long', day: 'numeric', month: 'long' })}
        title={t('agenda.title')}
        actions={
          <>
            {staff.length > 1 && (
              <select aria-label={t('agenda.practitioner')} className={inputCls} value={search.practitioner ?? ''} onChange={(e) => navigate({ search: { ...search, practitioner: e.target.value || undefined } })}>
                <option value="">{t('agenda.allPractitioners')}</option>
                {staff.map((p) => <option key={p.ulid} value={p.ulid}>{p.name}</option>)}
              </select>
            )}
            <div className="flex rounded-xl border-[1.5px] border-line bg-card p-1">
              {(['day', 'week'] as const).map((v) => (
                <button key={v} className={clsx('rounded-lg px-4 py-1.5 text-sm font-semibold', view === v ? 'bg-ink text-paper' : 'text-muted')} onClick={() => navigate({ search: { ...search, view: v } })}>
                  {t(`agenda.${v}`)}
                </button>
              ))}
            </div>
            <div className="flex items-center gap-1">
              <Button className="w-11 px-0" aria-label={t('common.previous')} onClick={() => navigate({ search: { ...search, date: addDays(anchor, -step) } })}><ChevronLeft className="rtl:rotate-180" size={18} /></Button>
              <Button onClick={() => navigate({ search: { ...search, date: undefined } })}>{t('agenda.today')}</Button>
              <Button className="w-11 px-0" aria-label={t('common.next')} onClick={() => navigate({ search: { ...search, date: addDays(anchor, step) } })}><ChevronRight className="rtl:rotate-180" size={18} /></Button>
            </div>
          </>
        }
      />
      {q.isError && <ErrorBox error={q.error} onRetry={() => q.refetch()} />}
      <Card className="overflow-x-auto p-0 sm:p-0">
        {q.isPending ? <Spinner /> : (
          <div className="grid min-w-[760px]" style={{ gridTemplateColumns: `56px repeat(${cols.length}, minmax(0,1fr))` }}>
            <div className="sticky top-0 border-b border-line bg-card" />
            {split ? cols.map(({ key, practitioner: p }) => (
              <div key={key} className="border-b border-s border-line px-3 py-3">
                <span className="flex items-center gap-2 font-semibold text-ink"><span className="size-2.5 shrink-0 rounded-full" style={{ background: p!.color }} /><span className="truncate">{p!.name}</span></span>
                <span className="text-xs text-muted">{t('agenda.count', { count: (byCol[key] ?? []).filter((a) => a.status !== 'cancelled').length })}</span>
              </div>
            )) : days.map((d) => (
              <button
                key={d}
                className={clsx('border-b border-s border-line px-3 py-3 text-start', d === today && 'bg-accent-soft')}
                onClick={() => navigate({ search: { ...search, view: 'day', date: d } })}
              >
                <span className="block text-xs font-semibold text-muted uppercase">{date(d, { weekday: 'short' })}</span>
                <bdi className="font-display text-xl font-bold text-ink">{date(d, { day: 'numeric' })}</bdi>
                <span className="ms-2 inline-block text-xs text-muted">{t('agenda.count', { count: (byCol[d] ?? []).filter((a) => a.status !== 'cancelled').length })}</span>
              </button>
            ))}
            <div className="relative" style={{ height: (END_H - START_H) * 60 * PX_PER_MIN }}>
              {Array.from({ length: END_H - START_H }, (_, i) => (
                <span key={i} className="tabular absolute end-2 -translate-y-2 text-[11px] text-muted" style={{ top: i * 60 * PX_PER_MIN }}>{String(START_H + i).padStart(2, '0')}:00</span>
              ))}
            </div>
            {cols.map(({ key, day: d, practitioner }) => {
              const list = byCol[key] ?? []
              const lane = lanes(list)
              return (
              <div
                key={key}
                data-col={key}
                className={clsx('relative border-s border-line', drag && 'hover:bg-accent-soft/40')}
                style={{ height: (END_H - START_H) * 60 * PX_PER_MIN, backgroundImage: `repeating-linear-gradient(to bottom, var(--color-line-soft) 0 1px, transparent 1px ${60 * PX_PER_MIN}px)` }}
                onDoubleClick={(e) => manage && e.target === e.currentTarget && setCreate({ date: d, time: clock(minuteAt(e)), practitioner: practitioner?.ulid ?? search.practitioner })}
                onDragOver={(e) => { if (drag) { e.preventDefault(); e.dataTransfer.dropEffect = 'move' } }}
                onDrop={(e) => {
                  if (!drag) return
                  e.preventDefault()
                  setMoving({ a: drag.a, target: { date: d, time: clock(minuteAt(e, drag.grab)), practitioner: practitioner?.ulid ?? drag.a.practitioner?.ulid } })
                  setDrag(null)
                }}
              >
                {d === today && nowMin > START_H * 60 && nowMin < END_H * 60 && (
                  <div className="pointer-events-none absolute inset-x-0 z-10 h-0.5 bg-cta" style={{ top: (nowMin - START_H * 60) * PX_PER_MIN }} />
                )}
                {list.map((a) => {
                  const top = (minutesOfDay(a.starts_at) - START_H * 60) * PX_PER_MIN
                  const h = Math.max(22, (minutesOfDay(a.ends_at) - minutesOfDay(a.starts_at)) * PX_PER_MIN - 2)
                  const color = a.type?.color ?? '#176B57'
                  const { i, n } = lane.get(a.ulid)!
                  const movable = manage && (a.status === 'pending' || a.status === 'confirmed')
                  return (
                    <button
                      key={a.ulid}
                      onClick={() => setSelected(a)}
                      draggable={movable}
                      onDragStart={(e) => { e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', a.ulid); setDrag({ a, grab: e.clientY - e.currentTarget.getBoundingClientRect().top }) }}
                      onDragEnd={() => setDrag(null)}
                      title={[time(a.starts_at), a.patient?.full_name, a.type?.name, a.practitioner?.name].filter(Boolean).join(' · ')}
                      className={clsx('absolute overflow-hidden rounded-lg border-s-4 px-2 py-1 text-start text-xs leading-tight whitespace-nowrap shadow-sm transition-shadow hover:shadow-md', (a.status === 'cancelled' || a.status === 'no_show') && 'opacity-50 line-through', a.status === 'done' && 'opacity-70', movable && 'cursor-grab')}
                      style={{ top, height: h, insetInlineStart: `calc(${(i / n) * 100}% + 3px)`, width: `calc(${100 / n}% - 6px)`, borderColor: color, background: `${color}1A` }}
                    >
                      {/* Deux rendez-vous côte à côte dans une semaine : le nom prime, la grille donne déjà l'heure. */}
                      {(n === 1 || split) && <><span className="tabular font-semibold text-ink">{time(a.starts_at)}</span>{' '}</>}
                      <span className="font-medium">{n === 1 || split ? a.patient?.full_name : a.patient?.full_name?.split(' ')[0]}</span>
                      {a.phone_verified === false && a.status === 'pending' && <PhoneOff size={11} className="ms-1 inline text-danger" aria-label={t('agenda.unverified')} />}
                      {!split && staff.length > 1 && !search.practitioner && <span className="absolute end-1 top-1 size-2 rounded-full" style={{ background: a.practitioner?.color }} />}
                      {h > 34 && <span className="block truncate text-muted">{a.type?.name}</span>}
                    </button>
                  )
                })}
              </div>
              )
            })}
          </div>
        )}
      </Card>
      {manage && <p className="-mt-3 hidden text-[13px] text-muted lg:block">{t('agenda.dragHint')}</p>}

      {selected && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4" onClick={() => setSelected(null)}>
          <div className="w-full max-w-md rounded-[18px] bg-card p-6" onClick={(e) => e.stopPropagation()} role="dialog" aria-modal="true">
            <div className="mb-3 flex items-start justify-between gap-3">
              <div>
                <p className="text-sm font-semibold text-accent">{date(selected.starts_at, { weekday: 'long', day: 'numeric', month: 'long' })} · {time(selected.starts_at)}–{time(selected.ends_at)}</p>
                <h2 className="font-display text-2xl font-bold text-ink">{selected.patient?.full_name}</h2>
              </div>
              <StatusBadge status={selected.status} />
            </div>
            <dl className="mb-5 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
              <dt className="text-muted">{t('agenda.type')}</dt><dd>{selected.type?.name}</dd>
              <dt className="text-muted">{t('agenda.practitioner')}</dt><dd>{selected.practitioner?.name}</dd>
              <dt className="text-muted">Source</dt><dd>{t(`source.${selected.source}`)}</dd>
              {selected.patient?.phone && <><dt className="text-muted">{t('patients.phone')}</dt><dd><a className="text-accent" href={`tel:${selected.patient.phone}`} dir="ltr">{phone(selected.patient.phone)}</a></dd></>}
              {selected.phone_verified === false && <><dt className="text-danger">{t('agenda.unverified')}</dt><dd>{t('agenda.unverifiedHint')}</dd></>}
              {selected.internal_note && <><dt className="text-muted">{t('agenda.note')}</dt><dd>{selected.internal_note}</dd></>}
              {selected.patient_message && <><dt className="text-muted">Message</dt><dd>{selected.patient_message}</dd></>}
            </dl>
            <div className="flex flex-wrap gap-2">
              {selected.patient && <Link to="/patients/$ulid" params={{ ulid: selected.patient.ulid }} className="inline-flex h-11 items-center rounded-xl bg-ink px-5 font-semibold text-paper">{t('today.openFile')}</Link>}
              {can('medical.write') && ['confirmed', 'arrived', 'in_consultation', 'done'].includes(selected.status) && (
                <Button variant="primary" disabled={start.isPending} onClick={() => start.mutate(selected.ulid)}>{selected.status === 'done' || selected.status === 'in_consultation' ? t('consult.open') : t('today.startConsult')}</Button>
              )}
              {can('billing.manage') && ['in_consultation', 'done'].includes(selected.status) && (
                <Button onClick={() => { setBillFor(selected.ulid); setSelected(null) }}>{t('billing.collect')}</Button>
              )}
              {can('appointments.manage') && !can('medical.write') && NEXT_STATUS[selected.status] && (
                <Button variant="primary" onClick={() => { status.mutate({ ulid: selected.ulid, status: NEXT_STATUS[selected.status]!.to }); setSelected(null) }}>{t(NEXT_STATUS[selected.status]!.label)}</Button>
              )}
              {manage && ['pending', 'confirmed'].includes(selected.status) && (
                <>
                  <Button onClick={() => { setMoving({ a: selected }); setSelected(null) }}><MoveRight size={16} className="rtl:rotate-180" />{t('agenda.move')}</Button>
                  <Button className="text-danger" onClick={() => { if (confirm(t('agenda.cancelConfirm'))) { status.mutate({ ulid: selected.ulid, status: 'cancelled' }); setSelected(null) } }}>{t('agenda.cancel')}</Button>
                </>
              )}
              {manage && ['pending', 'confirmed'].includes(selected.status) && (
                <Button onClick={() => { status.mutate({ ulid: selected.ulid, status: 'no_show' }); setSelected(null) }}>{t('today.noShow')}</Button>
              )}
              <Button variant="ghost" className="ms-auto" onClick={() => setSelected(null)}>{t('common.close')}</Button>
            </div>
          </div>
        </div>
      )}
      <InvoiceModal open={!!billFor} appointment={billFor ?? undefined} onClose={() => setBillFor(null)} />
      <AppointmentModal open={!!create} defaultDate={create?.date} defaultTime={create?.time} defaultPractitioner={create?.practitioner} onClose={() => setCreate(null)} />
      {moving && <MoveAppointment appointment={moving.a} target={moving.target} onClose={() => setMoving(null)} />}
    </>
  )
}
