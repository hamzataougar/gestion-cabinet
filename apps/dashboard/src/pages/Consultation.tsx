import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from '@tanstack/react-router'
import { Check, FileSignature, FileText, Lock, Pill, Plus, Printer, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { DocumentModal } from '../components/DocumentModal'
import { InvoiceModal } from '../components/InvoiceModal'
import { openPdf, PrescriptionBuilder, SendRxButton } from '../components/PrescriptionBuilder'
import { Button, Card, CardTitle, cn, ErrorBox, inputCls, Spinner, StatusBadge } from '../components/ui'
import { api, ApiError } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, time } from '../lib/format'
import type { PatientSummary } from '../lib/types'

type Vitals = { weight_kg: number | null; height_cm: number | null; systolic: number | null; diastolic: number | null; heart_rate: number | null; temperature_c: number | null; spo2: number | null; glycemia_g_l: number | null }
interface ConsultationData {
  ulid: string; status: 'draft' | 'signed'; started_at: string; signed_at: string | null
  reason: string | null; history: string | null; examination: string | null; diagnosis: string | null; plan: string | null; private_note: string | null
  practitioner: { ulid: string; name: string }
  appointment: { ulid: string; type: string | null } | null
  vitals: Vitals | null
  patient: PatientSummary & {
    insurer: string | null
    histories: { id: number; type: string; label: string; severity: string | null }[]
    treatments: { id: number; label: string; dosage: string | null; is_external: boolean }[]
    previous: { ulid: string; started_at: string; reason: string | null; diagnosis: string | null; plan: string | null }[]
  }
  prescriptions: { ulid: string; issued_on: string; status: string; items: { label: string; dosage: string | null; duration_days: number | null }[] }[]
  documents: { ulid: string; type: string; issued_on: string }[]
}
type TextField = 'reason' | 'history' | 'examination' | 'diagnosis' | 'plan' | 'private_note'
const VITALS: { k: keyof Vitals; unit: string; step?: string }[] = [
  { k: 'weight_kg', unit: 'kg', step: '0.1' }, { k: 'height_cm', unit: 'cm' }, { k: 'systolic', unit: 'mmHg' }, { k: 'diastolic', unit: 'mmHg' },
  { k: 'heart_rate', unit: 'bpm' }, { k: 'temperature_c', unit: '°C', step: '0.1' }, { k: 'spo2', unit: '%' }, { k: 'glycemia_g_l', unit: 'g/L', step: '0.01' },
]

