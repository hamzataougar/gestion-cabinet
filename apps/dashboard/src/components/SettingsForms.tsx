import { parseTime } from '../lib/time'
import { Copy, Plus, Trash2 } from 'lucide-react'
import { useState, type FormEvent, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { fieldError, formError, useSettingsWrite, type ApptType, type Practitioner, type SettingsData } from '../lib/settings'
import { Button, Field, inputCls, Modal } from './ui'

const WEEK = [1, 2, 3, 4, 5, 6, 7]
const METHODS = ['cash', 'card', 'cheque', 'transfer'] as const

function Actions({ pending, onClose, error, label }: { pending: boolean; onClose: () => void; error?: string | null; label?: string }) {
  const { t } = useTranslation()
  return (
    <>
      {error && <p role="alert" className="mt-4 rounded-lg bg-danger-soft px-3 py-2 text-sm text-danger">{error}</p>}
      <div className="mt-6 flex justify-end gap-2.5">
        <Button type="button" onClick={onClose}>{t('common.cancel')}</Button>
        <Button type="submit" variant="dark" disabled={pending}>{label ?? t('common.save')}</Button>
      </div>
    </>
  )
}

function Toggle({ checked, onChange, label, hint }: { checked: boolean; onChange: (v: boolean) => void; label: string; hint?: ReactNode }) {
  return (
    <label className="flex cursor-pointer items-start gap-3 py-1.5">
      <input type="checkbox" className="mt-1 size-4 accent-[#176B57]" checked={checked} onChange={(e) => onChange(e.target.checked)} />
      <span><span className="font-medium text-ink">{label}</span>{hint && <span className="block text-[13px] text-muted">{hint}</span>}</span>
    </label>
  )
}

// ---------------------------------------------------------------- Cabinet

export function CabinetForm({ d, onClose }: { d: SettingsData; onClose: () => void }) {
  const { t } = useTranslation()
  const c = d.cabinet
  const [f, setF] = useState({
    name: c.name, legal_name: c.legal_name ?? '', ice: c.ice ?? '', address: c.address ?? '', postal_code: c.postal_code ?? '', city_id: c.city_id ?? '',
    phone: c.phone ?? '', whatsapp_phone: c.whatsapp_phone ?? '', email: c.email ?? '', latitude: c.latitude ?? '', longitude: c.longitude ?? '',
    default_locale: c.default_locale, slot_minutes: d.settings?.slot_minutes ?? 15, invoice_prefix: d.settings?.invoice_prefix ?? 'F',
    payment_methods: d.settings?.payment_methods ?? ['cash', 'card', 'cheque'], cndp_number: d.settings?.cndp_number ?? '',
  })
  const m = useSettingsWrite<typeof f>('PATCH', () => '/settings/cabinet', (v) => ({ ...v, city_id: v.city_id || null, latitude: v.latitude || null, longitude: v.longitude || null }), onClose)
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  const err = (k: string) => fieldError(m.error, k)
  const submit = (e: FormEvent) => { e.preventDefault(); m.mutate(f) }

  return (
    <Modal open onClose={onClose} title={t('settings.cabinet')} wide>
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
        <Field label={t('settings.f.name')} error={err('name')}><input required className={inputCls} value={f.name} onChange={set('name')} /></Field>
        <Field label={t('settings.f.legalName')} error={err('legal_name')}><input className={inputCls} value={f.legal_name} onChange={set('legal_name')} /></Field>
        <Field label={t('settings.f.address')} error={err('address')}><input className={inputCls} value={f.address} onChange={set('address')} /></Field>
        <div className="grid grid-cols-[1fr_110px] gap-3">
          <Field label={t('settings.f.city')} error={err('city_id')}>
            <select className={inputCls} value={f.city_id} onChange={set('city_id')}>
              <option value="">—</option>
              {d.cities.map((x) => <option key={x.id} value={x.id}>{x.name_fr}</option>)}
            </select>
          </Field>
          <Field label={t('settings.f.postalCode')} error={err('postal_code')}><input className={inputCls} value={f.postal_code} onChange={set('postal_code')} /></Field>
        </div>
        <Field label={t('patients.phone')} error={err('phone')}><input type="tel" dir="ltr" className={inputCls} value={f.phone} onChange={set('phone')} placeholder="05 22 …" /></Field>
        <Field label="WhatsApp" error={err('whatsapp_phone')}><input type="tel" dir="ltr" className={inputCls} value={f.whatsapp_phone} onChange={set('whatsapp_phone')} placeholder="06 …" /></Field>
        <Field label={t('patients.email')} error={err('email')}><input type="email" className={inputCls} value={f.email} onChange={set('email')} /></Field>
        <Field label="ICE" error={err('ice')}><input inputMode="numeric" dir="ltr" maxLength={15} className={inputCls} value={f.ice} onChange={set('ice')} /></Field>
        <div className="grid grid-cols-2 gap-3">
          <Field label={t('settings.f.latitude')} error={err('latitude')}><input dir="ltr" inputMode="decimal" className={inputCls} value={f.latitude} onChange={set('latitude')} placeholder="33.5731" /></Field>
          <Field label={t('settings.f.longitude')} error={err('longitude')}><input dir="ltr" inputMode="decimal" className={inputCls} value={f.longitude} onChange={set('longitude')} placeholder="-7.5898" /></Field>
        </div>
        <Field label={t('settings.f.locale')}>
          <select className={inputCls} value={f.default_locale} onChange={set('default_locale')}><option value="fr">Français</option><option value="ar">العربية</option></select>
        </Field>
        <Field label={t('settings.f.slot')} error={err('slot_minutes')}>
          <select className={inputCls} value={f.slot_minutes} onChange={(e) => setF({ ...f, slot_minutes: Number(e.target.value) })}>
            {[5, 10, 15, 20, 30].map((n) => <option key={n} value={n}>{t('settings.duration', { n })}</option>)}
          </select>
        </Field>
        <Field label={t('settings.f.invoicePrefix')} error={err('invoice_prefix')}><input dir="ltr" className={inputCls} value={f.invoice_prefix} onChange={(e) => setF({ ...f, invoice_prefix: e.target.value.toUpperCase() })} /></Field>
        <div><Field label={t('settings.cndp')} error={err('cndp_number')}><input dir="ltr" maxLength={60} className={inputCls} value={f.cndp_number} onChange={set('cndp_number')} /></Field><p className="mt-1 text-[13px] text-muted">{t('settings.cndpHint')}</p></div>
        <fieldset className="sm:col-span-2">
          <legend className="mb-1.5 text-sm font-medium text-ink">{t('settings.f.payments')}</legend>
          <div className="flex flex-wrap gap-x-5">
            {METHODS.map((k) => (
              <Toggle key={k} label={t(`billing.method.${k}`)} checked={f.payment_methods.includes(k)}
                onChange={(on) => setF({ ...f, payment_methods: on ? [...f.payment_methods, k] : f.payment_methods.filter((x) => x !== k) })} />
            ))}
          </div>
          {err('payment_methods') && <p className="text-[13px] text-danger">{err('payment_methods')}</p>}
        </fieldset>
        <div className="sm:col-span-2"><Actions pending={m.isPending} onClose={onClose} error={formError(m.error)} /></div>
      </form>
    </Modal>
  )
}

// ---------------------------------------------------------------- Praticien + réservation en ligne

export function PractitionerForm({ p, d, onClose }: { p: Practitioner; d: SettingsData; onClose: () => void }) {
  const { t } = useTranslation()
  const ob = p.online_booking
  const [f, setF] = useState({
    title: p.title, first_name: p.first_name, last_name: p.last_name, specialty_id: p.specialty_id ?? '', inpe: p.inpe ?? '', order_number: p.order_number ?? '',
    agenda_color: p.color, default_fee: p.default_fee ?? '',
    online: { is_enabled: ob?.is_enabled ?? false, requires_confirmation: ob?.requires_confirmation ?? true, allow_new_patients: ob?.allow_new_patients ?? true,
      min_notice_hours: ob?.min_notice_hours ?? 2, max_days_ahead: ob?.max_days_ahead ?? 60, message_fr: ob?.message_fr ?? '', message_ar: ob?.message_ar ?? '' },
  })
  const m = useSettingsWrite<typeof f>('PATCH', () => `/settings/practitioners/${p.ulid}`, (v) => ({ ...v, specialty_id: v.specialty_id || null, default_fee: v.default_fee || null }), onClose)
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  const on = <K extends keyof typeof f.online>(k: K, v: (typeof f.online)[K]) => setF({ ...f, online: { ...f.online, [k]: v } })
  const err = (k: string) => fieldError(m.error, k)

  return (
    <Modal open onClose={onClose} title={p.name} wide>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4 sm:grid-cols-2">
        <div className="grid grid-cols-[90px_1fr] gap-3">
          <Field label={t('settings.f.title')}><select className={inputCls} value={f.title} onChange={set('title')}><option>Dr</option><option>Pr</option></select></Field>
          <Field label={t('settings.f.firstName')} error={err('first_name')}><input required className={inputCls} value={f.first_name} onChange={set('first_name')} /></Field>
        </div>
        <Field label={t('settings.f.lastName')} error={err('last_name')}><input required className={inputCls} value={f.last_name} onChange={set('last_name')} /></Field>
        <Field label={t('settings.f.specialty')}>
          <select className={inputCls} value={f.specialty_id} onChange={set('specialty_id')}>
            <option value="">—</option>
            {d.specialties.map((x) => <option key={x.id} value={x.id}>{x.name_fr}</option>)}
          </select>
        </Field>
        <div className="grid grid-cols-2 gap-3">
          <Field label="INPE" error={err('inpe')}><input dir="ltr" className={inputCls} value={f.inpe} onChange={set('inpe')} /></Field>
          <Field label={t('settings.f.orderNumber')} error={err('order_number')}><input dir="ltr" className={inputCls} value={f.order_number} onChange={set('order_number')} /></Field>
        </div>
        <div className="grid grid-cols-[1fr_90px] gap-3">
          <Field label={t('settings.f.fee')} error={err('default_fee')}><input inputMode="decimal" className={inputCls} value={f.default_fee} onChange={set('default_fee')} placeholder="MAD" /></Field>
          <Field label={t('settings.f.color')}><input type="color" className={`${inputCls} p-1`} value={f.agenda_color} onChange={set('agenda_color')} /></Field>
        </div>

        <fieldset className="rounded-xl border border-line-soft p-4 sm:col-span-2">
          <legend className="px-1 font-display text-lg font-bold text-ink">{t('settings.online')}</legend>
          <Toggle label={t('settings.f.onlineEnabled')} hint={t('settings.f.onlineEnabledHint')} checked={f.online.is_enabled} onChange={(v) => on('is_enabled', v)} />
          <div className={f.online.is_enabled ? '' : 'pointer-events-none opacity-50'}>
            <Toggle label={t('settings.validation')} hint={t('settings.f.validationHint')} checked={f.online.requires_confirmation} onChange={(v) => on('requires_confirmation', v)} />
            <Toggle label={t('settings.f.newPatients')} checked={f.online.allow_new_patients} onChange={(v) => on('allow_new_patients', v)} />
            <div className="mt-3 grid gap-3 sm:grid-cols-2">
              <Field label={t('settings.f.minNotice')} error={err('online.min_notice_hours')}>
                <select className={inputCls} value={f.online.min_notice_hours} onChange={(e) => on('min_notice_hours', Number(e.target.value))}>
                  {[0, 1, 2, 4, 12, 24, 48].map((h) => <option key={h} value={h}>{t('settings.f.hours', { n: h, count: h })}</option>)}
                </select>
              </Field>
              <Field label={t('settings.f.maxAhead')} error={err('online.max_days_ahead')}>
                <select className={inputCls} value={f.online.max_days_ahead} onChange={(e) => on('max_days_ahead', Number(e.target.value))}>
                  {[7, 14, 30, 60, 90, 180].map((n) => <option key={n} value={n}>{t('settings.f.days', { n })}</option>)}
                </select>
              </Field>
              <Field label={t('settings.f.messageFr')}><textarea rows={2} className={`${inputCls} h-auto py-2`} value={f.online.message_fr} onChange={(e) => on('message_fr', e.target.value)} /></Field>
              <Field label={t('settings.f.messageAr')}><textarea rows={2} dir="rtl" className={`${inputCls} h-auto py-2`} value={f.online.message_ar} onChange={(e) => on('message_ar', e.target.value)} /></Field>
            </div>
          </div>
        </fieldset>
        <div className="sm:col-span-2"><Actions pending={m.isPending} onClose={onClose} error={formError(m.error)} /></div>
      </form>
    </Modal>
  )
}

// ---------------------------------------------------------------- Semaine type


/** Heure HH:MM en 24 h, indépendante de la langue du navigateur (type=time affiche AM/PM en anglais). */
function TimeInput({ value, onChange, label }: { value: string; onChange: (v: string) => void; label: string }) {
  const [raw, setRaw] = useState(value)
  const commit = (v: string) => {
    const out = parseTime(v) ?? value
    setRaw(out)
    onChange(out)
  }
  return (
    <input aria-label={label} inputMode="numeric" dir="ltr" maxLength={5} placeholder="09:00" className="tabular h-9 w-[68px] rounded-lg bg-card px-2 text-center"
      value={raw} onChange={(e) => setRaw(e.target.value)} onBlur={(e) => commit(e.target.value)} onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); commit((e.target as HTMLInputElement).value) } }} />
  )
}

