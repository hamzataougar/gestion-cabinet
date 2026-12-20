import { useQuery } from '@tanstack/react-query'
import { CalendarOff, Pencil, Plus, ShieldAlert, ShieldCheck, X } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { AbsenceForm, CabinetForm, InviteForm, PractitionerForm, ScheduleForm, TypeForm } from '../components/SettingsForms'
import { ActsCard, DocumentsCard, PractitionerImages, ReminderMessageCard, SecurityCard } from '../components/SettingsV1'
import { Avatar, Button, Card, CardTitle, ErrorBox, PageHeader, Spinner, StatusBadge } from '../components/ui'
import { api } from '../lib/api'
import { useCan, useMe } from '../lib/auth'
import { date, money, phone } from '../lib/format'
import { useSettingsWrite, type ApptType, type Practitioner, type SettingsData } from '../lib/settings'

type Editing =
  | { kind: 'cabinet' } | { kind: 'invite' } | { kind: 'type'; type: ApptType | null }
  | { kind: 'practitioner' | 'schedule' | 'absence'; p: Practitioner } | null

const EditBtn = ({ onClick, label }: { onClick: () => void; label: string }) => (
  <Button variant="ghost" className="h-9" onClick={onClick}><Pencil size={15} />{label}</Button>
)

export function SettingsPage() {
  const { t } = useTranslation()
  const can = useCan()
  const { data: me } = useMe()
  const q = useQuery({ queryKey: ['settings'], queryFn: () => api<SettingsData>('/settings') })
  const [edit, setEdit] = useState<Editing>(null)
  const removeAbsence = useSettingsWrite<number>('DELETE', (id) => `/settings/absences/${id}`)
  const auto = useMe().data?.messaging === 'auto'
  const reminder = useSettingsWrite<{ is_active: boolean; minutes_before: number }>('PUT', () => '/settings/reminders')
  const revoke = useSettingsWrite<number>('DELETE', (id) => `/settings/invitations/${id}`)
  const member = useSettingsWrite<{ ulid: string; role?: string; status?: string }>('PATCH', (v) => `/settings/team/${v.ulid}`, ({ ulid: _u, ...rest }) => rest)

  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const d = q.data
  const days = t('settings.days', { returnObjects: true }) as string[]
  const close = () => setEdit(null)
  const rule = d.reminders.find((r) => r.channel === 'whatsapp') ?? { is_active: false, minutes_before: 1440 }
  const c = d.cabinet

  return (
    <>
      <PageHeader title={t('settings.title')} />
      <div className="grid gap-5 xl:grid-cols-2">
        <Card>
          <CardTitle action={<EditBtn label={t('common.change')} onClick={() => setEdit({ kind: 'cabinet' })} />}>{t('settings.cabinet')}</CardTitle>
          <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-[15px]">
            <dt className="text-muted">{t('settings.f.name')}</dt><dd className="font-semibold">{c.name}</dd>
            <dt className="text-muted">{t('settings.f.address')}</dt><dd><bdi>{[c.address, c.postal_code, c.city].filter(Boolean).join(', ') || '—'}</bdi></dd>
            <dt className="text-muted">{t('patients.phone')}</dt><dd dir="ltr" className="text-start">{phone(c.phone) || '—'}</dd>
            <dt className="text-muted">WhatsApp</dt><dd dir="ltr" className="text-start">{phone(c.whatsapp_phone) || '—'}</dd>
            <dt className="text-muted">{t('patients.email')}</dt><dd>{c.email ?? '—'}</dd>
            <dt className="text-muted">ICE</dt><dd className="tabular">{c.ice ?? '—'}</dd>
            {d.settings && <>
              <dt className="text-muted">{t('settings.f.slot')}</dt><dd>{t('settings.duration', { n: d.settings.slot_minutes })}</dd>
              <dt className="text-muted">{t('settings.f.nextInvoice')}</dt><dd className="tabular">{d.settings.invoice_prefix}-{new Date().getFullYear()}-{String(d.settings.invoice_next_number).padStart(5, '0')}</dd>
              <dt className="text-muted">{t('settings.f.payments')}</dt><dd>{d.settings.payment_methods.map((k) => t(`billing.method.${k}`)).join(', ')}</dd>
            </>}
          </dl>
        </Card>
        <div className="flex flex-col gap-5">
          {d.settings && <ReminderMessageCard key={JSON.stringify(d.settings.reminder_message)} d={d} />}
          {auto && <Card>
            <CardTitle>{t('settings.reminders')}</CardTitle>
            <div className="flex flex-wrap items-center gap-3">
              <label className="flex cursor-pointer items-center gap-2.5 font-medium">
                <input type="checkbox" className="size-4 accent-[#176B57]" checked={rule.is_active} disabled={reminder.isPending}
                  onChange={(e) => reminder.mutate({ is_active: e.target.checked, minutes_before: rule.minutes_before })} />
                {t('settings.reminderOn')}
              </label>
              <select aria-label={t('settings.reminderWhen')} className="h-10 rounded-xl border-[1.5px] border-line bg-card px-2" value={rule.minutes_before} disabled={reminder.isPending || !rule.is_active}
                onChange={(e) => reminder.mutate({ is_active: rule.is_active, minutes_before: Number(e.target.value) })}>
                {[120, 720, 1440, 2880].map((m) => <option key={m} value={m}>{t('messages.before', { h: m / 60 })}</option>)}
              </select>
            </div>
            <p className="mt-2 text-[13px] text-muted">{t('settings.reminderHint')}</p>
          </Card>}
          <Card>
            <CardTitle>{t('settings.license')}</CardTitle>
            {d.license && <p className="text-[15px]"><span className="font-semibold">{d.license.name}</span> · {date(d.license.purchased_on)} · {t('settings.seats', { count: d.license.max_practitioners })}</p>}
            {d.service_contract && (
              <div className="mt-3 flex items-center justify-between rounded-xl bg-accent-soft p-4">
                <div><p className="font-semibold text-ink">{d.service_contract.name}</p><p className="text-sm text-muted">{t('settings.until', { date: date(d.service_contract.ends_on) })}</p></div>
                <StatusBadge status={d.service_contract.status} />
              </div>
            )}
          </Card>
        </div>
      </div>

      <Card>
        <CardTitle action={can('team.manage') && <Button variant="ghost" className="h-9" onClick={() => setEdit({ kind: 'invite' })}><Plus size={16} />{t('settings.f.invite')}</Button>}>{t('settings.team')}</CardTitle>
        <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
          {d.team.map((m) => {
            const locked = m.is_owner || m.email === me?.user.email || !can('team.manage')
            const role = m.roles.find((r) => r !== 'owner') ?? m.roles[0]
            return (
              <div key={m.ulid} className={`flex items-start gap-3 rounded-xl border border-line-soft p-4 ${m.status === 'disabled' ? 'opacity-60' : ''}`}>
                <Avatar name={m.name} />
                <div className="min-w-0 flex-1">
                  <p className="font-semibold">{m.name}</p>
                  <p className="truncate text-[13px] text-muted">{m.job_title ?? m.email}</p>
                  {locked ? (
                    <div className="mt-2 flex flex-wrap gap-1.5">{m.roles.map((r) => <span key={r} className="rounded-full bg-paper px-2.5 py-0.5 text-xs font-semibold text-ink">{t(`roles.${r}`, { defaultValue: r })}</span>)}</div>
                  ) : (
                    <div className="mt-2 flex flex-wrap items-center gap-2">
                      <select aria-label={t('settings.f.role')} className="h-8 rounded-lg border border-line bg-card px-1.5 text-[13px]" value={role} disabled={member.isPending}
                        onChange={(e) => member.mutate({ ulid: m.ulid, role: e.target.value })}>
                        {['practitioner', 'secretary', 'nurse', 'accountant'].map((r) => <option key={r} value={r}>{t(`roles.${r}`)}</option>)}
                      </select>
                      <button className={`text-[13px] font-semibold ${m.status === 'disabled' ? 'text-accent' : 'text-danger'}`} disabled={member.isPending}
                        onClick={() => (m.status === 'disabled' || confirm(t('settings.disableConfirm', { name: m.name }))) && member.mutate({ ulid: m.ulid, status: m.status === 'disabled' ? 'active' : 'disabled' })}>
                        {m.status === 'disabled' ? t('settings.enable') : t('settings.disable')}
                      </button>
                    </div>
                  )}
                </div>
                <span title={t('settings.twoFactor')}>{m.two_factor ? <ShieldCheck size={18} className="text-accent" /> : <ShieldAlert size={18} className="text-cta" />}</span>
              </div>
            )
          })}
          {d.invitations.map((i) => (
            <div key={i.id} className="flex items-start gap-3 rounded-xl border border-dashed border-line p-4">
              <div className="min-w-0 flex-1">
                <p className="truncate font-semibold">{i.email}</p>
                <p className="text-[13px] text-muted">{t(`roles.${i.role}`)} · {t('settings.invitedUntil', { date: date(i.expires_at, { day: 'numeric', month: 'short' }) })}</p>
              </div>
              {can('team.manage') && <button aria-label={t('settings.revoke')} title={t('settings.revoke')} className="p-1 text-muted hover:text-danger" onClick={() => revoke.mutate(i.id)}><X size={16} /></button>}
            </div>
          ))}
        </div>
      </Card>

      {d.practitioners.map((p) => (
        <Card key={p.ulid}>
          <CardTitle action={<EditBtn label={t('common.change')} onClick={() => setEdit({ kind: 'practitioner', p })} />}>
            <span className="me-2 inline-block size-3 rounded-full align-middle" style={{ background: p.color }} />{p.name} <span className="text-base font-normal text-muted">· {p.specialty ?? '—'}</span>
          </CardTitle>
          <div className="grid gap-6 lg:grid-cols-2">
            <div>
              <div className="mb-2 flex items-center justify-between">
                <p className="text-sm font-semibold text-muted">{t('settings.schedules')}</p>
                <button className="text-sm font-semibold text-accent" onClick={() => setEdit({ kind: 'schedule', p })}>{t('common.change')}</button>
              </div>
              <div className="grid grid-cols-7 gap-1.5 text-center text-sm">
                {[1, 2, 3, 4, 5, 6, 7].map((wd) => {
                  const slots = p.schedules.filter((s) => s.weekday === wd)
                  return (
                    <div key={wd} className={`rounded-lg p-2 ${slots.length ? 'bg-accent-soft' : 'bg-paper text-muted'}`}>
                      <p className="font-semibold">{days[wd % 7]}</p>
                      {slots.map((s, i) => <p key={i} dir="ltr" className="tabular text-[11px]">{s.start}–{s.end}</p>)}
                    </div>
                  )
                })}
              </div>
              <div className="mt-4 mb-2 flex items-center justify-between">
                <p className="text-sm font-semibold text-muted">{t('settings.absences')}</p>
                <button className="text-sm font-semibold text-accent" onClick={() => setEdit({ kind: 'absence', p })}>{t('common.add')}</button>
              </div>
              {p.absences.length === 0 ? <p className="text-sm text-muted">{t('settings.noAbsence')}</p> : p.absences.map((a) => (
                <p key={a.id} className="flex items-center gap-2 border-t border-line-soft py-2 text-[15px] first:border-0">
                  <CalendarOff size={16} className="text-cta" />
                  <span className="flex-1">{t(`settings.absence.${a.type}`, { defaultValue: a.type })} · {date(a.starts_at, { day: 'numeric', month: 'short' })} → {date(a.ends_at, { day: 'numeric', month: 'short' })}{a.reason && <span className="text-muted"> · {a.reason}</span>}</span>
                  <button aria-label={t('common.delete')} className="p-1 text-muted hover:text-danger" disabled={removeAbsence.isPending} onClick={() => removeAbsence.mutate(a.id)}><X size={15} /></button>
                </p>
              ))}
            </div>
            <div>
              <p className="mb-2 text-sm font-semibold text-muted">{t('settings.online')}</p>
              {p.online_booking?.is_enabled ? (
                <ul className="space-y-1 text-[15px]">
                  <li className="flex items-center gap-2"><StatusBadge status="active" /> {t('settings.enabled')}</li>
                  <li>{t('settings.notice', { h: p.online_booking.min_notice_hours, d: p.online_booking.max_days_ahead })}</li>
                  <li>{p.online_booking.requires_confirmation ? t('settings.validation') : t('settings.autoConfirm')}</li>
                  {!p.online_booking.allow_new_patients && <li>{t('settings.knownOnly')}</li>}
                </ul>
              ) : <p className="flex items-center gap-2 text-[15px]"><StatusBadge status="draft" /> {t('settings.disabled')}</p>}
              <dl className="mt-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5 text-[15px]">
                <dt className="text-muted">INPE</dt><dd className="tabular">{p.inpe ?? '—'}</dd>
                <dt className="text-muted">{t('settings.f.fee')}</dt><dd>{p.default_fee ? money(p.default_fee) : '—'}</dd>
              </dl>
            </div>
          </div>
          <PractitionerImages p={p} />
        </Card>
      ))}

      <div className="grid items-start gap-5 xl:grid-cols-2"><DocumentsCard d={d} /><SecurityCard d={d} /></div>

      <Card>
        <CardTitle action={<Button variant="ghost" className="h-9" onClick={() => setEdit({ kind: 'type', type: null })}><Plus size={16} />{t('common.add')}</Button>}>{t('settings.types')}</CardTitle>
        {d.appointment_types.map((a) => (
          <button key={a.id} onClick={() => setEdit({ kind: 'type', type: a })}
            className={`flex w-full items-center gap-3 border-t border-line-soft py-2.5 text-start first:border-0 hover:bg-paper ${a.is_active ? '' : 'opacity-50'}`}>
            <span className="size-3 shrink-0 rounded-full" style={{ background: a.color }} />
            <span className="min-w-0 flex-1 truncate">{a.name_fr}{!a.is_active && ` · ${t('settings.inactive')}`}</span>
            {a.is_bookable_online && <span className="hidden rounded-full bg-accent-soft px-2 py-0.5 text-xs font-semibold text-[#145746] sm:inline">{t('settings.onlineShort')}</span>}
            <span className="tabular text-sm text-muted">{t('settings.duration', { n: a.duration_minutes })}</span>
            <span className="tabular w-24 text-end font-semibold">{a.default_price ? money(a.default_price) : '—'}</span>
          </button>
        ))}
      </Card>

      <ActsCard acts={d.acts} />

      {edit?.kind === 'cabinet' && <CabinetForm d={d} onClose={close} />}
      {edit?.kind === 'practitioner' && <PractitionerForm p={edit.p} d={d} onClose={close} />}
      {edit?.kind === 'schedule' && <ScheduleForm p={edit.p} onClose={close} />}
      {edit?.kind === 'absence' && <AbsenceForm p={edit.p} onClose={close} />}
      {edit?.kind === 'type' && <TypeForm type={edit.type} onClose={close} />}
      {edit?.kind === 'invite' && <InviteForm onClose={close} />}
    </>
  )
}
