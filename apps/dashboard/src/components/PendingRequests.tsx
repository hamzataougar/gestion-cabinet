import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Phone, PhoneOff, X } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { date, time } from '../lib/format'
import type { Appointment } from '../lib/types'
import { Card, CardTitle } from './ui'

type Pending = Appointment & { created_at: string }

/** Demandes de RDV en attente (site) : accepter ou refuser en un clic. Masqué s'il n'y a rien. */
export function PendingRequests() {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [all, setAll] = useState(false)
  const q = useQuery({ queryKey: ['appointments', 'pending'], queryFn: () => api<Pending[]>('/appointments/pending'), refetchInterval: 60_000 })
  const act = useMutation({
    mutationFn: ({ ulid, accept }: { ulid: string; accept: boolean }) =>
      api(`/appointments/${ulid}/status`, { method: 'PATCH', json: accept ? { status: 'confirmed' } : { status: 'cancelled', reason: t('today.declineReason') } }),
    onSuccess: () => ['appointments', 'today', 'notifications'].forEach((k) => qc.invalidateQueries({ queryKey: [k] })),
  })
  if (!q.data?.length) return null

  return (
    <Card className="border-[1.5px] border-cta">
      <CardTitle action={<span className="tabular rounded-full bg-cta px-2.5 py-0.5 text-sm font-semibold text-ink">{q.data.length}</span>}>
        {t('today.pending')}
      </CardTitle>
      <p className="-mt-2 mb-2 text-[13px] text-muted">{t('today.pendingHint')}</p>
      <ul>
        {(all ? q.data : q.data.slice(0, 3)).map((a) => (
          <li key={a.ulid} className="border-t border-line-soft py-3 first:border-0">
            <div className="flex items-start justify-between gap-3">
              <div className="min-w-0">
                <p className="truncate font-semibold">{a.patient?.full_name}</p>
                <p className="text-[13px] text-muted">
                  <span className="font-semibold text-text">{date(a.starts_at, { weekday: 'short', day: 'numeric', month: 'short' })} · {time(a.starts_at)}</span>
                  {a.type && ` · ${a.type.name}`}
                </p>
              </div>
              {a.patient?.phone && (
                <a href={`tel:${a.patient.phone}`} aria-label={t('today.call')} className="flex size-9 shrink-0 items-center justify-center rounded-full border border-line text-accent"><Phone size={16} /></a>
              )}
            </div>
            {a.phone_verified === false && <p title={t('agenda.unverifiedHint')} className="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-cta-soft px-2.5 py-0.5 text-xs font-semibold text-[#8A3D12]"><PhoneOff size={13} />{t('agenda.unverified')}</p>}
            {a.patient_message && <p className="mt-2 rounded-lg bg-paper px-3 py-2 text-[14px] text-[#3F4B4B]"><span className="sr-only">{t('today.patientNote')} : </span>« {a.patient_message} »</p>}
            <div className="mt-2.5 flex gap-2">
              <button disabled={act.isPending} onClick={() => act.mutate({ ulid: a.ulid, accept: true })}
                className="flex h-9 flex-1 items-center justify-center gap-1.5 rounded-[10px] bg-accent text-sm font-semibold text-white disabled:opacity-60"><Check size={16} />{t('today.accept')}</button>
              <button disabled={act.isPending} onClick={() => confirm(t('today.declineConfirm')) && act.mutate({ ulid: a.ulid, accept: false })}
                className="flex h-9 items-center justify-center gap-1.5 rounded-[10px] border border-line px-3 text-sm font-semibold text-danger disabled:opacity-60"><X size={16} />{t('today.decline')}</button>
            </div>
          </li>
        ))}
      </ul>
      {q.data.length > 3 && (
        <button onClick={() => setAll(!all)} className="mt-1 w-full border-t border-line-soft pt-3 text-sm font-semibold text-accent">
          {all ? t('today.showLess') : t('today.showAll', { n: q.data.length - 3 })}
        </button>
      )}
    </Card>
  )
}
