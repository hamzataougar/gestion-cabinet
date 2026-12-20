import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Download, ImagePlus, Plus, ScrollText, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api, download } from '../lib/api'
import { money } from '../lib/format'
import { fieldError, formError, useSettingsWrite, type Act, type Practitioner, type SettingsData } from '../lib/settings'
import { Button, Card, CardTitle, Field, inputCls, Modal } from './ui'

// ---------------------------------------------------------------- Actes et tarifs

export function ActsCard({ acts }: { acts: Act[] }) {
  const { t } = useTranslation()
  const [edit, setEdit] = useState<Act | 'new' | null>(null)
  return (
    <Card>
      <CardTitle action={<Button variant="ghost" className="h-9" onClick={() => setEdit('new')}><Plus size={16} />{t('common.add')}</Button>}>{t('settings.acts')}</CardTitle>
      <p className="-mt-2 mb-2 text-[13px] text-muted">{t('settings.actHint')}</p>
      {acts.length === 0 && <p className="text-muted">{t('settings.noAct')}</p>}
      {acts.map((a) => (
        <button key={a.id} onClick={() => setEdit(a)} className={`flex w-full items-center gap-3 border-t border-line-soft py-2.5 text-start first:border-0 hover:bg-paper ${a.is_active ? '' : 'opacity-50'}`}>
          <span className="min-w-0 flex-1 truncate">{a.name}{!a.is_active && ` · ${t('settings.inactive')}`}</span>
          <span className="tabular text-sm text-muted">{a.nomenclature_code ?? a.code}</span>
          <span className="tabular w-28 text-end font-semibold">{money(a.price)}</span>
        </button>
      ))}
      {edit && <ActForm act={edit === 'new' ? null : edit} onClose={() => setEdit(null)} />}
    </Card>
  )
}