export function ScheduleForm({ p, onClose }: { p: Practitioner; onClose: () => void }) {
  const { t } = useTranslation()
  const days = t('settings.days', { returnObjects: true }) as string[]
  const [rows, setRows] = useState(p.schedules.map((s) => ({ ...s })))
  const m = useSettingsWrite<typeof rows>('PUT', () => `/settings/practitioners/${p.ulid}/schedules`, (v) => ({ schedules: v }), onClose)
  const upd = (i: number, k: 'start' | 'end', v: string) => setRows(rows.map((r, j) => (j === i ? { ...r, [k]: v } : r)))
  const copyMonday = () => {
    const mon = rows.filter((r) => r.weekday === 1)
    setRows([...mon, ...[2, 3, 4, 5].flatMap((wd) => mon.map((r) => ({ ...r, weekday: wd }))), ...rows.filter((r) => r.weekday >= 6)])
  }
  const firstError = m.error ? Object.values((m.error as { errors?: Record<string, string[]> }).errors ?? {})[0]?.[0] ?? formError(m.error) : null

  return (
    <Modal open onClose={onClose} title={t('settings.schedules')} wide>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(rows) }}>
        <div className="flex flex-col divide-y divide-line-soft">
          {WEEK.map((wd) => (
            <div key={wd} className="flex flex-wrap items-center gap-2 py-2.5">
              <span className="w-12 font-semibold">{days[wd % 7]}</span>
              {rows.map((r, i) => r.weekday !== wd ? null : (
                <span key={i} className="flex items-center gap-1 rounded-xl bg-paper p-1">
                  <TimeInput key={`${i}-${r.weekday}-s`} label={t('settings.f.from')} value={r.start} onChange={(v) => upd(i, 'start', v)} />
                  <span className="text-muted">–</span>
                  <TimeInput key={`${i}-${r.weekday}-e`} label={t('settings.f.to')} value={r.end} onChange={(v) => upd(i, 'end', v)} />
                  <button type="button" aria-label={t('common.delete')} className="p-1.5 text-muted hover:text-danger" onClick={() => setRows(rows.filter((_, j) => j !== i))}><Trash2 size={15} /></button>
                </span>
              ))}
              {!rows.some((r) => r.weekday === wd) && <span className="text-sm text-muted">{t('settings.f.closed')}</span>}
              <button type="button" className="ms-auto flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-semibold text-accent hover:bg-accent-soft"
                onClick={() => setRows([...rows, { weekday: wd, start: rows.some((r) => r.weekday === wd) ? '15:00' : '09:00', end: rows.some((r) => r.weekday === wd) ? '19:00' : '13:00' }])}>
                <Plus size={15} />{t('settings.f.addRange')}
              </button>
            </div>
          ))}
        </div>
        <button type="button" onClick={copyMonday} className="mt-3 flex items-center gap-1.5 text-sm font-semibold text-accent"><Copy size={15} />{t('settings.f.copyMonday')}</button>
        <Actions pending={m.isPending} onClose={onClose} error={firstError} />
      </form>
    </Modal>
  )
}

