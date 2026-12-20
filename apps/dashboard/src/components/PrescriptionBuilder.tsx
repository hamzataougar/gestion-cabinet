import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookmarkPlus, GripVertical, Plus, Printer, Trash2, MessageCircle } from 'lucide-react'
import { useEffect, useRef, useState, type Dispatch, type SetStateAction } from 'react'
import { useTranslation } from 'react-i18next'
import { api, ApiError, fileUrl, qs } from '../lib/api'
import { useMe } from '../lib/auth'
import { drugLabel } from '../lib/format'
import { fieldError, formError } from '../lib/settings'
import { PatientPicker, type PickedPatient } from './PatientPicker'
import { Button, Field, FieldGroup, inputCls, Modal } from './ui'

interface Drug { id: number; name: string; dci: string | null; dosage: string | null; form: string | null; presentation?: string | null }
export interface Template { id: number; name: string; items: { drug_id?: number | null; drug_label: string; dosage: string | null; duration_days: number | null; quantity?: string | null; instructions?: string | null; is_substitutable?: boolean }[] }
export interface RxItem { drug_id: number | null; label: string; dosage: string; duration_days: string; quantity: string; instructions: string; is_substitutable: boolean }

const DOSAGES = ['1 comprimé matin et soir', '1 comprimé 3 fois par jour', '1 comprimé le soir', '1 sachet 3 fois par jour', '1 cuillère-mesure 3 fois par jour', '2 bouffées si besoin', '1 application matin et soir']
const empty = (): RxItem => ({ drug_id: null, label: '', dosage: '', duration_days: '', quantity: '', instructions: '', is_substitutable: true })

export const openPdf = (url: string) => window.open(fileUrl(url), '_blank', 'noopener')

const fromTemplate = (i: Template['items'][number]): RxItem => ({ drug_id: i.drug_id ?? null, label: i.drug_label, dosage: i.dosage ?? '', duration_days: i.duration_days ? String(i.duration_days) : '', quantity: i.quantity ?? '', instructions: i.instructions ?? '', is_substitutable: i.is_substitutable ?? true })
const toJson = (i: RxItem) => ({ drug_id: i.drug_id, dosage: i.dosage || null, duration_days: i.duration_days ? Number(i.duration_days) : null, quantity: i.quantity || null, instructions: i.instructions || null, is_substitutable: i.is_substitutable })

/**
 * Fenêtre ouverte pendant le clic (sinon le navigateur bloque la fenêtre surgissante),
 * puis dirigée vers le PDF quand le serveur a répondu.
 */
export function pdfWindow() {
  const w = window.open('', '_blank')
  w?.document.write('<p style="font-family:sans-serif;padding:2rem;color:#5B6B6B">Préparation du document…</p>')
  return { go: (url: string) => { if (w) w.location.href = fileUrl(url); else openPdf(url) }, close: () => w?.close() }
}

/** Saisie rapide d'un médicament : recherche dans la base, ou texte libre. */
function DrugInput({ value, onPick, onText }: { value: string; onPick: (d: Drug) => void; onText: (s: string) => void }) {
  const [open, setOpen] = useState(false)
  const q = useQuery({ queryKey: ['drugs', value], queryFn: () => api<Drug[]>(`/drugs${qs({ q: value })}`), enabled: open && value.length >= 2 })
  return (
    <div className="relative flex-1">
      <input className={`${inputCls} w-full font-semibold`} value={value} placeholder="Médicament (nom ou DCI)" onFocus={() => setOpen(true)} onBlur={() => setTimeout(() => setOpen(false), 150)} onChange={(e) => onText(e.target.value)} />
      {open && q.data && q.data.length > 0 && (
        <ul className="absolute inset-x-0 top-12 z-30 max-h-56 overflow-y-auto rounded-xl border border-line bg-card shadow-lg">
          {q.data.map((d) => (
            <li key={d.id}><button type="button" className="w-full px-3 py-2 text-start hover:bg-paper" onMouseDown={() => onPick(d)}>
              <span className="font-medium">{d.name}{d.dosage && !d.name.includes(d.dosage) && <> {d.dosage}</>}</span>
              <span className="block text-[13px] text-muted">{[d.dci, d.form, d.presentation].filter(Boolean).join(' · ')}</span>
            </button></li>
          ))}
        </ul>
      )}
    </div>
  )
}