export function ConsultationPage() {
  const { t } = useTranslation()
  const can = useCan()
  const qc = useQueryClient()
  const { ulid } = useParams({ from: '/app/consultations/$ulid' })
  const q = useQuery({ queryKey: ['consultation', ulid], queryFn: () => api<ConsultationData>(`/consultations/${ulid}`) })
  const [form, setForm] = useState<Record<TextField, string>>({ reason: '', history: '', examination: '', diagnosis: '', plan: '', private_note: '' })
  const [vitals, setVitals] = useState<Record<string, string>>({})
  const [dirty, setDirty] = useState(false)
  const [rx, setRx] = useState(false)
  const [doc, setDoc] = useState(false)
  const [bill, setBill] = useState(false)
  const loaded = useRef<string | null>(null)

  useEffect(() => {
    if (q.data && loaded.current !== q.data.ulid) {
      loaded.current = q.data.ulid
      const d = q.data
      setForm({ reason: d.reason ?? '', history: d.history ?? '', examination: d.examination ?? '', diagnosis: d.diagnosis ?? '', plan: d.plan ?? '', private_note: d.private_note ?? '' })
      setVitals(Object.fromEntries(VITALS.map(({ k }) => [k, d.vitals?.[k] != null ? String(d.vitals[k]) : ''])))
    }
  }, [q.data])

  const save = useMutation({
    mutationFn: () => api<ConsultationData>(`/consultations/${ulid}`, {
      method: 'PATCH',
      json: { ...Object.fromEntries(Object.entries(form).map(([k, v]) => [k, v || null])), vitals: Object.fromEntries(Object.entries(vitals).map(([k, v]) => [k, v === '' ? null : Number(v)])) },
    }),
    onSuccess: () => setDirty(false),
  })
  // Sauvegarde automatique 1,2 s après la dernière frappe.
  useEffect(() => {
    if (!dirty) return
    const id = setTimeout(() => save.mutate(), 1200)
    return () => clearTimeout(id)
  }, [form, vitals, dirty]) // eslint-disable-line react-hooks/exhaustive-deps

  const sign = useMutation({
    mutationFn: async () => {
      if (dirty) await save.mutateAsync()
      return api<ConsultationData>(`/consultations/${ulid}/sign`, { method: 'POST' })
    },
    onSuccess: (d) => {
      qc.setQueryData(['consultation', ulid], d)
      qc.invalidateQueries({ queryKey: ['today'] })
      qc.invalidateQueries({ queryKey: ['appointments'] })
    },
  })

  if (q.isPending) return <Spinner />
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  const d = q.data
  const p = d.patient
  const signed = d.status === 'signed'
  const allergies = p.histories.filter((h) => h.type === 'allergy')
  const setF = (k: TextField) => (e: { target: { value: string } }) => { setForm((f) => ({ ...f, [k]: e.target.value })); setDirty(true) }
  const bmi = Number(vitals.weight_kg) > 0 && Number(vitals.height_cm) > 0 ? (Number(vitals.weight_kg) / (Number(vitals.height_cm) / 100) ** 2).toFixed(1) : null

  return (
    <>
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <p className="text-sm font-semibold tracking-[.06em] text-accent uppercase">{t('consult.title')} · {date(d.started_at, { weekday: 'long', day: 'numeric', month: 'long' })} {time(d.started_at)}</p>
          <h1 className="font-display text-3xl font-bold text-ink"><Link to="/patients/$ulid" params={{ ulid: p.ulid }} className="hover:text-accent">{p.full_name}</Link></h1>
          <p className="text-muted">{[p.age != null && t('common.years', { n: p.age }), p.sex && t(`patients.${p.sex}`), p.insurer, p.file_number].filter(Boolean).join(' · ')}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <span className="text-sm text-muted" aria-live="polite">
            {signed ? <span className="flex items-center gap-1"><Lock size={14} />{t('consult.signedAt', { time: time(d.signed_at) })}</span> : save.isPending ? t('consult.saving') : dirty ? t('consult.unsaved') : save.isSuccess ? <span className="flex items-center gap-1 text-accent"><Check size={14} />{t('consult.saved')}</span> : null}
          </span>
          {can('prescriptions.write') && <Button onClick={() => setRx(true)}><Pill size={18} />{t('nav.prescriptions')}</Button>}
          {can('prescriptions.write') && <Button onClick={() => setDoc(true)}><FileText size={18} />{t('consult.certificate')}</Button>}
          {can('billing.manage') && d.appointment && <Button onClick={() => setBill(true)}>{t('billing.collect')}</Button>}
          {!signed && <Button variant="dark" disabled={sign.isPending} onClick={() => sign.mutate()}><FileSignature size={18} />{t('consult.sign')}</Button>}
          {signed && <StatusBadge status="signed" />}
        </div>
      </div>
      {sign.error instanceof ApiError && <p className="text-danger">{sign.error.message}</p>}
      {allergies.length > 0 && <p className="rounded-xl bg-[#5A2A1A] px-4 py-3 font-semibold text-[#FFD9C4]">{t('today.allergy', { list: allergies.map((a) => a.label).join(', ') })}</p>}

      <div className="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div className="flex min-w-0 flex-col gap-5">
          <Card>
            <CardTitle action={bmi && <span className="text-sm text-muted">IMC <b className="text-ink">{bmi}</b></span>}>{t('patient.vitals')}</CardTitle>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
              {VITALS.map(({ k, unit, step }) => (
                <label key={k} className="flex flex-col gap-1 text-[13px] text-muted">
                  {t(`vitals.${k}`)}
                  <span className="relative">
                    <input type="number" inputMode="decimal" step={step ?? '1'} disabled={signed} className={cn(inputCls, 'tabular w-full pe-12 font-semibold text-ink')} value={vitals[k] ?? ''} onChange={(e) => { setVitals((v) => ({ ...v, [k]: e.target.value })); setDirty(true) }} />
                    <span className="pointer-events-none absolute end-3 top-1/2 -translate-y-1/2 text-xs">{unit}</span>
                  </span>
                </label>
              ))}
            </div>
          </Card>
          <Card>
            <div className="flex flex-col gap-4">
              <label className="flex flex-col gap-1.5 text-sm font-semibold text-ink">{t('consultations.reason')}
                <input disabled={signed} className={inputCls} value={form.reason} onChange={setF('reason')} />
              </label>
              {(['history', 'examination', 'diagnosis', 'plan'] as const).map((k) => (
                <label key={k} className="flex flex-col gap-1.5 text-sm font-semibold text-ink">{t(`consult.${k}`)}
                  <textarea disabled={signed} rows={k === 'diagnosis' ? 2 : 4} className={cn(inputCls, 'h-auto py-2.5 leading-relaxed font-normal')} value={form[k]} onChange={setF(k)} placeholder={t(`consult.${k}Hint`)} />
                </label>
              ))}
              <label className="flex flex-col gap-1.5 text-sm font-semibold text-ink">
                <span className="flex items-center gap-1.5"><Lock size={14} />{t('consult.private_note')}</span>
                <textarea disabled={signed} rows={2} className={cn(inputCls, 'h-auto bg-cta-soft/50 py-2.5 font-normal')} value={form.private_note} onChange={setF('private_note')} />
              </label>
            </div>
          </Card>
          {(d.prescriptions.length > 0 || d.documents.length > 0) && (
            <Card>
              <CardTitle>{t('consult.issued')}</CardTitle>
              {d.prescriptions.map((r) => (
                <div key={r.ulid} className="flex items-start justify-between gap-3 border-t border-line-soft py-3 first:border-0">
                  <div>
                    <p className="font-semibold">{t('consult.rx')} · {date(r.issued_on)}</p>
                    <ul className="text-sm text-[#3F4B4B]">{r.items.map((i, k) => <li key={k}>• {i.label} — {i.dosage}</li>)}</ul>
                  </div>
                  <div className="flex items-start gap-2">
                    <SendRxButton ulid={r.ulid} />
                    <Button className="h-9 px-3" onClick={() => openPdf(`/api/prescriptions/${r.ulid}/pdf`)}><Printer size={16} /></Button>
                  </div>
                </div>
              ))}
              {d.documents.map((x) => (
                <div key={x.ulid} className="flex items-center justify-between gap-3 border-t border-line-soft py-3 first:border-0">
                  <p className="font-semibold">{t(`doc.types.${x.type}`)} · {date(x.issued_on)}</p>
                  <Button className="h-9 px-3" onClick={() => openPdf(`/api/documents/${x.ulid}/pdf`)}><Printer size={16} /></Button>
                </div>
              ))}
            </Card>
          )}
        </div>
        <div className="flex min-w-0 flex-col gap-5">
          <HistoryCard patient={p.ulid} items={p.histories} consultation={ulid} />
          <TreatmentCard patient={p.ulid} items={p.treatments} consultation={ulid} />
          <Card>
            <CardTitle>{t('consult.previous')}</CardTitle>
            {p.previous.length === 0 ? <p className="text-muted">{t('consult.firstVisit')}</p> : p.previous.map((c) => (
              <details key={c.ulid} className="border-t border-line-soft py-2.5 first:border-0">
                <summary className="cursor-pointer"><span className="font-semibold">{date(c.started_at)}</span> · {c.reason}</summary>
                {c.diagnosis && <p className="mt-1 text-sm"><b>{t('consultations.diagnosis')} :</b> {c.diagnosis}</p>}
                {c.plan && <p className="text-sm text-[#3F4B4B]">{c.plan}</p>}
              </details>
            ))}
          </Card>
        </div>
      </div>
      <PrescriptionBuilder open={rx} onClose={() => setRx(false)} patient={{ ulid: p.ulid, full_name: p.full_name }} consultation={ulid} allergies={allergies.map((a) => a.label)} />
      <DocumentModal open={doc} onClose={() => setDoc(false)} patient={p} consultation={ulid} practitioner={d.practitioner.name}
        diagnosis={form.diagnosis} drugs={d.prescriptions.filter((r) => r.status !== 'cancelled').flatMap((r) => r.items.map((i) => [i.label, i.dosage, i.duration_days && `${i.duration_days} jours`].filter(Boolean).join(', ')))} />
      {d.appointment && <InvoiceModal open={bill} onClose={() => setBill(false)} appointment={d.appointment.ulid} />}
    </>
  )
}