// ---------------------------------------------------------------- Absences

export function AbsenceForm({ p, onClose }: { p: Practitioner; onClose: () => void }) {
  const { t } = useTranslation()
  const today = new Date().toISOString().slice(0, 10)
  const [f, setF] = useState({ type: 'holiday', reason: '', from: today, to: today })
  const [conflicts, setConflicts] = useState<number | null>(null)
  const m = useSettingsWrite<typeof f>('POST', () => `/settings/practitioners/${p.ulid}/absences`, (v) => v, (d) => (d.conflicts ? setConflicts(d.conflicts) : onClose()))
  const err = (k: string) => fieldError(m.error, k)

  return (
    <Modal open onClose={onClose} title={t('settings.f.addAbsence')}>
      {conflicts ? (
        <>
          <p className="rounded-lg bg-cta-soft px-3 py-3 text-[15px] text-[#8A3D12]">{t('settings.f.conflicts', { count: conflicts })}</p>
          <div className="mt-5 flex justify-end"><Button variant="dark" onClick={onClose}>{t('common.close')}</Button></div>
        </>
      ) : (
        <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4">
          <Field label={t('settings.f.absenceType')}>
            <select className={inputCls} value={f.type} onChange={(e) => setF({ ...f, type: e.target.value })}>
              {['holiday', 'absence', 'training'].map((k) => <option key={k} value={k}>{t(`settings.absence.${k}`)}</option>)}
            </select>
          </Field>
          <div className="grid grid-cols-2 gap-3">
            <Field label={t('settings.f.from')} error={err('from')}><input type="date" required className={inputCls} value={f.from} onChange={(e) => setF({ ...f, from: e.target.value, to: e.target.value > f.to ? e.target.value : f.to })} /></Field>
            <Field label={t('settings.f.to')} error={err('to')}><input type="date" required min={f.from} className={inputCls} value={f.to} onChange={(e) => setF({ ...f, to: e.target.value })} /></Field>
          </div>
          <Field label={t('settings.f.reason')}><input className={inputCls} value={f.reason} onChange={(e) => setF({ ...f, reason: e.target.value })} placeholder={t('settings.f.reasonHint')} /></Field>
          <Actions pending={m.isPending} onClose={onClose} error={formError(m.error)} label={t('common.add')} />
        </form>
      )}
    </Modal>
  )
}

