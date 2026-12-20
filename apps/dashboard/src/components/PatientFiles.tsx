import { useMutation, useQueryClient } from '@tanstack/react-query'
import { FileText, Image, Paperclip, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, ymd } from '../lib/format'
import { fieldError, formError } from '../lib/settings'
import type { PatientFile } from '../lib/types'
import { openPdf } from './PrescriptionBuilder'
import { Button, Card, CardTitle, Field, inputCls, Modal } from './ui'

const TYPES = ['lab_result', 'imaging', 'letter', 'report', 'other'] as const
const size = (n: number) => (n > 1_048_576 ? `${(n / 1_048_576).toFixed(1).replace('.', ',')} Mo` : `${Math.max(1, Math.round(n / 1024))} Ko`)

/** Analyses, radios, courriers. `files` absent : rôle sans accès médical, qui peut déposer mais pas ouvrir. */
export function PatientFiles({ patient, files, readOnly }: { patient: string; files?: PatientFile[]; readOnly?: boolean }) {
  const { t } = useTranslation()
  const can = useCan()
  const qc = useQueryClient()
  const [adding, setAdding] = useState(false)
  const [done, setDone] = useState(false)
  const remove = useMutation({ mutationFn: (ulid: string) => api(`/files/${ulid}`, { method: 'DELETE' }), onSuccess: () => qc.invalidateQueries({ queryKey: ['patient'] }) })
  const canAdd = !readOnly && (can('patients.manage') || can('medical.write'))
  if (!files && !canAdd) return null

  return (
    <Card>
      <CardTitle action={canAdd && <Button variant="ghost" className="h-9" onClick={() => { setDone(false); setAdding(true) }}><Paperclip size={16} />{t('files.add')}</Button>}>{t('files.title')}</CardTitle>
      {!files ? <p className="text-[15px] text-muted">{t('files.secretary')}</p> : files.length === 0 ? <p className="text-muted">{t('files.none')}</p> : (
        <ul className="grid gap-2 sm:grid-cols-2">
          {files.map((f) => (
            <li key={f.ulid} className="flex items-center gap-1 rounded-xl border border-line-soft hover:border-accent">
              <button className="flex min-w-0 flex-1 items-center gap-3 p-3 text-start" onClick={() => openPdf(`/api/files/${f.ulid}`)}>
                {f.mime_type === 'application/pdf' ? <FileText size={20} className="shrink-0 text-cta" /> : <Image size={20} className="shrink-0 text-accent" />}
                <span className="min-w-0"><span className="block truncate font-semibold text-ink">{f.title}</span><span className="block text-[13px] text-muted">{t(`files.types.${f.type}`)} · {date(f.document_date)} · {size(f.size_bytes)}</span></span>
              </button>
              {!readOnly && can('medical.write') && (
                <button aria-label={`${t('common.delete')} ${f.title}`} className="p-3 text-muted hover:text-danger" disabled={remove.isPending} onClick={() => confirm(t('files.confirmDelete', { name: f.title })) && remove.mutate(f.ulid)}><Trash2 size={16} /></button>
              )}
            </li>
          ))}
        </ul>
      )}
      {done && <p role="status" className="mt-3 text-sm font-semibold text-accent">{t('files.done')}</p>}
      {adding && <UploadModal patient={patient} onClose={() => setAdding(false)} onDone={() => { setDone(true); qc.invalidateQueries({ queryKey: ['patient'] }) }} />}
    </Card>
  )
}

function UploadModal({ patient, onClose, onDone }: { patient: string; onClose: () => void; onDone: () => void }) {
  const { t } = useTranslation()
  const [file, setFile] = useState<File | null>(null)
  const [f, setF] = useState({ type: 'lab_result', title: '', document_date: ymd(new Date()) })
  const m = useMutation({
    mutationFn: () => {
      const body = new FormData()
      body.set('file', file!)
      Object.entries(f).forEach(([k, v]) => v && body.set(k, v))
      return api(`/patients/${patient}/files`, { method: 'POST', body })
    },
    onSuccess: () => { onDone(); onClose() },
  })
  return (
    <Modal open onClose={onClose} title={t('files.add')}>
      <form className="grid gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
        <div>
          <Field label={t('files.file')} error={fieldError(m.error, 'file')}>
            <input required type="file" accept="application/pdf,image/jpeg,image/png,image/webp" className={`${inputCls} py-2`} onChange={(e) => {
              const x = e.target.files?.[0] ?? null
              setFile(x)
              if (x) setF((v) => ({ ...v, title: x.name.replace(/\.[^.]+$/, '') }))
            }} />
          </Field>
          <p className="mt-1 text-[13px] text-muted">{t('files.hint')}</p>
        </div>
        <Field label={t('files.name')} error={fieldError(m.error, 'title')}><input className={inputCls} maxLength={200} value={f.title} onChange={(e) => setF({ ...f, title: e.target.value })} /></Field>
        <div className="grid grid-cols-2 gap-3">
          <Field label={t('files.type')}><select className={inputCls} value={f.type} onChange={(e) => setF({ ...f, type: e.target.value })}>{TYPES.map((k) => <option key={k} value={k}>{t(`files.types.${k}`)}</option>)}</select></Field>
          <Field label={t('files.date')} error={fieldError(m.error, 'document_date')}><input type="date" max={ymd(new Date())} className={inputCls} value={f.document_date} onChange={(e) => setF({ ...f, document_date: e.target.value })} /></Field>
        </div>
        {formError(m.error) && <p role="alert" className="text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3"><Button type="button" onClick={onClose}>{t('common.cancel')}</Button><Button type="submit" variant="primary" disabled={!file || m.isPending}>{m.isPending ? t('common.loading') : t('files.send')}</Button></div>
      </form>
    </Modal>
  )
}
