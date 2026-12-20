import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Pencil, Plus, Printer, Search, Trash2 } from 'lucide-react'
import { openPdf, PrescriptionBuilder, SendRxButton, TemplateEditor, type Template } from '../components/PrescriptionBuilder'
import { useCan } from '../lib/auth'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button, Card, CardTitle, ErrorBox, PageHeader, Pager, Spinner, StatusBadge, Table, Td } from '../components/ui'
import { api, qs } from '../lib/api'
import { date, num, time } from '../lib/format'
import type { Consultation, Paginated, Prescription } from '../lib/types'

export function ConsultationsPage() {
  const { t } = useTranslation()
  const [page, setPage] = useState(1)
  const q = useQuery({ queryKey: ['consultations', page], queryFn: () => api<Paginated<Consultation>>(`/consultations${qs({ page })}`), placeholderData: keepPreviousData })
  return (
    <>
      <PageHeader eyebrow={q.data ? `${num(q.data.meta.total)}` : ' '} title={t('consultations.title')} />
      <Card>
        {q.isError ? <ErrorBox error={q.error} /> : q.isPending ? <Spinner /> : (
          <>
            <Table head={[t('agenda.date'), t('agenda.patient'), t('consultations.reason'), t('consultations.diagnosis'), t('consultations.practitioner'), '']}>
              {q.data.data.map((c) => (
                <tr key={c.ulid} className="hover:bg-paper">
                  <Td className="tabular whitespace-nowrap">{date(c.started_at)} <span className="text-muted">{time(c.started_at)}</span></Td>
                  <Td><Link to="/patients/$ulid" params={{ ulid: c.patient.ulid }} className="font-semibold hover:text-accent">{c.patient.full_name}</Link></Td>
                  <Td><Link to="/consultations/$ulid" params={{ ulid: c.ulid }} className="hover:text-accent">{c.reason ?? '—'}</Link></Td>
                  <Td className="text-[#3F4B4B]">{c.diagnosis}</Td>
                  <Td className="text-muted">{c.practitioner}</Td>
                  <Td><StatusBadge status={c.status} /></Td>
                </tr>
              ))}
            </Table>
            <Pager page={q.data.meta.page} last={q.data.meta.last_page} onChange={setPage} />
          </>
        )}
      </Card>
    </>
  )
}

interface Drug { id: number; name: string; dci: string | null; dosage: string | null; form: string | null }

