import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Plus, Printer } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api, ApiError } from '../lib/api'
import { date } from '../lib/format'
import { pdfWindow } from './PrescriptionBuilder'
import { Button, Field, inputCls, Modal } from './ui'

interface Template { id: number; type: string; name: string; body: string }

/** Examens courants, en français comme sur les demandes papier. Un clic ajoute ou retire la ligne. */
const EXAMS: Record<string, string[]> = {
  imaging_request: ['Radiographie du thorax (face)', 'Radiographie du genou', 'Radiographie du rachis lombaire', 'Échographie abdominale', 'Échographie pelvienne', 'Échographie thyroïdienne', 'Scanner cérébral', 'Scanner thoracique', 'IRM du genou', 'IRM lombaire', 'Mammographie'],
  lab_request: ['NFS', 'Glycémie à jeun', 'HbA1c', 'Créatinine', 'Urée', 'Ionogramme sanguin', 'Bilan lipidique', 'ASAT, ALAT', 'CRP', 'TSH', 'Ferritine', 'Vitamine D', 'ECBU'],
}
const bullet = (x: string) => `- ${x}`

/** Ajoute un paragraphe avant la formule de politesse s'il y en a une, sinon à la fin. */
function addBlock(text: string, block: string) {
  const at = text.lastIndexOf('Confraternellement')
  return at < 0 ? `${text.trimEnd()}\n\n${block}` : `${text.slice(0, at).trimEnd()}\n\n${block}\n\n${text.slice(at)}`
}
function toggleExam(text: string, exam: string) {
  const lines = text.split('\n')
  const at = lines.indexOf(bullet(exam))
  if (at >= 0) {
    const last = lines.filter((l) => l.startsWith('- ')).length === 1
    lines.splice(at, 1, ...(last ? ['{{examens}}'] : []))
    return lines.join('\n')
  }
  if (text.includes('{{examens}}')) return text.replace('{{examens}}', bullet(exam))
  const end = lines.findLastIndex((l) => l.startsWith('- '))
  if (end < 0) return addBlock(text, bullet(exam))
  lines.splice(end + 1, 0, bullet(exam))
  return lines.join('\n')
}

/** Certificat, arrêt de travail, lettre, demande d'imagerie ou d'analyses : modèle pré-rempli, texte modifiable, PDF vérifiable. */
export function DocumentModal({ open, onClose, patient, consultation, practitioner, diagnosis = '', drugs = [] }: {
  open: boolean; onClose: () => void; consultation?: string; practitioner: string; diagnosis?: string; drugs?: string[]
  patient: { ulid: string; full_name: string; birth_date: string | null }
}) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const templates = useQuery({ queryKey: ['document-templates'], queryFn: () => api<Template[]>('/document-templates'), enabled: open })
  const [tpl, setTpl] = useState<Template | null>(null)
  const [content, setContent] = useState('')

  const fill = ({ type, body }: Template) => {
    const today = new Date().toISOString().slice(0, 10)
    return (EXAMS[type] && diagnosis.trim() ? body.replaceAll('{{motif}}', diagnosis.trim()) : body)
      .replaceAll('{{praticien.nom}}', practitioner)
      .replaceAll('{{patient.nom}}', patient.full_name)
      .replaceAll('{{patient.date_naissance}}', date(patient.birth_date, { day: 'numeric', month: 'long', year: 'numeric' }))
      .replaceAll('{{date_debut}}', date(today, { day: 'numeric', month: 'long', year: 'numeric' }))
  }
  useEffect(() => {
    if (open && templates.data && !tpl) {
      setTpl(templates.data[0])
      setContent(fill(templates.data[0]))
    }
  }, [open, templates.data]) // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => { if (!open) setTpl(null) }, [open])

  const win = useRef<ReturnType<typeof pdfWindow> | null>(null)
  const save = useMutation({
    mutationFn: () => api<{ ulid: string }>('/documents', { method: 'POST', json: { patient: patient.ulid, consultation, template: tpl?.id, type: tpl?.type ?? 'other', content } }),
    onSuccess: (d) => {
      qc.invalidateQueries({ queryKey: ['consultation'] })
      win.current?.go(`/api/documents/${d.ulid}/pdf`)
      onClose()
    },
    onError: () => win.current?.close(),
  })
  const exams = tpl ? EXAMS[tpl.type] : undefined
  const inserts = exams ? [] : [
    { key: 'diagnosis', block: diagnosis.trim() && `Diagnostic : ${diagnosis.trim()}` },
    { key: 'drugs', block: drugs.length > 0 && `Traitement prescrit :\n${drugs.map(bullet).join('\n')}` },
  ].filter((x): x is { key: string; block: string } => !!x.block)
  const pending = content.match(/\{\{[^}]+\}\}/g)

  return (
    <Modal open={open} onClose={onClose} title={t('doc.title')} wide>
      <div className="flex flex-col gap-4">
        <div className="flex flex-wrap gap-2">
          {templates.data?.map((x) => (
            <button key={x.id} type="button" onClick={() => { setTpl(x); setContent(fill(x)) }}
              className={`rounded-full px-3.5 py-1.5 text-sm font-semibold ${tpl?.id === x.id ? 'bg-ink text-paper' : 'bg-paper text-muted hover:text-ink'}`}>{x.name}</button>
          ))}
        </div>
        {exams && (
          <div role="group" aria-label={t('doc.exams')} className="flex flex-col gap-2">
            <p className="text-sm font-semibold text-ink">{t('doc.exams')}</p>
            <div dir="ltr" className="flex flex-wrap gap-2">
              {exams.map((x) => {
                const on = content.split('\n').includes(bullet(x))
                return <button key={x} type="button" aria-pressed={on} onClick={() => setContent((c) => toggleExam(c, x))}
                  className={`flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-[13px] font-semibold ${on ? 'border-accent bg-accent-soft text-[#145746]' : 'border-line bg-card hover:border-accent'}`}>{on ? <Check size={14} /> : <Plus size={14} />}{x}</button>
              })}
            </div>
          </div>
        )}
        {inserts.length > 0 && (
          <div className="flex flex-col gap-2">
            <div className="flex flex-wrap gap-2">
              {inserts.map(({ key, block }) => <Button key={key} type="button" className="h-9 px-3 text-sm" disabled={content.includes(block)} onClick={() => setContent((c) => addBlock(c, block))}><Plus size={16} />{t(`doc.insert.${key}`)}</Button>)}
            </div>
            {tpl?.type !== 'referral_letter' && <p className="text-[13px] text-muted">{t('doc.secret')}</p>}
          </div>
        )}
        <Field label={t('doc.content')}>
          <textarea className={`${inputCls} h-56 py-3 leading-relaxed`} value={content} onChange={(e) => setContent(e.target.value)} />
        </Field>
        {pending && <p className="text-sm text-[#8A3D12]">{t('doc.fillVars', { vars: [...new Set(pending)].join(', ') })}</p>}
        {save.error instanceof ApiError && <p className="text-sm text-danger">{save.error.message}</p>}
        <div className="flex justify-end gap-3">
          <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
          <Button variant="primary" disabled={!content.trim() || !!pending || save.isPending} onClick={() => { win.current = pdfWindow(); save.mutate() }}><Printer size={18} />{t('doc.issue')}</Button>
        </div>
      </div>
    </Modal>
  )
}