function HistoryCard({ patient, items, consultation }: { patient: string; items: ConsultationData['patient']['histories']; consultation: string }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [adding, setAdding] = useState(false)
  const [f, setF] = useState({ type: 'medical', label: '', severity: '' })
  const refresh = () => qc.invalidateQueries({ queryKey: ['consultation', consultation] })
  const add = useMutation({
    mutationFn: () => api(`/patients/${patient}/histories`, { method: 'POST', json: { type: f.type, label: f.label, severity: f.type === 'allergy' && f.severity ? f.severity : null } }),
    onSuccess: () => { setF({ type: 'medical', label: '', severity: '' }); setAdding(false); refresh() },
  })
  const remove = useMutation({ mutationFn: (id: number) => api(`/patients/${patient}/histories/${id}`, { method: 'DELETE' }), onSuccess: refresh })
  return (
    <Card>
      <CardTitle action={<Button variant="ghost" className="h-8" onClick={() => setAdding((a) => !a)}><Plus size={16} /></Button>}>{t('patient.history')}</CardTitle>
      {adding && (
        <form className="mb-3 flex flex-col gap-2 rounded-xl bg-paper p-3" onSubmit={(e) => { e.preventDefault(); add.mutate() }}>
          <select className={inputCls} value={f.type} onChange={(e) => setF({ ...f, type: e.target.value })}>
            {['medical', 'surgical', 'family', 'allergy', 'gyneco_obstetric', 'lifestyle'].map((x) => <option key={x} value={x}>{t(`patient.hist.${x}`)}</option>)}
          </select>
          <input autoFocus required className={inputCls} placeholder={t('consult.historyLabel')} value={f.label} onChange={(e) => setF({ ...f, label: e.target.value })} />
          {f.type === 'allergy' && (
            <select className={inputCls} value={f.severity} onChange={(e) => setF({ ...f, severity: e.target.value })}>
              <option value="">{t('consult.severity')}</option><option value="mild">{t('consult.sev.mild')}</option><option value="moderate">{t('consult.sev.moderate')}</option><option value="severe">{t('consult.sev.severe')}</option>
            </select>
          )}
          <Button type="submit" variant="dark" className="h-9" disabled={add.isPending}>{t('common.add')}</Button>
        </form>
      )}
      {items.length === 0 ? <p className="text-muted">{t('patient.none')}</p> : (
        <ul className="flex flex-col gap-1.5">
          {items.map((h) => (
            <li key={h.id} className="group flex items-center justify-between gap-2">
              <span>{h.label}</span>
              <span className="flex items-center gap-1.5">
                <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${h.type === 'allergy' ? 'bg-danger-soft text-danger' : 'bg-line-soft text-muted'}`}>{t(`patient.hist.${h.type}`)}</span>
                <button aria-label={t('common.delete')} className="text-muted opacity-0 group-hover:opacity-100 focus:opacity-100 hover:text-danger" onClick={() => remove.mutate(h.id)}><X size={14} /></button>
              </span>
            </li>
          ))}
        </ul>
      )}
    </Card>
  )
}

function TreatmentCard({ patient, items, consultation }: { patient: string; items: ConsultationData['patient']['treatments']; consultation: string }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [f, setF] = useState({ label: '', dosage: '' })
  const refresh = () => qc.invalidateQueries({ queryKey: ['consultation', consultation] })
  const add = useMutation({ mutationFn: () => api(`/patients/${patient}/treatments`, { method: 'POST', json: f }), onSuccess: () => { setF({ label: '', dosage: '' }); refresh() } })
  const stop = useMutation({ mutationFn: (id: number) => api(`/patients/${patient}/treatments/${id}`, { method: 'DELETE' }), onSuccess: refresh })
  return (
    <Card>
      <CardTitle>{t('patient.treatments')}</CardTitle>
      {items.map((x) => (
        <p key={x.id} className="group flex items-center justify-between gap-2 py-1">
          <span><b className="font-semibold">{x.label}</b> <span className="text-muted">{x.dosage}</span></span>
          <button className="text-xs font-semibold text-muted opacity-0 group-hover:opacity-100 focus:opacity-100 hover:text-danger" onClick={() => stop.mutate(x.id)}>{t('consult.stop')}</button>
        </p>
      ))}
      <form className="mt-2 flex gap-2" onSubmit={(e) => { e.preventDefault(); if (f.label) add.mutate() }}>
        <input className={cn(inputCls, 'h-9 min-w-0 flex-1 text-sm')} placeholder={t('consult.treatment')} value={f.label} onChange={(e) => setF({ ...f, label: e.target.value })} />
        <input className={cn(inputCls, 'h-9 w-28 text-sm')} placeholder={t('rx.dosage')} value={f.dosage} onChange={(e) => setF({ ...f, dosage: e.target.value })} />
        <Button type="submit" className="h-9 px-3" aria-label={t('common.add')}><Plus size={16} /></Button>
      </form>
    </Card>
  )
}