export function PrescriptionsPage() {
  const { t } = useTranslation()
  const [page, setPage] = useState(1)
  const [term, setTerm] = useState('')
  const q = useQuery({ queryKey: ['prescriptions', page], queryFn: () => api<Paginated<Prescription> & { templates: Template[] }>(`/prescriptions${qs({ page })}`), placeholderData: keepPreviousData })
  const can = useCan()
  const [creating, setCreating] = useState(false)
  const [tpl, setTpl] = useState<Template | 'new' | null>(null)
  const qc = useQueryClient()
  const removeTpl = useMutation({ mutationFn: (id: number) => api(`/prescription-templates/${id}`, { method: 'DELETE' }), onSuccess: () => qc.invalidateQueries({ queryKey: ['prescriptions'] }) })
  const drugs = useQuery({ queryKey: ['drugs', term], queryFn: () => api<Drug[]>(`/drugs${qs({ q: term })}`), enabled: term.length >= 2 })

  return (
    <>
      <PageHeader eyebrow={q.data ? `${num(q.data.meta.total)}` : ' '} title={t('prescriptions.title')} actions={can('prescriptions.write') && <Button variant="primary" onClick={() => setCreating(true)}><Plus size={18} />{t('common.newPrescription')}</Button>} />
      <div className="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <Card className="min-w-0">
          {q.isError ? <ErrorBox error={q.error} /> : q.isPending ? <Spinner /> : (
            <>
              <ul>
                {q.data.data.map((r) => (
                  <li key={r.ulid} className="flex flex-col justify-between gap-x-4 gap-y-2 border-t border-line-soft py-3.5 first:border-0 sm:flex-row sm:items-start">
                    <div className="min-w-0">
                      <p><Link to="/patients/$ulid" params={{ ulid: r.patient.ulid }} className="font-semibold hover:text-accent">{r.patient.full_name}</Link> <span className="text-sm text-muted">· {date(r.issued_on)} · {r.practitioner}</span></p>
                      <ul className="mt-1 text-[15px] text-[#3F4B4B]">{r.items.map((i, k) => <li key={k} dir="auto">• <span className="font-medium text-text">{i.label}</span> — {i.dosage}{i.duration_days ? `, ${i.duration_days} j` : ''}</li>)}</ul>
                    </div>
                    <div className="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-1.5 sm:flex-col sm:items-end">
                      <StatusBadge status={r.status} />
                      <span className="tabular text-xs text-muted" title={t('prescriptions.code')}>#{r.verification_code}</span>
                      {r.status !== 'cancelled' && <button className="flex items-center gap-1 text-sm font-semibold text-accent" onClick={() => openPdf(`/api/prescriptions/${r.ulid}/pdf`)}><Printer size={14} />{t('rx.print')}</button>}
                      {r.status !== 'cancelled' && can('prescriptions.write') && <SendRxButton ulid={r.ulid} compact />}
                    </div>
                  </li>
                ))}
              </ul>
              <Pager page={q.data.meta.page} last={q.data.meta.last_page} onChange={setPage} />
            </>
          )}
        </Card>
        <div className="flex min-w-0 flex-col gap-5">
          <Card>
            <CardTitle>{t('prescriptions.drugs')}</CardTitle>
            <label className="mb-3 flex h-11 items-center gap-2 rounded-xl border-[1.5px] border-line px-3 focus-within:border-accent">
              <Search size={16} className="text-muted" />
              <input className="min-w-0 flex-1 bg-transparent outline-none" value={term} onChange={(e) => setTerm(e.target.value)} placeholder={t('prescriptions.drugSearch')} />
            </label>
            {drugs.data?.map((d) => (
              <div key={d.id} className="border-t border-line-soft py-2 first:border-0">
                <p className="font-medium">{d.name}</p>
                <p className="text-[13px] text-muted">{[d.dci, d.form].filter(Boolean).join(' · ')}</p>
              </div>
            ))}
          </Card>
          <Card>
            <CardTitle action={can('prescriptions.write') && <Button variant="ghost" className="h-9" onClick={() => setTpl('new')}><Plus size={16} />{t('common.add')}</Button>}>{t('prescriptions.templates')}</CardTitle>
            {q.data?.templates.length === 0 && <p className="text-sm text-muted">{t('rx.noTemplate')}</p>}
            {q.data?.templates.map((tp) => (
              <details key={tp.id} className="border-t border-line-soft py-2.5 first:border-0">
                <summary className="cursor-pointer font-semibold text-ink">{tp.name} <span className="text-sm font-normal text-muted">· {tp.items.length}</span></summary>
                <ul className="mt-1.5 text-sm text-[#3F4B4B]">{tp.items.map((i, k) => <li key={k}>• {i.drug_label}{i.dosage && ` — ${i.dosage}`}</li>)}</ul>
                {can('prescriptions.write') && (
                  <div className="mt-2 flex gap-4 text-sm font-semibold">
                    <button className="flex items-center gap-1 text-accent" onClick={() => setTpl(tp)}><Pencil size={14} />{t('common.change')}</button>
                    <button className="flex items-center gap-1 text-danger" disabled={removeTpl.isPending} onClick={() => confirm(t('rx.deleteTemplate', { name: tp.name })) && removeTpl.mutate(tp.id)}><Trash2 size={14} />{t('common.delete')}</button>
                  </div>
                )}
              </details>
            ))}
          </Card>
        </div>
      </div>
      {tpl && <TemplateEditor template={tpl === 'new' ? undefined : tpl} onClose={() => setTpl(null)} />}
      <PrescriptionBuilder open={creating} onClose={() => setCreating(false)} />
    </>
  )
}
