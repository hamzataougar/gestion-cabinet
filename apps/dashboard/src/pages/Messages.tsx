import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Archive, Check, CornerDownLeft, MessageCircle, Phone } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Card, CardTitle, ErrorBox, Kpi, PageHeader, Spinner, StatusBadge } from '../components/ui'
import { api } from '../lib/api'
import { date, num, time, phone } from '../lib/format'
import { useMe } from '../lib/auth'
import type { PatientSummary } from '../lib/types'

interface MessagesData {
  credits: number
  stats: Record<string, number>
  logs: { id: number; channel: string; status: string; template_key: string | null; direction: 'outbound' | 'inbound'; error: string | null; created_at: string; sent_at: string | null; read_at: string | null; patient: PatientSummary | null; appointment: { starts_at: string; status: string } | null }[]
  transactions: { type: string; amount: number; balance_after: number; created_at: string }[]
  rules: { id: number; channel: string; minutes_before: number; is_active: boolean }[]
  inbox: { id: number; name: string; phone: string | null; email: string | null; subject: string | null; message: string; status: string; created_at: string }[]
}

export function MessagesPage() {
  const { t } = useTranslation()
  const q = useQuery({ queryKey: ['messages'], queryFn: () => api<MessagesData>('/messages') })
  const qc = useQueryClient()
  const auto = useMe().data?.messaging === 'auto' // en mode gratuit, seules les demandes du site sont utiles
  const setStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: 'read' | 'archived' }) => api(`/contact-messages/${id}`, { method: 'PATCH', json: { status } }),
    onSuccess: () => ['messages', 'notifications'].forEach((k) => qc.invalidateQueries({ queryKey: [k] })),
  })
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const d = q.data
  const sent = Object.values(d.stats).reduce((a, b) => a + b, 0) || 1

  return (
    <>
      <PageHeader title={t('messages.title')} />
      {auto && <div className="grid gap-4 sm:grid-cols-3">
        <section className="rounded-2xl bg-ink p-5 text-[#F2F1EA]">
          <p className="text-sm text-mist">{t('messages.credits')}</p>
          <p className="tabular mt-1.5 font-display text-[32px] font-bold">{num(d.credits)}</p>
          <p className="mt-1 text-[13px] text-cta">≈ 0,25 MAD / message</p>
        </section>
        <Kpi label={t('messages.read')} value={`${Math.round(((d.stats.read ?? 0) / sent) * 100)} %`} hint={`${num(d.stats.read ?? 0)} / ${num(sent)}`} tone="accent" />
        <Kpi label={t('messages.delivered')} value={num((d.stats.read ?? 0) + (d.stats.delivered ?? 0))} hint={d.stats.failed ? `${d.stats.failed} ${t('status.failed')}` : undefined} />
      </div>}
      <div className={auto ? 'grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]' : 'max-w-3xl'}>
        {auto && <Card className="min-w-0">
          <CardTitle>{t('messages.logs')}</CardTitle>
          <ul>
            {d.logs.slice(0, 30).map((l) => {
              const inbound = l.direction === 'inbound'
              const at = l.sent_at ?? l.created_at
              return (
                <li key={l.id} className="flex items-center gap-3 border-t border-line-soft py-2.5 first:border-0">
                  <span className={`flex size-9 shrink-0 items-center justify-center rounded-full ${inbound ? 'bg-cta/30 text-ink' : 'bg-accent-soft text-accent'}`}>
                    {inbound ? <CornerDownLeft size={16} /> : <MessageCircle size={16} />}
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="truncate font-medium">{l.patient?.full_name ?? '—'}</p>
                    <p className="truncate text-[13px] text-muted">
                      {inbound ? t('messages.reply') : t(`messages.template.${l.template_key}`, { defaultValue: l.template_key ?? '' })}
                      {l.appointment && ` · RDV ${date(l.appointment.starts_at, { day: 'numeric', month: 'short' })} ${time(l.appointment.starts_at)}`}
                      {' · '}{date(at, { day: 'numeric', month: 'short' })} {time(at)}
                    </p>
                    {l.error && <p className="truncate text-[13px] text-danger">{l.error}</p>}
                  </div>
                  <StatusBadge status={inbound && l.appointment ? l.appointment.status : l.status} />
                </li>
              )
            })}
          </ul>
        </Card>}
        <div className="flex min-w-0 flex-col gap-5">
          <Card>
            <CardTitle>{t('messages.inbox')}</CardTitle>
            {d.inbox.length === 0 && <p className="text-muted">{t('messages.noInbox')}</p>}
            {d.inbox.map((m) => (
              <div key={m.id} className={`border-t border-line-soft py-3 first:border-0 ${m.status === 'new' ? '' : 'opacity-75'}`}>
                <div className="flex items-center justify-between gap-2">
                  <p className="font-semibold">{m.name}</p>
                  <StatusBadge status={m.status} />
                </div>
                <p className="text-[13px] text-muted">{[m.subject, date(m.created_at, { day: 'numeric', month: 'short' }), m.email].filter(Boolean).join(' · ')}</p>
                <p className="mt-1 text-[15px] whitespace-pre-line text-[#3F4B4B]">{m.message}</p>
                <div className="mt-2 flex flex-wrap gap-2">
                  {m.phone && <a href={`tel:${m.phone}`} className="flex h-8 items-center gap-1.5 rounded-lg border border-line px-2.5 text-[13px] font-semibold text-accent"><Phone size={14} /><span dir="ltr">{phone(m.phone)}</span></a>}
                  {m.status === 'new' && <button disabled={setStatus.isPending} onClick={() => setStatus.mutate({ id: m.id, status: 'read' })} className="flex h-8 items-center gap-1.5 rounded-lg border border-line px-2.5 text-[13px] font-semibold"><Check size={14} />{t('messages.markRead')}</button>}
                  <button disabled={setStatus.isPending} onClick={() => setStatus.mutate({ id: m.id, status: 'archived' })} className="flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-[13px] font-semibold text-muted hover:bg-paper"><Archive size={14} />{t('messages.archive')}</button>
                </div>
              </div>
            ))}
          </Card>
          {auto && <><Card>
            <CardTitle>{t('messages.rules')}</CardTitle>
            {d.rules.map((r) => (
              <p key={r.id} className="flex items-center justify-between py-1">
                <span>{t(`source.${r.channel}`, { defaultValue: r.channel })} · {t('messages.before', { h: Math.round(r.minutes_before / 60) })}</span>
                <StatusBadge status={r.is_active ? 'active' : 'draft'} />
              </p>
            ))}
          </Card>
          <Card>
            <CardTitle>{t('messages.transactions')}</CardTitle>
            {d.transactions.map((x, i) => (
              <p key={i} className="flex justify-between border-t border-line-soft py-2 text-[15px] first:border-0">
                <span>{date(x.created_at)}</span>
                <span className={`tabular font-semibold ${x.amount > 0 ? 'text-accent' : 'text-muted'}`}>{x.amount > 0 ? '+' : ''}{num(x.amount)}</span>
                <span className="tabular text-muted">{num(x.balance_after)}</span>
              </p>
            ))}
          </Card></>}
        </div>
      </div>
    </>
  )
}
