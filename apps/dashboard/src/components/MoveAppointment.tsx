import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { date, phone, time, ymd } from '../lib/format'
import { fieldError, formError } from '../lib/settings'
import { parseTime } from '../lib/time'
import type { Appointment } from '../lib/types'
import { Button, Field, inputCls, Modal } from './ui'

export interface BookingOptions {
  slot_minutes: number
  practitioners: { ulid: string; name: string; color: string }[]
  appointment_types: { id: number; name_fr: string; name_ar: string | null; duration_minutes: number; color: string }[]
}
export const useBookingOptions = (enabled = true) => useQuery({ queryKey: ['booking-options'], queryFn: () => api<BookingOptions>('/appointments/options'), enabled, staleTime: 10 * 60_000 })

export interface MoveTarget { date: string; time: string; practitioner?: string }

/** Nouvel horaire : saisi ici, ou prérempli par un glisser-déposer dans l'agenda (toujours confirmé). */
export function MoveAppointment({ appointment: a, target, informed, onClose }: { appointment: Appointment; target?: MoveTarget; /** Convenu au téléphone : rien à annoncer. */ informed?: boolean; onClose: () => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const options = useBookingOptions()
  const [f, setF] = useState({ date: target?.date ?? ymd(new Date(a.starts_at)), time: target?.time ?? time(a.starts_at), practitioner: target?.practitioner ?? a.practitioner?.ulid ?? '' })
  const m = useMutation({
    mutationFn: async () => {
      await api(`/appointments/${a.ulid}`, { method: 'PATCH', json: { starts_at: `${f.date} ${parseTime(f.time) ?? f.time}:00`, practitioner: f.practitioner } })
      if (informed) await api(`/appointments/${a.ulid}/contact`, { method: 'PATCH', json: { outcome: 'notified' } })
    },
    onSuccess: () => { ['appointments', 'today', 'patient', 'notifications'].forEach((k) => qc.invalidateQueries({ queryKey: [k] })); onClose() },
  })
  return (
    <Modal open onClose={onClose} title={t('agenda.moveTitle')}>
      <form className="grid gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
        <p><span className="font-semibold text-ink">{a.patient?.full_name}</span> <span className="text-muted">· {date(a.starts_at, { weekday: 'long', day: 'numeric', month: 'long' })} · <s>{time(a.starts_at)}</s></span></p>
        <div className="grid grid-cols-2 gap-3">
          <Field label={t('agenda.date')}><input type="date" required className={inputCls} value={f.date} onChange={(e) => setF({ ...f, date: e.target.value })} /></Field>
          <Field label={t('agenda.time')} error={fieldError(m.error, 'starts_at')}>
            <input inputMode="numeric" dir="ltr" maxLength={5} className={`${inputCls} tabular`} value={f.time} onChange={(e) => setF({ ...f, time: e.target.value })} onBlur={(e) => setF({ ...f, time: parseTime(e.target.value) ?? f.time })} />
          </Field>
        </div>
        {(options.data?.practitioners.length ?? 0) > 1 && (
          <Field label={t('agenda.practitioner')}>
            <select className={inputCls} value={f.practitioner} onChange={(e) => setF({ ...f, practitioner: e.target.value })}>{options.data!.practitioners.map((p) => <option key={p.ulid} value={p.ulid}>{p.name}</option>)}</select>
          </Field>
        )}
        {!informed && <p className="rounded-xl bg-cta-soft px-3 py-2 text-sm text-[#8A3D12]">{t('agenda.moveHint')}{a.patient?.phone && <> <a className="font-semibold underline" dir="ltr" href={`tel:${a.patient.phone}`}>{phone(a.patient.phone)}</a></>}</p>}
        {formError(m.error) && <p role="alert" className="text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3"><Button type="button" onClick={onClose}>{t('common.cancel')}</Button><Button type="submit" variant="primary" disabled={m.isPending}>{t('agenda.confirmMove')}</Button></div>
      </form>
    </Modal>
  )
}