/** Lignes de médicaments, communes à l'ordonnance et aux modèles. */
function RxRows({ items, setItems }: { items: RxItem[]; setItems: Dispatch<SetStateAction<RxItem[]>> }) {
  const { t } = useTranslation()
  const set = (i: number, patch: Partial<RxItem>) => setItems((xs) => xs.map((x, k) => (k === i ? { ...x, ...patch } : x)))
  return (
    <>
        <datalist id="rx-dosages">{DOSAGES.map((d) => <option key={d} value={d} />)}</datalist>
        <div className="flex flex-col gap-3">
          {items.map((it, i) => (
            <div key={i} className="rounded-2xl border border-line-soft bg-paper/60 p-3">
              <div className="flex items-center gap-2">
                <GripVertical size={16} className="shrink-0 text-muted" aria-hidden />
                <span className="w-5 shrink-0 font-display font-bold text-ink">{i + 1}.</span>
                <DrugInput value={it.label} onText={(s) => set(i, { label: s, drug_id: null })} onPick={(d) => set(i, { label: drugLabel(d.name, d.dosage), drug_id: d.id })} />
                <button type="button" aria-label={t('common.delete')} className="rounded-lg p-2 text-muted hover:bg-danger-soft hover:text-danger" onClick={() => setItems((xs) => (xs.length > 1 ? xs.filter((_, k) => k !== i) : [empty()]))}><Trash2 size={16} /></button>
              </div>
              <div className="mt-2 grid grid-cols-2 gap-2 ps-12 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
                <input list="rx-dosages" className={`${inputCls} col-span-2 sm:col-span-1`} placeholder={t('rx.dosage')} value={it.dosage} onChange={(e) => set(i, { dosage: e.target.value })} />
                <input type="number" min={1} className={inputCls} placeholder={t('rx.days')} value={it.duration_days} onChange={(e) => set(i, { duration_days: e.target.value })} />
                <input className={inputCls} placeholder={t('rx.quantity')} value={it.quantity} onChange={(e) => set(i, { quantity: e.target.value })} />
              </div>
              <div className="mt-2 flex flex-wrap items-center gap-3 ps-12">
                <input className={`${inputCls} h-9 min-w-0 flex-1 text-sm`} placeholder={t('rx.instructions')} value={it.instructions} onChange={(e) => set(i, { instructions: e.target.value })} />
                <label className="flex items-center gap-1.5 text-sm text-muted"><input type="checkbox" checked={!it.is_substitutable} onChange={(e) => set(i, { is_substitutable: !e.target.checked })} className="accent-[#176B57]" />{t('rx.nonSubstitutable')}</label>
              </div>
            </div>
          ))}
          <Button type="button" variant="ghost" className="self-start" onClick={() => setItems((xs) => [...xs, empty()])}><Plus size={16} />{t('rx.add')}</Button>
        </div>
    </>
  )
}

/** Création ou modification d'un modèle d'ordonnance (aussi depuis une ordonnance en cours, via `initial`). */
export function TemplateEditor({ template, initial, onClose }: { template?: Template; initial?: RxItem[]; onClose: () => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [name, setName] = useState(template?.name ?? '')
  const [items, setItems] = useState<RxItem[]>(template ? template.items.map(fromTemplate) : initial?.length ? initial : [empty()])
  const filled = items.filter((i) => i.label.trim())
  const m = useMutation({
    mutationFn: () => api(`/prescription-templates${template ? `/${template.id}` : ''}`, { method: template ? 'PATCH' : 'POST', json: { name, items: filled.map((i) => ({ drug_label: i.label, ...toJson(i) })) } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['prescriptions'] }); onClose() },
  })
  return (
    <Modal open onClose={onClose} title={template ? t('rx.editTemplate') : t('rx.newTemplate')} wide>
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); e.stopPropagation(); m.mutate() }}>
        <Field label={t('rx.templateName')} error={fieldError(m.error, 'name')}><input required autoFocus maxLength={150} className={inputCls} value={name} onChange={(e) => setName(e.target.value)} placeholder="Angine, HTA…" /></Field>
        <RxRows items={items} setItems={setItems} />
        {m.error && <p role="alert" className="text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3"><Button type="button" onClick={onClose}>{t('common.cancel')}</Button><Button type="submit" variant="primary" disabled={filled.length === 0 || m.isPending}>{t('common.save')}</Button></div>
      </form>
    </Modal>
  )
}

