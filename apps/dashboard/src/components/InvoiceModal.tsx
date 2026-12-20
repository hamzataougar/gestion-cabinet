import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Printer, Trash2 } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api, ApiError } from '../lib/api'
import { money } from '../lib/format'
import { PatientPicker, type PickedPatient } from './PatientPicker'
import { usePatientOptions } from './PatientForm'
import { openPdf } from './PrescriptionBuilder'
import { Button, cn, Field, FieldGroup, inputCls, Modal } from './ui'

interface Line { act_id: number | null; label: string; quantity: number; unit_price: number; discount: number }
interface Draft { patient: PickedPatient; appointment: string; insurer_id: number | null; already_invoiced: string | null; items: Line[]; insurers: { id: number; name: string }[] }
interface Act { id: number; code: string; name: string; price: string }
export const METHODS = ['cash', 'card', 'cheque', 'transfer'] as const

/** Facturer et encaisser en une étape (cas habituel à l'accueil). Montants recalculés par le serveur. */
export function InvoiceModal({ open, onClose, appointment, onDone }: { open: boolean; onClose: () => void; appointment?: string; onDone?: (ulid: string) => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const draft = useQuery({ queryKey: ['invoice-draft', appointment], queryFn: () => api<Draft>(`/appointments/${appointment}/invoice-draft`), enabled: open && !!appointment, staleTime: 0 })
  const acts = useQuery({ queryKey: ['invoices', '', 1], queryFn: () => api<{ acts: Act[] }>('/invoices'), enabled: open, select: (d) => d.acts })
  const options = usePatientOptions(open && !appointment)
  const insurers = draft.data?.insurers ?? options.data?.insurers
  const [patient, setPatient] = useState<PickedPatient | null>(null)
  const [lines, setLines] = useState<Line[]>([])
  const [discount, setDiscount] = useState(0)
  const [insurer, setInsurer] = useState<string>('')
  const [pay, setPay] = useState({ now: true, method: 'cash' as string, reference: '' })

  useEffect(() => {
    if (!open) return
    if (draft.data) {
      setPatient(draft.data.patient)
      setLines(draft.data.items)
      setInsurer(draft.data.insurer_id ? String(draft.data.insurer_id) : '')
    } else if (!appointment) {
      setPatient(null)
      setLines([{ act_id: null, label: 'Consultation', quantity: 1, unit_price: 250, discount: 0 }])
    }
    setDiscount(0)
    setPay({ now: true, method: 'cash', reference: '' })
  }, [open, draft.data, appointment])

  const subtotal = lines.reduce((s, l) => s + Math.max(0, l.quantity * l.unit_price - l.discount), 0)
  const total = Math.max(0, subtotal - discount)
  const set = (i: number, p: Partial<Line>) => setLines((xs) => xs.map((x, k) => (k === i ? { ...x, ...p } : x)))

  const save = useMutation({
    mutationFn: () => api<{ ulid: string }>('/invoices', {
      method: 'POST',
      json: {
        patient: patient?.ulid, appointment: appointment ?? null, insurer_id: insurer ? Number(insurer) : null, discount_amount: discount,
        items: lines.filter((l) => l.label.trim()),
        payment: pay.now && total > 0 ? { amount: total, method: pay.method, reference: pay.reference || null } : undefined,
      },
    }),
    onSuccess: (inv) => {
      qc.invalidateQueries({ queryKey: ['invoices'] })
      qc.invalidateQueries({ queryKey: ['today'] })
      qc.invalidateQueries({ queryKey: ['patient'] })
      onDone?.(inv.ulid)
      onClose()
    },
  })

  return (
    <Modal open={open} onClose={onClose} title={t('billing.newInvoice')} wide>
      {draft.data?.already_invoiced && (
        <p className="mb-4 flex items-center justify-between gap-3 rounded-xl bg-cta-soft px-3 py-2 text-sm text-[#8A3D12]">
          {t('billing.alreadyInvoiced')}
          <button className="flex items-center gap-1 font-semibold" onClick={() => openPdf(`/api/invoices/${draft.data!.already_invoiced}/pdf`)}><Printer size={14} />PDF</button>
        </p>
      )}
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); save.mutate() }}>
        {appointment ? <p className="text-lg font-semibold text-ink">{patient?.full_name}</p> : <FieldGroup label={t('agenda.patient')}><PatientPicker value={patient} onChange={setPatient} autoFocus /></FieldGroup>}
        <div className="flex flex-col gap-2">
          {lines.map((l, i) => (
            <div key={i} className="grid grid-cols-[1fr_70px_110px_36px] items-center gap-2">
              <input list="acts" className={inputCls} value={l.label} onChange={(e) => {
                const a = acts.data?.find((x) => x.name === e.target.value)
                set(i, a ? { label: a.name, act_id: a.id, unit_price: Number(a.price) } : { label: e.target.value, act_id: null })
              }} />
              <input type="number" min={1} className={cn(inputCls, 'tabular')} value={l.quantity} onChange={(e) => set(i, { quantity: Number(e.target.value) })} aria-label={t('billing.qty')} />
              <input type="number" min={0} step="0.01" className={cn(inputCls, 'tabular')} value={l.unit_price} onChange={(e) => set(i, { unit_price: Number(e.target.value) })} aria-label={t('billing.unitPrice')} />
              <button type="button" className="rounded-lg p-2 text-muted hover:text-danger" aria-label={t('common.delete')} onClick={() => setLines((xs) => xs.filter((_, k) => k !== i))}><Trash2 size={16} /></button>
            </div>
          ))}
          <datalist id="acts">{acts.data?.map((a) => <option key={a.id} value={a.name}>{money(a.price)}</option>)}</datalist>
          <Button type="button" variant="ghost" className="self-start" onClick={() => setLines((xs) => [...xs, { act_id: null, label: '', quantity: 1, unit_price: 0, discount: 0 }])}><Plus size={16} />{t('billing.addLine')}</Button>
        </div>
        <div className="grid grid-cols-2 gap-3">
          <Field label={t('patients.insurer')}>
            <select className={inputCls} value={insurer} onChange={(e) => setInsurer(e.target.value)}>
              <option value="">—</option>
              {insurers?.map((x) => <option key={x.id} value={x.id}>{x.name}</option>)}
            </select>
          </Field>
          <Field label={t('billing.discount')}><input type="number" min={0} className={cn(inputCls, 'tabular')} value={discount} onChange={(e) => setDiscount(Number(e.target.value))} /></Field>
        </div>
        <div className="rounded-2xl bg-paper p-4">
          <div className="flex items-center justify-between"><span className="text-muted">{t('billing.total')}</span><span className="tabular font-display text-3xl font-bold text-ink">{money(total)}</span></div>
          <label className="mt-3 flex items-center gap-2 font-semibold"><input type="checkbox" className="size-4 accent-[#176B57]" checked={pay.now} onChange={(e) => setPay({ ...pay, now: e.target.checked })} />{t('billing.collectNow')}</label>
          {pay.now && (
            <div className="mt-3 flex flex-wrap gap-2">
              {METHODS.map((m) => (
                <button type="button" key={m} onClick={() => setPay({ ...pay, method: m })} className={cn('rounded-xl border-[1.5px] px-4 py-2 font-semibold', pay.method === m ? 'border-accent bg-accent-soft text-accent' : 'border-line bg-card text-muted')}>{t(`billing.method.${m}`)}</button>
              ))}
              {pay.method !== 'cash' && <input className={cn(inputCls, 'h-10 flex-1')} placeholder={t('billing.reference')} value={pay.reference} onChange={(e) => setPay({ ...pay, reference: e.target.value })} />}
            </div>
          )}
        </div>
        {save.error instanceof ApiError && <p className="text-sm text-danger">{save.error.message}</p>}
        <div className="flex justify-end gap-3">
          <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
          <Button type="submit" variant="primary" disabled={!patient || lines.length === 0 || save.isPending}>{pay.now ? t('billing.invoiceAndCollect') : t('billing.createInvoice')}</Button>
        </div>
      </form>
    </Modal>
  )
}

