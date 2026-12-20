import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Phone } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Card, CardTitle, Empty, ErrorBox, Kpi, PageHeader, Spinner, STATUS_BAR, StatusBadge } from '../components/ui'
import { api } from '../lib/api'
import { useCan, useMe } from '../lib/auth'
import { longDay, minutesSince, money, num, time } from '../lib/format'
import type { Today as TodayData } from '../lib/types'
import { NEXT_STATUS, useUpdateStatus } from '../lib/useStatus'
import { useStartConsultation } from '../lib/useConsultation'
import { InvoiceModal } from '../components/InvoiceModal'
import { PendingRequests } from '../components/PendingRequests'
import { useState } from 'react'

export function TodayPage() {
  const { t } = useTranslation()
  const { data: me } = useMe()
  const can = useCan()
  const q = useQuery({ queryKey: ['today'], queryFn: () => api<TodayData>('/dashboard/today'), refetchInterval: 30_000 })
  const status = useUpdateStatus()
  const start = useStartConsultation()
  const [billFor, setBillFor] = useState<string | null>(null)

  if (q.isPending) return <Spinner />
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  const d = q.data
  const isDoctor = me?.roles.includes('practitioner')
  const name = isDoctor ? `Dr ${me?.user.last_name}` : me?.user.first_name

  return (
    <>
      <PageHeader eyebrow={longDay(d.date)} title={t('today.hello', { name, count: d.kpis.appointments })} />

      <div className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <Kpi label={t('today.appointments')} value={d.kpis.appointments} hint={t('today.onlineShare', { n: d.kpis.online })} tone="accent" />
        <Kpi label={t('today.waiting')} value={d.kpis.waiting} hint={d.kpis.average_wait_minutes != null ? t('today.avgWait', { n: d.kpis.average_wait_minutes }) : undefined} />
        <Kpi label={t('today.confirmed')} value={`${d.kpis.confirmed} / ${d.kpis.appointments}`} hint={t('today.confirmedHint')} tone="accent" />
        <Kpi label={t('today.collected')} value={can('billing.view') ? money(d.kpis.collected) : '—'} hint={t('today.paidCount', { n: d.kpis.paid_count })} />
      </div>

      <div className="flex flex-wrap items-start gap-5">
        <Card className="min-w-0 flex-[999_1_520px]">
          <CardTitle action={<Link to="/agenda" className="text-sm font-semibold text-accent">{t('today.weekView')}</Link>}>{t('today.agenda')}</CardTitle>
          {d.appointments.length === 0 && <Empty />}
          <ul>
            {d.appointments.map((a) => {
              const next = NEXT_STATUS[a.status]
              return (
                <li key={a.ulid} className="group grid grid-cols-[56px_6px_minmax(0,1fr)_auto] items-center gap-3.5 border-t border-line-soft py-3 sm:grid-cols-[64px_6px_minmax(0,1fr)_auto]">
                  <p className="tabular font-display text-base font-bold text-ink">{time(a.starts_at)}</p>
                  <div className="h-10 w-1.5 rounded-[3px]" style={{ background: STATUS_BAR[a.status] ?? '#D6D1C4' }} />
                  <div className="min-w-0">
                    {a.patient ? (
                      <Link to="/patients/$ulid" params={{ ulid: a.patient.ulid }} className="block truncate text-[15px] font-semibold text-text hover:text-accent">
                        {a.patient.full_name}{a.is_urgent && <span className="ms-2 rounded bg-danger-soft px-1.5 text-xs text-danger">!</span>}
                      </Link>
                    ) : '—'}
                    <p className="truncate text-[13px] text-muted">
                      {a.type?.name}{a.source === 'online' && ` · ${t('today.bookedOnline')}`}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    {(() => {
                      const btn = 'hidden rounded-full border border-line px-3 py-1 text-[13px] font-semibold text-accent opacity-0 transition-opacity group-hover:opacity-100 focus:opacity-100 sm:block'
                      if (can('medical.write') && ['confirmed', 'arrived', 'in_consultation', 'done'].includes(a.status))
                        return <button className={btn} disabled={start.isPending} onClick={() => start.mutate(a.ulid)}>{a.status === 'done' || a.status === 'in_consultation' ? t('consult.open') : t('consult.start')}</button>
                      if (can('billing.manage') && ['in_consultation', 'done'].includes(a.status))
                        return <button className={btn} onClick={() => setBillFor(a.ulid)}>{t('billing.collect')}</button>
                      if (can('appointments.manage') && next)
                        return <button className={btn} disabled={status.isPending} onClick={() => status.mutate({ ulid: a.ulid, status: next.to })}>{t(next.label)}</button>
                      return null
                    })()}
                    <StatusBadge status={a.status} />
                  </div>
                </li>
              )
            })}
          </ul>
        </Card>

        <div className="order-first flex flex-[1_1_320px] flex-col gap-5 lg:order-none">
          {can('appointments.manage') && <PendingRequests />}
          <section className="rounded-[18px] bg-ink p-6 text-[#F2F1EA]">
            {d.next?.patient ? (
              <>
                <p className="mb-1.5 text-[13px] font-semibold tracking-[.06em] text-cta uppercase">{t('today.next', { time: time(d.next.starts_at) })}</p>
                <h2 className="font-display text-2xl font-bold">{d.next.patient.full_name}</h2>
                <p className="mt-1 mb-3.5 text-sm text-mist">
                  {[d.next.patient.age != null && t('common.years', { n: d.next.patient.age }), d.next.type?.name, d.next.insurer].filter(Boolean).join(' · ')}
                </p>
                {d.next.allergies && d.next.allergies.length > 0 && (
                  <p className="mb-4 rounded-[10px] bg-[#5A2A1A] px-3 py-2.5 text-sm font-semibold text-[#FFD9C4]">{t('today.allergy', { list: d.next.allergies.join(', ') })}</p>
                )}
                <div className="flex flex-wrap gap-2.5">
                  {can('medical.write') ? (
                    <button onClick={() => start.mutate(d.next!.ulid)} disabled={start.isPending} className="flex h-11 flex-1 items-center justify-center rounded-[10px] bg-cta px-3 font-semibold whitespace-nowrap text-ink">{t('today.startConsult')}</button>
                  ) : (
                    <Link to="/patients/$ulid" params={{ ulid: d.next.patient.ulid }} className="flex h-11 flex-1 items-center justify-center rounded-[10px] bg-[#F2F1EA] px-3 font-semibold whitespace-nowrap text-ink">{t('today.openFile')}</Link>
                  )}
                  {d.next.patient.phone && (
                    <a href={`tel:${d.next.patient.phone}`} className="flex h-11 flex-1 items-center justify-center gap-2 rounded-[10px] border-[1.5px] border-[#2A5555] font-semibold text-[#F2F1EA]"><Phone size={16} />{t('today.call')}</a>
                  )}
                </div>
              </>
            ) : (
              <p className="text-mist">{t('today.noNext')}</p>
            )}
          </section>

          <Card>
            <CardTitle>{t('today.waitingRoom')}</CardTitle>
            {d.waiting_room.length === 0 ? <p className="text-muted">{t('today.noWaiting')}</p> : d.waiting_room.map((a) => {
              const m = minutesSince(a.checked_in_at)
              return (
                <div key={a.ulid} className="flex justify-between border-t border-line-soft py-2.5 text-[15px]">
                  <span>{a.patient?.full_name}</span>
                  <span className="tabular text-muted">{!m ? t('common.justNow') : t('common.minutes', { n: m })}</span>
                </div>
              )
            })}
          </Card>

          {d.site_week && (
            <section className="rounded-[18px] bg-accent-soft p-6">
              <CardTitle action={can('site.manage') && <Link to="/site" className="text-sm font-semibold text-accent">{t('today.seeSite')}</Link>}>{t('today.siteWeek')}</CardTitle>
              <div className="grid grid-cols-3 gap-2.5">
                {[[d.site_week.visitors, 'today.visits'], [d.site_week.bookings, 'today.onlineBookings'], [d.site_week.whatsapp, 'today.whatsappClicks']].map(([n, k]) => (
                  <div key={k as string}>
                    <p className="tabular font-display text-[26px] font-bold text-ink">{num(n as number)}</p>
                    <p className="text-[13px] text-[#3F5050]">{t(k as string)}</p>
                  </div>
                ))}
              </div>
            </section>
          )}
        </div>
      </div>
      <InvoiceModal open={!!billFor} appointment={billFor ?? undefined} onClose={() => setBillFor(null)} />
    </>
  )
}
