import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api, ApiError } from '../lib/api'
import { ymd } from '../lib/format'
import { parseTime } from '../lib/time'
import { PatientPicker, type PickedPatient } from './PatientPicker'
import { useBookingOptions } from './MoveAppointment'
import { Button, Field, FieldGroup, inputCls, Modal } from './ui'

export function AppointmentModal({ open, onClose, defaultDate, defaultTime, defaultPractitioner, defaultPatient }: { open: boolean; onClose: () => void; defaultDate?: string; defaultTime?: string; defaultPractitioner?: string; defaultPatient?: { ulid: string; full_name: string } }) {
  const { t, i18n } = useTranslation()
  const qc = useQueryClient()
  const options = useBookingOptions(open)
  const [patient, setPatient] = useState<PickedPatient | null>(defaultPatient ?? null)
  const [form, setForm] = useState({ practitioner: '', type: '', date: defaultDate ?? ymd(new Date()), time: '09:00', is_urgent: false, internal_note: '' })

  useEffect(() => {
    if (options.data && !form.type) {
      setForm((f) => ({ ...f, practitioner: f.practitioner || (options.data.practitioners[0]?.ulid ?? ''), type: String(options.data.appointment_types[0]?.id ?? '') }))
    }
  }, [options.data, form.type])
  useEffect(() => {
    if (open) {
      setPatient(defaultPatient ?? null)
      setForm((f) => ({ ...f, date: defaultDate ?? f.date, time: defaultTime ?? f.time, practitioner: defaultPractitioner ?? f.practitioner }))
    }
  }, [open, defaultDate, defaultTime, defaultPractitioner, defaultPatient])

  const save = useMutation({
    mutationFn: () =>
      api('/appointments', {
        method: 'POST',
        json: { patient: patient?.ulid, practitioner: form.practitioner, type: Number(form.type), starts_at: `${form.date} ${parseTime(form.time) ?? form.time}:00`, is_urgent: form.is_urgent, internal_note: form.internal_note || null },
      }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['appointments'] })
      qc.invalidateQueries({ queryKey: ['today'] })
      onClose()
    },
  })
  const err = save.error instanceof ApiError ? save.error.errors ?? { _: [save.error.message] } : undefined

  return (
    <Modal open={open} onClose={onClose} title={t('agenda.create')}>
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); save.mutate() }}>
        <FieldGroup label={t('agenda.patient')} error={err?.patient?.[0]}>
          <PatientPicker value={patient} onChange={setPatient} autoFocus />
        </FieldGroup>
        <div className="grid grid-cols-2 gap-3">
          <Field label={t('agenda.practitioner')}>
            <select className={inputCls} value={form.practitioner} onChange={(e) => setForm({ ...form, practitioner: e.target.value })}>
              {options.data?.practitioners.map((p) => <option key={p.ulid} value={p.ulid}>{p.name}</option>)}
            </select>
          </Field>
          <Field label={t('agenda.type')}>
            <select className={inputCls} value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
              {options.data?.appointment_types.map((a) => <option key={a.id} value={a.id}>{i18n.language === 'ar' ? a.name_ar : a.name_fr} · {a.duration_minutes} min</option>)}
            </select>
          </Field>
          <Field label={t('agenda.date')}>
            <input type="date" className={inputCls} value={form.date} onChange={(e) => setForm({ ...form, date: e.target.value })} />
          </Field>
          <Field label={t('agenda.time')} error={err?.starts_at?.[0]}>
            <input inputMode="numeric" dir="ltr" maxLength={5} placeholder="09:30" className={`${inputCls} tabular`} value={form.time}
              onChange={(e) => setForm({ ...form, time: e.target.value })} onBlur={(e) => setForm({ ...form, time: parseTime(e.target.value) ?? form.time })} />
          </Field>
        </div>
        <Field label={t('agenda.note')}>
          <textarea className={`${inputCls} h-20 py-2`} value={form.internal_note} onChange={(e) => setForm({ ...form, internal_note: e.target.value })} />
        </Field>
        <label className="flex items-center gap-2 text-sm font-medium">
          <input type="checkbox" checked={form.is_urgent} onChange={(e) => setForm({ ...form, is_urgent: e.target.checked })} className="size-4 accent-[#B4442A]" />
          {t('agenda.urgent')}
        </label>
        {err?._ && <p className="text-sm text-danger">{err._[0]}</p>}
        <div className="flex justify-end gap-3">
          <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
          <Button type="submit" variant="primary" disabled={!patient || save.isPending}>{t('common.save')}</Button>
        </div>
      </form>
    </Modal>
  )
}