interface InvoiceDetail {
  ulid: string; number: string; issued_on: string; status: string; subtotal: number; discount_amount: number; total: number; amount_paid: number; balance: number
  insurer: string | null; practitioner: string | null; patient: { ulid: string; full_name: string; file_number: string }
  items: { label: string; quantity: number; unit_price: number; total: number }[]
  payments: { id: number; amount: number; method: string; paid_at: string; reference: string | null }[]
}

/** Fiche facture : lignes, règlements, encaissement du reste, PDF, annulation. */
export function InvoiceSheet({ ulid, onClose, canManage }: { ulid: string | null; onClose: () => void; canManage: boolean }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const q = useQuery({ queryKey: ['invoice', ulid], queryFn: () => api<InvoiceDetail>(`/invoices/${ulid}`), enabled: !!ulid })
  const [p, setP] = useState({ amount: '', method: 'cash', reference: '' })
  useEffect(() => { if (q.data) setP((x) => ({ ...x, amount: String(q.data.balance) })) }, [q.data])
  const refresh = (d: InvoiceDetail) => { qc.setQueryData(['invoice', ulid], d); qc.invalidateQueries({ queryKey: ['invoices'] }); qc.invalidateQueries({ queryKey: ['today'] }) }
  const pay = useMutation({ mutationFn: () => api<InvoiceDetail>(`/invoices/${ulid}/payments`, { method: 'POST', json: { amount: Number(p.amount), method: p.method, reference: p.reference || null } }), onSuccess: refresh })
  const cancel = useMutation({ mutationFn: () => api<InvoiceDetail>(`/invoices/${ulid}/cancel`, { method: 'POST' }), onSuccess: refresh })
  const d = q.data
  const err = (pay.error ?? cancel.error) as ApiError | null

  return (
    <Modal open={!!ulid} onClose={onClose} title={d ? `${t('billing.invoice')} ${d.number}` : t('common.loading')}>
      {d && (
        <div className="flex flex-col gap-4">
          <p className="text-muted">{d.patient.full_name} · {d.patient.file_number}{d.insurer && ` · ${d.insurer}`}</p>
          <div>
            {d.items.map((l, i) => <p key={i} className="flex justify-between border-t border-line-soft py-2 first:border-0"><span>{l.label}{l.quantity !== 1 && ` × ${l.quantity}`}</span><span className="tabular">{money(l.total)}</span></p>)}
            {d.discount_amount > 0 && <p className="flex justify-between py-1 text-muted"><span>{t('billing.discount')}</span><span className="tabular">− {money(d.discount_amount)}</span></p>}
            <p className="flex justify-between border-t border-line pt-2 font-display text-xl font-bold"><span>{t('billing.total')}</span><span className="tabular">{money(d.total)}</span></p>
          </div>
          {d.payments.length > 0 && (
            <div className="rounded-xl bg-paper p-3 text-sm">
              {d.payments.map((x) => <p key={x.id} className="flex justify-between py-0.5"><span>{t(`billing.method.${x.method}`)}{x.reference && ` · ${x.reference}`}</span><span className="tabular font-semibold">{money(x.amount)}</span></p>)}
            </div>
          )}
          {d.balance > 0 && d.status !== 'cancelled' && canManage && (
            <form className="flex flex-wrap items-end gap-2" onSubmit={(e) => { e.preventDefault(); pay.mutate() }}>
              <Field label={t('billing.balance')}><input type="number" step="0.01" min={0.01} max={d.balance} className={cn(inputCls, 'tabular w-32')} value={p.amount} onChange={(e) => setP({ ...p, amount: e.target.value })} /></Field>
              <select className={cn(inputCls)} value={p.method} onChange={(e) => setP({ ...p, method: e.target.value })}>{METHODS.map((m) => <option key={m} value={m}>{t(`billing.method.${m}`)}</option>)}</select>
              <Button type="submit" variant="primary" disabled={pay.isPending}>{t('billing.collect')}</Button>
            </form>
          )}
          {err && <p className="text-sm text-danger">{err.message}</p>}
          <div className="flex flex-wrap justify-between gap-2">
            {canManage && d.amount_paid === 0 && d.status !== 'cancelled' ? <Button variant="ghost" className="text-danger" onClick={() => confirm(t('billing.confirmCancel')) && cancel.mutate()}>{t('billing.cancelInvoice')}</Button> : <span />}
            <div className="flex gap-2">
              <Button onClick={() => openPdf(`/api/invoices/${d.ulid}/pdf`)}><Printer size={16} />PDF</Button>
              <Button variant="dark" onClick={onClose}>{t('common.close')}</Button>
            </div>
          </div>
        </div>
      )}
    </Modal>
  )
}