function ActForm({ act, onClose }: { act: Act | null; onClose: () => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [f, setF] = useState({ name: act?.name ?? '', code: act?.code ?? '', nomenclature_code: act?.nomenclature_code ?? '', price: act?.price ?? '', is_active: act?.is_active ?? true })
  const m = useSettingsWrite<typeof f>(act ? 'PATCH' : 'POST', () => (act ? `/settings/acts/${act.id}` : '/settings/acts'), (v) => v, () => { qc.invalidateQueries({ queryKey: ['invoices'] }); onClose() })
  const set = (k: 'name' | 'code' | 'nomenclature_code' | 'price') => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  return (
    <Modal open onClose={onClose} title={act ? t('settings.act') : t('settings.newAct')}>
      <form className="grid gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate(f) }}>
        <Field label={t('settings.f.typeName')} error={fieldError(m.error, 'name')}><input required autoFocus className={inputCls} value={f.name} onChange={set('name')} placeholder="ECG de repos" /></Field>
        <div className="grid grid-cols-3 gap-3">
          <Field label={t('settings.actPrice')} error={fieldError(m.error, 'price')}><input required type="number" min={0} step="0.01" className={`${inputCls} tabular`} value={f.price} onChange={set('price')} /></Field>
          <Field label={t('settings.actNomenclature')} error={fieldError(m.error, 'nomenclature_code')}><input dir="ltr" className={inputCls} value={f.nomenclature_code} onChange={set('nomenclature_code')} placeholder="K16" /></Field>
          <Field label={t('settings.actCode')} error={fieldError(m.error, 'code')}><input dir="ltr" className={inputCls} value={f.code} onChange={set('code')} /></Field>
        </div>
        <label className="flex items-center gap-2.5 font-medium"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.is_active} onChange={(e) => setF({ ...f, is_active: e.target.checked })} />{t('settings.f.active')}</label>
        {formError(m.error) && <p role="alert" className="text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3"><Button type="button" onClick={onClose}>{t('common.cancel')}</Button><Button type="submit" variant="dark" disabled={m.isPending}>{t('common.save')}</Button></div>
      </form>
    </Modal>
  )
}

// ---------------------------------------------------------------- Logo, signature, cachet

function ImageSlot({ label, src, url }: { label: string; src: string | null; url: string }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const onSuccess = (d: SettingsData) => qc.setQueryData(['settings'], d)
  const up = useMutation({ mutationFn: (file: File) => { const body = new FormData(); body.set('image', file); return api<SettingsData>(url, { method: 'POST', body }) }, onSuccess })
  const del = useMutation({ mutationFn: () => api<SettingsData>(url, { method: 'DELETE' }), onSuccess })
  const busy = up.isPending || del.isPending
  return (
    <div>
      <p className="mb-1.5 text-sm font-medium text-ink">{label}</p>
      <div className="flex h-24 items-center justify-center overflow-hidden rounded-xl border-[1.5px] border-dashed border-line bg-white p-2">
        {src ? <img src={src} alt={label} className="max-h-full max-w-full object-contain" /> : <ImagePlus size={24} className="text-[#C9C4B6]" aria-hidden />}
      </div>
      <div className="mt-1.5 flex items-center justify-between gap-2 text-sm font-semibold">
        <label className={`cursor-pointer text-accent focus-within:underline ${busy ? 'pointer-events-none opacity-50' : ''}`}>
          {src ? t('settings.replace') : t('settings.choose')}
          <input type="file" className="sr-only" aria-label={`${label} : ${t('settings.choose')}`} accept="image/png,image/jpeg,image/webp" onChange={(e) => { const x = e.target.files?.[0]; if (x) up.mutate(x); e.target.value = '' }} />
        </label>
        {src && <button type="button" aria-label={`${t('common.delete')} : ${label}`} className="p-1 text-muted hover:text-danger" disabled={busy} onClick={() => del.mutate()}><Trash2 size={15} /></button>}
      </div>
      {up.error && <p role="alert" className="mt-1 text-[13px] text-danger">{fieldError(up.error, 'image') ?? formError(up.error)}</p>}
    </div>
  )
}

export function PractitionerImages({ p }: { p: Practitioner }) {
  const { t } = useTranslation()
  const base = `/settings/practitioners/${p.ulid}/images`
  return (
    <div className="mt-5 border-t border-line-soft pt-4">
      <div className="grid max-w-lg grid-cols-2 gap-4">
        <ImageSlot label={t('settings.signature')} src={p.signature} url={`${base}/signature`} />
        <ImageSlot label={t('settings.stamp')} src={p.stamp} url={`${base}/stamp`} />
      </div>
      <p className="mt-2 text-[13px] text-muted">{t('settings.printedOn')} {t('settings.imageHint')}</p>
    </div>
  )
}

export function DocumentsCard({ d }: { d: SettingsData }) {
  const { t } = useTranslation()
  const l = d.settings?.prescription_layout
  const [f, setF] = useState({ header: l?.header ?? '', footer: l?.footer ?? '' })
  const m = useSettingsWrite<typeof f>('PUT', () => '/settings/layout')
  const changed = f.header !== (l?.header ?? '') || f.footer !== (l?.footer ?? '')
  return (
    <Card>
      <CardTitle>{t('settings.documents')}</CardTitle>
      <div className="grid gap-5 sm:grid-cols-[180px_minmax(0,1fr)]">
        <ImageSlot label={t('settings.logo')} src={d.cabinet.logo} url="/settings/logo" />
        <form className="grid content-start gap-3" onSubmit={(e) => { e.preventDefault(); m.mutate(f) }}>
          <Field label={t('settings.header')} error={fieldError(m.error, 'header')}><input maxLength={150} className={inputCls} value={f.header} placeholder={t('settings.headerHint')} onChange={(e) => setF({ ...f, header: e.target.value })} /></Field>
          <Field label={t('settings.footer')} error={fieldError(m.error, 'footer')}><input maxLength={200} className={inputCls} value={f.footer} placeholder={t('settings.footerHint')} onChange={(e) => setF({ ...f, footer: e.target.value })} /></Field>
          <Button type="submit" variant="dark" className="h-10 justify-self-start" disabled={!changed || m.isPending}>{t('common.save')}</Button>
        </form>
      </div>
    </Card>
  )
}

// ---------------------------------------------------------------- Message de rappel

/** Texte libre, sans approbation de Meta : il est envoyé à la main depuis le WhatsApp du cabinet. */
export function ReminderMessageCard({ d }: { d: SettingsData }) {
  const { t } = useTranslation()
  const { reminder_message: own, reminder_default: base } = d.settings!
  const start = { fr: own.fr ?? base.fr, ar: own.ar ?? base.ar }
  const [f, setF] = useState(start)
  const m = useSettingsWrite<typeof f>('PUT', () => '/settings/reminder-message', (v) => ({ fr: v.fr.trim() === base.fr ? null : v.fr.trim() || null, ar: v.ar.trim() === base.ar ? null : v.ar.trim() || null }))
  const changed = f.fr !== start.fr || f.ar !== start.ar
  return (
    <Card>
      <CardTitle>{t('settings.message')}</CardTitle>
      <p className="-mt-2 mb-3 text-[13px] text-muted">{t('settings.messageHint')}</p>
      <form className="grid gap-3" onSubmit={(e) => { e.preventDefault(); m.mutate(f) }}>
        <Field label={t('settings.messageFr')} error={fieldError(m.error, 'fr')}><textarea dir="ltr" maxLength={500} className={`${inputCls} h-28 py-2.5 leading-snug`} value={f.fr} onChange={(e) => setF({ ...f, fr: e.target.value })} /></Field>
        <Field label={t('settings.messageAr')} error={fieldError(m.error, 'ar')}><textarea dir="rtl" maxLength={500} className={`${inputCls} h-28 py-2.5 leading-snug`} value={f.ar} onChange={(e) => setF({ ...f, ar: e.target.value })} /></Field>
        <p className="text-[13px] text-muted">{t('settings.messageTags')} <span dir="ltr" className="font-mono">{'{prenom} {date} {cabinet} {adresse}'}</span></p>
        <div className="flex flex-wrap items-center gap-3">
          <Button type="submit" variant="dark" className="h-10" disabled={!changed || m.isPending}>{t('common.save')}</Button>
          {(f.fr !== base.fr || f.ar !== base.ar) && <Button type="button" variant="ghost" className="h-10" onClick={() => setF(base)}>{t('settings.messageReset')}</Button>}
        </div>
      </form>
    </Card>
  )
}

// ---------------------------------------------------------------- Sécurité, journal, export

export function SecurityCard({ d }: { d: SettingsData }) {
  const { t } = useTranslation()
  const [exporting, setExporting] = useState(false)
  const m = useSettingsWrite<{ require_two_factor: boolean }>('PUT', () => '/settings/security')
  const imposed = !!d.settings?.two_factor_imposed
  return (
    <Card>
      <CardTitle>{t('settings.security')}</CardTitle>
      <label className="flex cursor-pointer items-start gap-3">
        <input type="checkbox" className="mt-1 size-4 accent-[#176B57]" disabled={imposed || m.isPending} checked={imposed || !!d.settings?.require_two_factor} onChange={(e) => m.mutate({ require_two_factor: e.target.checked })} />
        <span><span className="font-medium text-ink">{t('settings.require2fa')}</span><span className="block text-[13px] text-muted">{imposed ? t('settings.imposed2fa') : t('settings.require2faHint')}</span></span>
      </label>
      {m.error && <p role="alert" className="mt-2 text-sm text-danger">{formError(m.error)}</p>}
      <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line-soft pt-4">
        <p className="min-w-0 flex-1 basis-60"><span className="font-medium text-ink">{t('settings.journal')}</span><span className="block text-[13px] text-muted">{t('settings.journalHint')}</span></p>
        <Link to="/journal" className="inline-flex h-11 items-center gap-2 rounded-xl border-[1.5px] border-[#D6D1C4] bg-card px-5 font-semibold text-ink hover:border-accent"><ScrollText size={16} />{t('settings.openJournal')}</Link>
      </div>
      <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line-soft pt-4">
        <p className="min-w-0 flex-1 basis-60"><span className="font-medium text-ink">{t('settings.export')}</span><span className="block text-[13px] text-muted">{t('settings.exportHint')}</span></p>
        <Button onClick={() => setExporting(true)}><Download size={16} />{t('settings.export')}</Button>
      </div>
      {exporting && <ExportModal onClose={() => setExporting(false)} />}
    </Card>
  )
}

function ExportModal({ onClose }: { onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ password: '', files: true })
  const m = useMutation({ mutationFn: () => download('/export', f), onSuccess: onClose })
  return (
    <Modal open onClose={onClose} title={t('settings.export')}>
      <form className="grid gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate() }}>
        <p className="rounded-xl bg-cta-soft px-3 py-2 text-sm text-[#8A3D12]">{t('settings.exportWarning')}</p>
        <label className="flex items-center gap-2.5 font-medium"><input type="checkbox" className="size-4 accent-[#176B57]" checked={f.files} onChange={(e) => setF({ ...f, files: e.target.checked })} />{t('settings.exportFiles')}</label>
        <Field label={t('account.currentPassword')} error={fieldError(m.error, 'password')}><input type="password" required autoFocus autoComplete="current-password" className={inputCls} value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} /></Field>
        {formError(m.error) && <p role="alert" className="text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-3"><Button type="button" onClick={onClose}>{t('common.cancel')}</Button><Button type="submit" variant="primary" disabled={m.isPending}>{m.isPending ? t('settings.exporting') : t('settings.exportGo')}</Button></div>
      </form>
    </Modal>
  )
}
