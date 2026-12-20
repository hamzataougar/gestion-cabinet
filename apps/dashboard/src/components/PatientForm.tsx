import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { useCan } from '../lib/auth'
import { fieldError, formError } from '../lib/settings'
import type { PatientDetail, PatientSummary } from '../lib/types'
import { Button, Field, inputCls, Modal } from './ui'

export interface PatientOptions { insurers: { id: number; code: string; name: string }[]; cities: { id: number; name_fr: string }[] }
export const usePatientOptions = (enabled: boolean) => useQuery({ queryKey: ['patient-options'], queryFn: () => api<PatientOptions>('/patients/options'), enabled, staleTime: 60 * 60_000 })

const TEXT = ['first_name', 'last_name', 'first_name_ar', 'last_name_ar', 'cin', 'phone', 'phone_secondary', 'email', 'address', 'profession', 'referring_doctor', 'emergency_contact_name', 'emergency_contact_phone', 'notes', 'sex', 'birth_date', 'blood_group'] as const

/** Création et modification d'un dossier : mêmes champs, l'essentiel d'abord. */
export function PatientForm({ patient, onClose, onSaved }: { patient?: PatientDetail; onClose: () => void; onSaved?: (p: PatientSummary) => void }) {
  const { t } = useTranslation()
  const can = useCan()
  const qc = useQueryClient()
  const options = usePatientOptions(true)
  const ins = patient?.insurances[0]
  const [f, setF] = useState({
    ...(Object.fromEntries(TEXT.map((k) => [k, patient?.[k] ?? ''])) as Record<(typeof TEXT)[number], string>),
    city_id: patient?.city_id ? String(patient.city_id) : '', preferred_locale: patient?.preferred_locale ?? 'fr', whatsapp_opt_in: patient?.whatsapp_opt_in ?? true,
  })
  const [cover, setCover] = useState({ insurer_id: ins ? String(ins.insurer_id) : '', membership_number: ins?.membership_number ?? '', relation: ins?.relation ?? 'self', insured_name: ins?.insured_name ?? '', valid_until: ins?.valid_until ?? '' })
  const m = useMutation({
    mutationFn: () => {
      const { whatsapp_opt_in, ...text } = f
      const nullable = (o: Record<string, string>) => Object.fromEntries(Object.entries(o).map(([k, v]) => [k, v.trim() || null]))
      const json = { ...nullable(text), whatsapp_opt_in, insurance: cover.insurer_id ? { ...nullable(cover), insurer_id: Number(cover.insurer_id) } : null }
      return api<PatientSummary>(patient ? `/patients/${patient.ulid}` : '/patients', { method: patient ? 'PATCH' : 'POST', json })
    },
    onSuccess: (p) => {
      ;['patients', 'patient', 'appointments', 'today'].forEach((k) => qc.invalidateQueries({ queryKey: [k] }))
      onSaved?.(p)
      onClose()
    },
  })
  const err = (k: string) => fieldError(m.error, k)
  const text = (k: keyof typeof f, label: string, extra: React.InputHTMLAttributes<HTMLInputElement> = {}) => (
    <Field label={label} error={err(k)}><input {...extra} className={inputCls} value={String(f[k])} onChange={(e) => setF({ ...f, [k]: e.target.value })} /></Field>
  )
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  const setC = (k: keyof typeof cover) => (e: { target: { value: string } }) => setCover({ ...cover, [k]: e.target.value })

  return (
    <Modal open onClose={onClose} title={patient ? t('patients.edit') : t('common.newPatient')} wide>
      <form className="flex flex-col gap-6" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
        <div className="grid gap-3 sm:grid-cols-2">
          {text('first_name', t('patients.firstName'), { required: true, autoFocus: !patient })}
          {text('last_name', t('patients.lastName'), { required: true })}
          <Field label={t('patients.sex')}>
            <select className={inputCls} value={f.sex} onChange={set('sex')}><option value="">—</option><option value="female">{t('patients.female')}</option><option value="male">{t('patients.male')}</option></select>
          </Field>
          {text('birth_date', t('patients.birthDate'), { type: 'date' })}
          {text('phone', t('patients.phone'), { type: 'tel', dir: 'ltr', placeholder: '06 …' })}
          {text('cin', t('patients.cin'), { dir: 'ltr', placeholder: 'BE123456' })}
        </div>

        <Section title={t('patient.coverage')}>
          <Field label={t('patients.insurer')} error={err('insurance.insurer_id')}>
            <select className={inputCls} value={cover.insurer_id} onChange={setC('insurer_id')}>
              <option value="">{t('patients.noCoverage')}</option>
              {options.data?.insurers.map((i) => <option key={i.id} value={i.id}>{i.name}</option>)}
            </select>
          </Field>
          {cover.insurer_id && (
            <>
              <Field label={t('patients.membership')} error={err('insurance.membership_number')}><input dir="ltr" className={inputCls} value={cover.membership_number} onChange={setC('membership_number')} /></Field>
              <Field label={t('patients.relation')}>
                <select className={inputCls} value={cover.relation} onChange={setC('relation')}>{(['self', 'spouse', 'child'] as const).map((r) => <option key={r} value={r}>{t(`patients.rel.${r}`)}</option>)}</select>
              </Field>
              {cover.relation !== 'self' && <Field label={t('patients.insuredName')} error={err('insurance.insured_name')}><input className={inputCls} value={cover.insured_name} onChange={setC('insured_name')} /></Field>}
              <Field label={t('patients.validUntil')} error={err('insurance.valid_until')}><input type="date" className={inputCls} value={cover.valid_until} onChange={setC('valid_until')} /></Field>
            </>
          )}
        </Section>

        <Section title={t('patients.contact')}>
          {text('email', t('patients.email'), { type: 'email' })}
          {text('phone_secondary', t('patients.phone2'), { type: 'tel', dir: 'ltr' })}
          {text('address', t('patients.address'))}
          <Field label={t('patients.city')} error={err('city_id')}>
            <select className={inputCls} value={f.city_id} onChange={set('city_id')}><option value="">—</option>{options.data?.cities.map((c) => <option key={c.id} value={c.id}>{c.name_fr}</option>)}</select>
          </Field>
          <Field label={t('patients.locale')}>
            <select className={inputCls} value={f.preferred_locale} onChange={set('preferred_locale')}><option value="fr">Français</option><option value="ar">العربية</option></select>
          </Field>
          <label className="flex cursor-pointer items-start gap-3 self-end pb-1 text-sm">
            <input type="checkbox" className="mt-0.5 size-4 accent-[#176B57]" checked={f.whatsapp_opt_in} onChange={(e) => setF({ ...f, whatsapp_opt_in: e.target.checked })} />
            <span><span className="font-medium text-ink">{t('patients.whatsapp')}</span><span className="block text-[13px] text-muted">{t('patients.whatsappHint')}</span></span>
          </label>
        </Section>

        <Section title={t('patients.more')} collapsed={!patient}>
          {text('first_name_ar', t('patients.firstNameAr'), { dir: 'rtl', lang: 'ar' })}
          {text('last_name_ar', t('patients.lastNameAr'), { dir: 'rtl', lang: 'ar' })}
          {can('medical.view') && (
            <Field label={t('patient.bloodGroup')}>
              <select className={inputCls} value={f.blood_group} onChange={set('blood_group')}><option value="">—</option>{['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'].map((g) => <option key={g}>{g}</option>)}</select>
            </Field>
          )}
          {text('profession', t('patients.profession'))}
          {text('referring_doctor', t('patients.referring'))}
          {text('emergency_contact_name', t('patients.emergencyName'))}
          {text('emergency_contact_phone', t('patients.emergencyPhone'), { type: 'tel', dir: 'ltr' })}
          <div className="grid sm:col-span-2">
            <Field label={t('patients.notes')} error={err('notes')}><textarea className={`${inputCls} h-20 py-2`} value={f.notes} onChange={set('notes')} /></Field>
            <p className="mt-1 text-[13px] text-muted">{t('patients.notesHint')}</p>
          </div>
        </Section>

        {formError(m.error) && <p role="alert" className="rounded-lg bg-danger-soft px-3 py-2 text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3">
          <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
          <Button type="submit" variant="primary" disabled={m.isPending}>{t('common.save')}</Button>
        </div>
      </form>
    </Modal>
  )
}

function Section({ title, children, collapsed }: { title: string; children: ReactNode; collapsed?: boolean }) {
  return (
    <details open={!collapsed} className="border-t border-line-soft pt-4">
      <summary className="cursor-pointer font-display text-lg font-bold text-ink">{title}</summary>
      <div className="mt-3 grid gap-3 sm:grid-cols-2">{children}</div>
    </details>
  )
}