export function PrescriptionBuilder({ open, onClose, patient: fixedPatient, consultation, allergies = [], onCreated }: {
  open: boolean; onClose: () => void; patient?: PickedPatient; consultation?: string; allergies?: string[]; onCreated?: () => void
}) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [patient, setPatient] = useState<PickedPatient | null>(fixedPatient ?? null)
  const [items, setItems] = useState<RxItem[]>([empty()])
  const [notes, setNotes] = useState('')
  const templates = useQuery({ queryKey: ['prescriptions', 1], queryFn: () => api<{ templates: Template[] }>('/prescriptions'), enabled: open, select: (d) => d.templates })

  useEffect(() => { if (open) { setPatient(fixedPatient ?? null); setItems([empty()]); setNotes(''); setNaming(false) } }, [open, fixedPatient])

  const [naming, setNaming] = useState(false)
  const filled = items.filter((i) => i.label.trim())
  const allergyHit = allergies.find((a) => filled.some((i) => i.label.toLowerCase().includes(a.toLowerCase().slice(0, 5))))

  const win = useRef<ReturnType<typeof pdfWindow> | null>(null)
  const save = useMutation({
    mutationFn: () => api<{ ulid: string }>('/prescriptions', {
      method: 'POST',
      json: {
        patient: patient?.ulid, consultation, notes: notes || null,
        items: filled.map((i) => ({ label: i.label, ...toJson(i) })),
      },
    }),
    onSuccess: (r) => {
      qc.invalidateQueries({ queryKey: ['prescriptions'] })
      qc.invalidateQueries({ queryKey: ['consultation'] })
      qc.invalidateQueries({ queryKey: ['patient'] })
      win.current?.go(`/api/prescriptions/${r.ulid}/pdf`)
      onCreated?.()
      onClose()
    },
    onError: () => win.current?.close(),
  })

  return (
    <>
    <Modal open={open} onClose={onClose} title={t('rx.title')} wide>
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); win.current = pdfWindow(); save.mutate() }}>
        {!fixedPatient && <FieldGroup label={t('agenda.patient')}><PatientPicker value={patient} onChange={setPatient} autoFocus /></FieldGroup>}
        {templates.data && templates.data.length > 0 && (
          <div className="flex flex-wrap items-center gap-2 text-sm">
            <span className="text-muted">{t('prescriptions.templates')} :</span>
            {templates.data.map((tp) => (
              <button type="button" key={tp.id} className="rounded-full border border-line px-3 py-1 font-semibold text-accent hover:border-accent"
                onClick={() => setItems([...filled, ...tp.items.map(fromTemplate)])}>
                {tp.name}
              </button>
            ))}
          </div>
        )}
        <RxRows items={items} setItems={setItems} />
        <Field label={t('rx.notes')}><textarea className={`${inputCls} h-16 py-2`} value={notes} onChange={(e) => setNotes(e.target.value)} /></Field>
        {allergyHit && <p role="alert" className="rounded-xl bg-[#5A2A1A] px-3 py-2 text-sm font-semibold text-[#FFD9C4]">{t('rx.allergyWarning', { a: allergyHit })}</p>}
        {save.error instanceof ApiError && <p className="text-sm text-danger">{save.error.message}</p>}
        <div className="flex flex-wrap justify-end gap-3">
          {filled.length > 0 && <Button type="button" variant="ghost" className="me-auto" onClick={() => setNaming(true)}><BookmarkPlus size={17} />{t('rx.saveTemplate')}</Button>}
          <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
          <Button type="submit" variant="primary" disabled={!patient || filled.length === 0 || save.isPending}><Printer size={18} />{t('rx.issue')}</Button>
        </div>
      </form>
    </Modal>
    {open && naming && <TemplateEditor initial={filled} onClose={() => setNaming(false)} />}
    </>
  )
}

/** Envoi au patient d'un lien WhatsApp vers son ordonnance (lien valable 7 jours). */
export function SendRxButton({ ulid, compact }: { ulid: string; compact?: boolean }) {
  const { t } = useTranslation()
  const manual = useMe().data?.messaging !== 'auto'
  const qc = useQueryClient()
  const m = useMutation({
    mutationFn: async () => {
      // Mode gratuit : l'onglet est ouvert dès le clic (sinon le navigateur le bloque), puis dirigé vers WhatsApp.
      const tab = manual ? window.open('about:blank', '_blank') : null
      try {
        const r = await api<{ whatsapp_url?: string }>(`/prescriptions/${ulid}/send`, { method: 'POST' })
        if (r.whatsapp_url) { if (tab) tab.location.href = r.whatsapp_url; else window.location.assign(r.whatsapp_url) }
      } catch (e) { tab?.close(); throw e }
    },
    onSuccess: () => qc.invalidateQueries({ queryKey: ['notifications'] }),
  })
  const err = m.error instanceof ApiError ? (m.error.errors?.prescription?.[0] ?? m.error.message) : null
  return (
    <span className="inline-flex flex-col items-end">
      <button type="button" disabled={m.isPending || (m.isSuccess && !manual)} onClick={() => m.mutate()} title={t('rx.sendHint')}
        className={`flex items-center gap-1 font-semibold text-accent disabled:opacity-70 ${compact ? 'text-sm' : 'h-9 rounded-xl border-[1.5px] border-line bg-card px-3 text-sm'}`}>
        <MessageCircle size={14} />{m.isSuccess && !manual ? t('rx.sent') : t('rx.send')}
      </button>
      {err && <span role="alert" className="mt-1 max-w-[220px] text-end text-xs text-danger">{err}</span>}
    </span>
  )
}
