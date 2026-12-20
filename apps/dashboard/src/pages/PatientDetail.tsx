import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from '@tanstack/react-router'
import { Archive, ArchiveRestore, ArrowLeft, CalendarPlus, Download, Lock, Pencil, Phone, ScrollText, Stethoscope } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { AppointmentModal } from '../components/AppointmentModal'
import { InvoiceSheet } from '../components/InvoiceModal'
import { PatientFiles } from '../components/PatientFiles'
import { PatientForm } from '../components/PatientForm'
import { useNewConsultation } from '../lib/useConsultation'
import { Avatar, Button, Card, CardTitle, Empty, ErrorBox, Spinner, StatusBadge } from '../components/ui'
import { api, download } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, ltr, money, time, phone } from '../lib/format'
import { formError } from '../lib/settings'
import type { PatientDetail } from '../lib/types'

export function PatientDetailPage() {
  const { t } = useTranslation()
  const can = useCan()
  const { ulid } = useParams({ from: '/app/patients/$ulid' })
  const q = useQuery({ queryKey: ['patient', ulid], queryFn: () => api<PatientDetail>(`/patients/${ulid}`) })
  const [rdv, setRdv] = useState(false)
  const [invoice, setInvoice] = useState<string | null>(null)
  const [editing, setEditing] = useState(false)
  const newConsult = useNewConsultation()
  const qc = useQueryClient()
  const archive = useMutation({
    mutationFn: (on: boolean) => api(`/patients/${ulid}${on ? '' : '/restore'}`, { method: on ? 'DELETE' : 'POST' }),
    onSuccess: () => ['patient', 'patients'].forEach((k) => qc.invalidateQueries({ queryKey: [k] })),
  })
  const exportFile = useMutation({ mutationFn: () => download(`/patients/${ulid}/export`) })

  if (q.isPending) return <Spinner />
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  const p = q.data
  const med = p.medical
  const allergies = med?.histories.filter((h) => h.type === 'allergy') ?? []
  const v = med?.vitals[0]
  const archived = !!p.archived_at

  return (
    <>
      <Link to="/patients" search={{ page: 1 }} className="flex items-center gap-2 text-sm font-semibold text-accent"><ArrowLeft size={16} className="rtl:rotate-180" />{t('patient.back')}</Link>
      <div className="flex flex-wrap items-center gap-5">
        <Avatar name={p.full_name} size={64} color={p.sex === 'female' ? '#3E9B82' : '#176B57'} />
        <div className="min-w-0 flex-1">
          <p className="text-sm font-semibold tracking-[.06em] text-accent uppercase">{p.file_number}</p>
          <h1 className="font-display text-3xl font-bold text-ink">{p.full_name}</h1>
          <p className="text-muted">
            {[p.age != null && t('common.years', { n: p.age }), p.sex && t(`patients.${p.sex}`), p.insurances[0]?.insurer, p.city].filter(Boolean).join(' · ')}
          </p>
        </div>
        <div className="flex flex-wrap gap-3">
          {p.phone && <a href={`tel:${p.phone}`} className="inline-flex h-11 items-center gap-2 rounded-xl border-[1.5px] border-[#D6D1C4] bg-card px-5 font-semibold text-ink"><Phone size={16} /><span dir="ltr">{phone(p.phone)}</span></a>}
          {!archived && can('medical.write') && <Button variant="dark" disabled={newConsult.isPending} onClick={() => newConsult.mutate(p.ulid)}><Stethoscope size={18} />{t('consult.new')}</Button>}
          {!archived && can('appointments.manage') && <Button variant="primary" onClick={() => setRdv(true)}><CalendarPlus size={18} />{t('common.newAppointment')}</Button>}
        </div>
      </div>

      {archived && (
        <div role="status" className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-cta-soft px-4 py-3 text-[#8A3D12]">
          <p>{t('patient.archivedOn', { date: date(p.archived_at) })}</p>
          {can('patients.manage') && <Button disabled={archive.isPending} onClick={() => archive.mutate(false)}><ArchiveRestore size={16} />{t('patient.restore')}</Button>}
        </div>
      )}

      {allergies.length > 0 && (
        <p className="rounded-xl bg-[#5A2A1A] px-4 py-3 font-semibold text-[#FFD9C4]">{t('today.allergy', { list: allergies.map((a) => a.label).join(', ') })}</p>
      )}

      <div className="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div className="flex min-w-0 flex-col gap-5">
          {med ? (
            <>
              {v && (
                <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                  {[
                    [t('patient.weight'), v.weight_kg ? ltr(`${v.weight_kg} kg`) : '—'],
                    [t('patient.bp'), v.systolic ? `${v.systolic}/${v.diastolic}` : '—'],
                    [t('patient.hr'), v.heart_rate ? ltr(`${v.heart_rate} bpm`) : '—'],
                    [t('patient.temp'), v.temperature_c ? ltr(`${v.temperature_c} °C`) : '—'],
                  ].map(([l, val]) => (
                    <div key={l} className="rounded-2xl border-[1.5px] border-line bg-card p-4">
                      <p className="text-[13px] text-muted">{l}</p>
                      <p className="tabular font-display text-2xl font-bold text-ink">{val}</p>
                    </div>
                  ))}
                </div>
              )}
              <Card>
                <CardTitle>{t('patient.consultations')}</CardTitle>
                {med.consultations.length === 0 ? <Empty /> : (
                  <ol className="relative flex flex-col gap-5 border-s-2 border-line-soft ps-5">
                    {med.consultations.map((c) => (
                      <li key={c.ulid} className="relative">
                        <span className="absolute -start-[27px] top-1.5 size-3 rounded-full border-2 border-card bg-accent" />
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <Link to="/consultations/$ulid" params={{ ulid: c.ulid }} className="font-semibold text-ink hover:text-accent">{date(c.started_at)} · {c.reason}</Link>
                          <StatusBadge status={c.status} />
                        </div>
                        <p className="text-sm text-muted">{c.practitioner}</p>
                        {c.diagnosis && <p className="mt-1.5 text-[15px]"><span className="font-semibold">{t('consultations.diagnosis')} :</span> <bdi>{c.diagnosis}</bdi></p>}
                        {c.examination && <p dir="auto" className="text-[15px] text-[#3F4B4B]">{c.examination}</p>}
                        {c.plan && <p dir="auto" className="text-[15px] text-[#3F4B4B]">{c.plan}</p>}
                      </li>
                    ))}
                  </ol>
                )}
              </Card>
              <Card>
                <CardTitle>{t('patient.prescriptions')}</CardTitle>
                {med.prescriptions.length === 0 ? <Empty /> : med.prescriptions.map((r) => (
                  <div key={r.ulid} className="border-t border-line-soft py-3 first:border-0">
                    <p className="mb-1 font-semibold text-ink">{date(r.issued_on)}</p>
                    <ul className="text-[15px]">{r.items.map((i, k) => <li key={k} dir="auto">• <span className="font-medium">{i.label}</span> — {i.dosage}{i.duration_days ? `, ${i.duration_days} j` : ''}</li>)}</ul>
                  </div>
                ))}
              </Card>
            </>
          ) : (
            <Card><p className="flex items-center gap-3 text-muted"><Lock size={18} />{t('patient.medicalHidden')}</p></Card>
          )}
          <PatientFiles patient={p.ulid} files={med?.files} readOnly={archived} />
          <Card>
            <CardTitle>{t('patient.appointments')}</CardTitle>
            {p.appointments.length === 0 ? <Empty /> : p.appointments.map((a) => (
              <div key={a.ulid} className="flex items-center justify-between gap-3 border-t border-line-soft py-2.5 first:border-0">
                <div>
                  <p className="font-medium">{date(a.starts_at, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })} · {time(a.starts_at)}</p>
                  <p className="text-[13px] text-muted">{a.type?.name} · {t(`source.${a.source}`)}</p>
                </div>
                <StatusBadge status={a.status} />
              </div>
            ))}
          </Card>
        </div>

        <div className="flex min-w-0 flex-col gap-5">
          <Card>
            <CardTitle action={!archived && can('patients.manage') && <Button variant="ghost" className="h-9" onClick={() => setEditing(true)}><Pencil size={15} />{t('common.change')}</Button>}>{t('patient.identity')}</CardTitle>
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-[15px]">
              <dt className="text-muted">{t('patients.birthDate')}</dt><dd>{date(p.birth_date)}</dd>
              <dt className="text-muted">{t('patients.phone')}</dt><dd dir="ltr" className="text-start">{phone(p.phone) || '—'}</dd>
              {p.phone_secondary && <><dt className="text-muted">{t('patients.phone2')}</dt><dd dir="ltr" className="text-start">{phone(p.phone_secondary)}</dd></>}
              {p.cin && <><dt className="text-muted">{t('patients.cin')}</dt><dd className="tabular">{p.cin}</dd></>}
              <dt className="text-muted">{t('patients.email')}</dt><dd className="truncate">{p.email ?? '—'}</dd>
              <dt className="text-muted">{t('patients.locale')}</dt><dd>{p.preferred_locale === 'ar' ? 'العربية' : 'Français'}</dd>
              {(p.address || p.city) && <><dt className="text-muted">{t('patients.address')}</dt><dd><bdi>{[p.address, p.city].filter(Boolean).join(', ')}</bdi></dd></>}
              {p.profession && <><dt className="text-muted">{t('patients.profession')}</dt><dd>{p.profession}</dd></>}
              {p.referring_doctor && <><dt className="text-muted">{t('patients.referring')}</dt><dd>{p.referring_doctor}</dd></>}
              {p.emergency_contact_name && <><dt className="text-muted">{t('patients.emergencyName')}</dt><dd>{p.emergency_contact_name} <bdi dir="ltr">{phone(p.emergency_contact_phone)}</bdi></dd></>}
              {p.blood_group && <><dt className="text-muted">{t('patient.bloodGroup')}</dt><dd>{p.blood_group}</dd></>}
            </dl>
            {p.notes && <p className="mt-3 rounded-lg bg-paper px-3 py-2 text-[14px] whitespace-pre-line">{p.notes}</p>}
            {!p.whatsapp_opt_in && <p className="mt-3 text-sm font-semibold text-danger">{t('patient.optOut')}</p>}
          </Card>
          <Card>
            <CardTitle>{t('patient.coverage')}</CardTitle>
            {p.insurances.length === 0 ? <p className="text-muted">{t('patient.none')}</p> : p.insurances.map((i) => (
              <div key={i.code}>
                <p className="flex justify-between gap-3"><span className="font-semibold">{i.insurer}</span><span className="tabular text-muted">{i.membership_number}</span></p>
                {(i.insured_name || i.valid_until) && <p className="text-[13px] text-muted">{[i.relation && i.relation !== 'self' && `${t('patients.relation')} : ${i.insured_name ?? t(`patients.rel.${i.relation}`)}`, i.valid_until && `${t('patients.validUntil')} ${date(i.valid_until)}`].filter(Boolean).join(' · ')}</p>}
              </div>
            ))}
          </Card>
          {med && (
            <>
              <Card>
                <CardTitle>{t('patient.history')}</CardTitle>
                {med.histories.length === 0 ? <p className="text-muted">{t('patient.none')}</p> : (
                  <ul className="flex flex-col gap-2">
                    {med.histories.map((h, i) => (
                      <li key={i} className="flex items-start justify-between gap-2">
                        <span>{h.label}</span>
                        <span className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ${h.type === 'allergy' ? 'bg-danger-soft text-danger' : 'bg-line-soft text-muted'}`}>{t(`patient.hist.${h.type}`)}</span>
                      </li>
                    ))}
                  </ul>
                )}
              </Card>
              <Card>
                <CardTitle>{t('patient.treatments')}</CardTitle>
                {med.treatments.length === 0 ? <p className="text-muted">{t('patient.none')}</p> : med.treatments.map((tr, i) => <p key={i}><span className="font-medium">{tr.label}</span> <span className="text-muted">{tr.dosage}</span></p>)}
              </Card>
            </>
          )}
          {p.invoices && (
            <Card>
              <CardTitle>{t('patient.invoices')}</CardTitle>
              {p.invoices.length === 0 ? <p className="text-muted">{t('common.empty')}</p> : p.invoices.map((i) => (
                <div key={i.ulid} role="button" tabIndex={0} onClick={() => setInvoice(i.ulid)} onKeyDown={(e) => e.key === 'Enter' && setInvoice(i.ulid)} className="-mx-2 flex cursor-pointer items-center justify-between gap-2 rounded-lg border-t border-line-soft px-2 py-2 first:border-0 hover:bg-paper">
                  <div><p className="tabular text-sm font-semibold">{i.number}</p><p className="text-[13px] text-muted">{date(i.issued_on)}</p></div>
                  <div className="text-end"><p className="tabular font-semibold">{money(i.total)}</p><StatusBadge status={i.status} /></div>
                </div>
              ))}
            </Card>
          )}
          {(can('patients.manage') || can('settings.manage')) && (
            <Card>
              <CardTitle>{t('patient.manage')}</CardTitle>
              <div className="flex flex-col items-start gap-2.5 font-semibold text-accent">
                {can('settings.manage') && <Link to="/journal" search={{ patient: p.ulid }} className="flex items-center gap-2 hover:underline"><ScrollText size={16} />{t('patient.journal')}</Link>}
                {can('settings.manage') && <button className="flex items-center gap-2 hover:underline disabled:opacity-60" disabled={exportFile.isPending} onClick={() => exportFile.mutate()}><Download size={16} />{t('patient.export')}</button>}
                {!archived && can('patients.manage') && <button className="flex items-center gap-2 text-danger hover:underline" disabled={archive.isPending} onClick={() => confirm(t('patient.archiveConfirm')) && archive.mutate(true)}><Archive size={16} />{t('patient.archive')}</button>}
              </div>
              {(archive.error ?? exportFile.error) && <p role="alert" className="mt-2 text-sm text-danger">{formError(archive.error ?? exportFile.error)}</p>}
            </Card>
          )}
        </div>
      </div>
      {editing && <PatientForm patient={p} onClose={() => setEditing(false)} />}
      <InvoiceSheet ulid={invoice} onClose={() => setInvoice(null)} canManage={can('billing.manage')} />
      <AppointmentModal open={rdv} onClose={() => setRdv(false)} defaultPatient={{ ulid: p.ulid, full_name: p.full_name }} />
    </>
  )
}