// ---------------------------------------------------------------- Types de rendez-vous

export function TypeForm({ type, onClose }: { type: ApptType | null; onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({
    name_fr: type?.name_fr ?? '', name_ar: type?.name_ar ?? '', duration_minutes: type?.duration_minutes ?? 20, color: type?.color ?? '#176B57',
    default_price: type?.default_price ?? '', is_bookable_online: type?.is_bookable_online ?? true, new_patients_only: type?.new_patients_only ?? false, is_active: type?.is_active ?? true,
  })
  const m = useSettingsWrite<typeof f>(type ? 'PATCH' : 'POST', () => (type ? `/settings/appointment-types/${type.id}` : '/settings/appointment-types'),
    (v) => ({ ...v, default_price: v.default_price === '' ? null : v.default_price, name_ar: v.name_ar || null }), onClose)
  const err = (k: string) => fieldError(m.error, k)

  return (
    <Modal open onClose={onClose} title={type ? type.name_fr : t('settings.f.newType')}>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4">
        <Field label={t('settings.f.typeName')} error={err('name_fr')}><input required className={inputCls} value={f.name_fr} onChange={(e) => setF({ ...f, name_fr: e.target.value })} /></Field>
        <Field label={t('settings.f.typeNameAr')} error={err('name_ar')}><input dir="rtl" className={inputCls} value={f.name_ar} onChange={(e) => setF({ ...f, name_ar: e.target.value })} /></Field>
        <div className="grid grid-cols-[1fr_1fr_80px] gap-3">
          <Field label={t('settings.f.duration')} error={err('duration_minutes')}>
            <select className={inputCls} value={f.duration_minutes} onChange={(e) => setF({ ...f, duration_minutes: Number(e.target.value) })}>
              {[10, 15, 20, 30, 40, 45, 60, 90].map((n) => <option key={n} value={n}>{t('settings.duration', { n })}</option>)}
            </select>
          </Field>
          <Field label={t('settings.price')} error={err('default_price')}><input inputMode="decimal" className={inputCls} value={f.default_price} onChange={(e) => setF({ ...f, default_price: e.target.value })} placeholder="MAD" /></Field>
          <Field label={t('settings.f.color')}><input type="color" className={`${inputCls} p-1`} value={f.color} onChange={(e) => setF({ ...f, color: e.target.value })} /></Field>
        </div>
        <div>
          <Toggle label={t('settings.f.bookable')} hint={t('settings.f.bookableHint')} checked={f.is_bookable_online} onChange={(v) => setF({ ...f, is_bookable_online: v })} />
          <Toggle label={t('settings.f.newOnly')} checked={f.new_patients_only} onChange={(v) => setF({ ...f, new_patients_only: v })} />
          {type && <Toggle label={t('settings.f.active')} hint={t('settings.f.activeHint')} checked={f.is_active} onChange={(v) => setF({ ...f, is_active: v })} />}
        </div>
        <Actions pending={m.isPending} onClose={onClose} error={formError(m.error)} />
      </form>
    </Modal>
  )
}

// ---------------------------------------------------------------- Invitation

export function InviteForm({ onClose }: { onClose: () => void }) {
  const { t } = useTranslation()
  const [f, setF] = useState({ email: '', role: 'secretary' })
  const m = useSettingsWrite<typeof f>('POST', () => '/settings/invitations', (v) => v, onClose)
  const err = (k: string) => fieldError(m.error, k)
  return (
    <Modal open onClose={onClose} title={t('settings.f.invite')}>
      <form onSubmit={(e) => { e.preventDefault(); m.mutate(f) }} className="grid gap-4">
        <Field label={t('patients.email')} error={err('email')}><input type="email" required autoFocus className={inputCls} value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} /></Field>
        <Field label={t('settings.f.role')} error={err('role')}>
          <select className={inputCls} value={f.role} onChange={(e) => setF({ ...f, role: e.target.value })}>
            {['secretary', 'practitioner', 'nurse', 'accountant'].map((r) => <option key={r} value={r}>{t(`roles.${r}`)}</option>)}
          </select>
        </Field>
        <p className="text-[13px] text-muted">{t(`settings.roleHint.${f.role}`)}</p>
        <Actions pending={m.isPending} onClose={onClose} error={formError(m.error)} label={t('settings.f.send')} />
      </form>
    </Modal>
  )
}
