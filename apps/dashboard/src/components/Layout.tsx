import { Link, Outlet, useNavigate } from '@tanstack/react-router'
import clsx from 'clsx'
import {
  BarChart3, CalendarDays, ShieldAlert, ShieldCheck, CreditCard, FileText, Globe, LogOut, Menu, MessageCircle, PhoneCall, Pill, Search, Settings, Stethoscope, Sun, Users, X,
} from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useQuery } from '@tanstack/react-query'
import { useCan, useLogout, useMe } from '../lib/auth'
import { AdminLink } from '../pages/Admin'
import { api, currentCabinet, onCabinetChange, setCabinet } from '../lib/api'
import { date, num } from '../lib/format'
import { Button } from './ui'
import { AppointmentModal } from './AppointmentModal'
import { PrescriptionBuilder } from './PrescriptionBuilder'
import { AccountSecurity, TwoFactorGate } from './AccountSecurity'

export const NAV = [
  { to: '/', key: 'today', icon: Sun, perm: 'appointments.view' },
  { to: '/agenda', key: 'agenda', icon: CalendarDays, perm: 'appointments.view' },
  { to: '/appels', key: 'calls', icon: PhoneCall, perm: 'appointments.view' },
  { to: '/patients', key: 'patients', icon: Users, perm: 'patients.view' },
  { to: '/consultations', key: 'consultations', icon: Stethoscope, perm: 'medical.view' },
  { to: '/ordonnances', key: 'prescriptions', icon: Pill, perm: 'medical.view' },
  { to: '/facturation', key: 'billing', icon: CreditCard, perm: 'billing.view' },
  { to: '/messages', key: 'messages', icon: MessageCircle, perm: 'messages.view' },
  { to: '/site', key: 'site', icon: Globe, perm: 'site.manage' },
  { to: '/statistiques', key: 'stats', icon: BarChart3, perm: 'stats.view' },
  { to: '/parametres', key: 'settings', icon: Settings, perm: 'settings.manage' },
] as const

export function Layout() {
  const { t, i18n } = useTranslation()
  const { data: me } = useMe()
  const can = useCan()
  const logout = useLogout()
  const navigate = useNavigate()
  const [menuOpen, setMenuOpen] = useState(false)
  const [securityOpen, setSecurityOpen] = useState(false)
  const [rdvOpen, setRdvOpen] = useState(false)
  const [rxOpen, setRxOpen] = useState(false)
  const [q, setQ] = useState('')
  const searchRef = useRef<HTMLInputElement>(null)

  const notif = useQuery({
    queryKey: ['notifications'],
    queryFn: () => api<{ pending_appointments: number; calls_todo: number; new_messages: number; credits: number; contract_ends_on: string | null }>('/notifications'),
    refetchInterval: 60_000,
  })
  // Le cabinet affiché est toujours celui des requêtes suivantes, même si le choix n'était pas encore enregistré.
  useEffect(() => { if (me && me.cabinets.length > 1 && !currentCabinet()) setCabinet(me.cabinet.ulid) }, [me])
  const badge: Partial<Record<string, number>> = { today: notif.data?.pending_appointments, calls: notif.data?.calls_todo, messages: notif.data?.new_messages }
  const credits = notif.data?.credits ?? me?.cabinet.message_credit_balance ?? 0
  const contractEnd = notif.data?.contract_ends_on
  const contractDays = contractEnd ? (new Date(contractEnd).getTime() - Date.now()) / 86_400_000 : null

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault()
        searchRef.current?.focus()
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [])

  useEffect(() => onCabinetChange(() => window.location.assign('/')), [])

  if (!me) return null
  if (me.user.two_factor_required && !me.user.two_factor_enabled) return <TwoFactorGate onDone={() => undefined} />
  const isPractitioner = me.roles.includes('practitioner')

  return (
    <div className="flex min-h-screen print:block">
      {menuOpen && <div className="fixed inset-0 z-30 bg-ink/40 lg:hidden" onClick={() => setMenuOpen(false)} />}
      <nav
        aria-label="Navigation principale"
        className={clsx(
          'fixed inset-y-0 start-0 z-40 flex w-[260px] flex-col gap-7 bg-ink px-[18px] py-7 text-[#F2F1EA] transition-transform print:hidden lg:sticky lg:top-0 lg:h-screen',
          !menuOpen && 'max-lg:ltr:-translate-x-full max-lg:rtl:translate-x-full',
        )}
      >
        <div className="flex items-center gap-2.5 px-2.5">
          <div className="flex size-9 items-center justify-center rounded-[10px] bg-accent font-display font-bold text-paper">T</div>
          <div className="min-w-0">
            <p className="font-display text-lg font-bold">Tabib Pro</p>
            {me.cabinets.length > 1 ? (
              // Rechargement complet : aucune donnée de l'ancien cabinet ne reste en mémoire.
              <select aria-label={t('common.switchCabinet')} className="-ms-1 w-full max-w-[170px] cursor-pointer truncate rounded bg-transparent text-xs text-mist hover:text-white [&>option]:text-ink" value={me.cabinet.ulid}
                onChange={(e) => { setCabinet(e.target.value); window.location.assign('/') }}>
                {me.cabinets.map((c) => <option key={c.ulid} value={c.ulid}>{c.name}</option>)}
              </select>
            ) : <p className="truncate text-xs text-mist">{me.cabinet.name}</p>}
          </div>
          <button className="ms-auto lg:hidden" aria-label={t('common.close')} onClick={() => setMenuOpen(false)}><X size={20} /></button>
        </div>
        <div className="-mx-1 flex flex-col gap-1 overflow-y-auto px-1 text-[15px]">
          {NAV.filter((n) => can(n.perm)).map(({ to, key, icon: Icon }) => (
            <Link
              key={to}
              to={to}
              onClick={() => setMenuOpen(false)}
              activeOptions={{ exact: to === '/' }}
              className="flex items-center gap-3 rounded-[10px] px-3 py-[11px] text-mist transition-colors hover:bg-ink-2 hover:text-[#F2F1EA]"
              activeProps={{ className: '!bg-ink-3 !text-[#F2F1EA] font-semibold' }}
            >
              <Icon size={18} aria-hidden />
              <span className="flex-1">{t(`nav.${key}`)}</span>
              {!!badge[key] && <span className="tabular rounded-full bg-cta px-2 text-xs font-semibold text-ink" aria-label={t(`nav.badge.${key}`, { n: badge[key] })}>{badge[key]}</span>}
            </Link>
          ))}
        </div>
        <div className="mt-auto flex flex-col gap-3">
          {me.messaging === 'auto' && <div className="rounded-xl bg-ink-2 p-4">
            <p className="mb-1 text-[13px] text-mist">{t('common.credits')}</p>
            <p className={`tabular font-display text-[22px] font-bold ${credits < 50 ? 'text-cta' : ''}`}>{t('common.creditsValue', { n: num(credits) })}</p>
            {credits < 50 && <p className="mt-1 text-[12px] leading-snug text-mist">{t('common.creditsLow')}</p>}
            <div className="mb-2.5" />
            {can('messages.view') && <Link to="/messages" className="text-[13px] font-semibold text-cta">{t('common.reload')}</Link>}
          </div>}
          <button onClick={() => setSecurityOpen(true)} className="flex items-center gap-2 rounded-lg px-2 py-1.5 text-start text-[13px] text-mist hover:bg-ink-2 hover:text-white">
            {me.user.two_factor_enabled ? <ShieldCheck size={15} className="text-cta" /> : <ShieldAlert size={15} className="text-cta" />}
            <span className="min-w-0 flex-1 truncate">{me.user.first_name} {me.user.last_name}</span>
            {!me.user.two_factor_enabled && <span className="rounded bg-cta px-1.5 text-[11px] font-semibold text-ink">2FA</span>}
          </button>
          {me.user.is_platform_admin && <AdminLink />}
          <div className="flex items-center justify-between px-2 text-[13px] text-mist">
            <button className="hover:text-white" onClick={() => i18n.changeLanguage(i18n.language === 'ar' ? 'fr' : 'ar')}>{t('common.language')}</button>
            <button className="flex items-center gap-1.5 hover:text-white" onClick={logout}><LogOut size={14} />{t('common.logout')}</button>
          </div>
        </div>
      </nav>

      <main className="flex min-w-0 flex-1 flex-col gap-6 px-4 pt-5 pb-10 sm:px-9 sm:pt-7">
        <div className="flex flex-wrap items-center justify-between gap-4 print:hidden">
          <button className="rounded-xl border-[1.5px] border-line bg-card p-3 lg:hidden" aria-label="Menu" onClick={() => setMenuOpen(true)}><Menu size={20} /></button>
          {can('patients.view') && <form
            className="flex h-12 max-w-[560px] min-w-[240px] flex-1 items-center gap-2.5 rounded-xl border-[1.5px] border-line bg-card px-3.5 focus-within:border-accent"
            onSubmit={(e) => {
              e.preventDefault()
              navigate({ to: '/patients', search: { search: q, page: 1 } })
            }}
          >
            <Search size={18} className="text-muted" aria-hidden />
            <input ref={searchRef} value={q} onChange={(e) => setQ(e.target.value)} aria-label={t('common.search')} placeholder={t('common.search')} className="min-w-0 flex-1 bg-transparent text-[15px] outline-none" />
            <kbd className="hidden rounded-md border border-[#D6D1C4] px-1.5 py-0.5 text-xs text-muted sm:block">Ctrl K</kbd>
          </form>}
          <div className="flex gap-3">
            {isPractitioner && can('prescriptions.write') && (
              <Button className="hidden h-12 sm:inline-flex" onClick={() => setRxOpen(true)}><FileText size={18} />{t('common.newPrescription')}</Button>
            )}
            {can('appointments.manage') && <Button variant="primary" className="h-12" onClick={() => setRdvOpen(true)}>+ {t('common.newAppointment')}</Button>}
          </div>
        </div>
        {contractDays !== null && contractDays < 30 && (
          <p role="status" className={`rounded-xl px-4 py-3 text-sm ${contractDays < 0 ? 'bg-danger-soft text-danger' : 'bg-cta-soft text-ink'}`}>
            {t(contractDays < 0 ? 'common.contractExpired' : 'common.contractSoon', { date: date(contractEnd!, { day: 'numeric', month: 'long', year: 'numeric' }) })}
          </p>
        )}
        <Outlet />
        {securityOpen && <AccountSecurity onClose={() => setSecurityOpen(false)} />}
      </main>
      <AppointmentModal open={rdvOpen} onClose={() => setRdvOpen(false)} />
      <PrescriptionBuilder open={rxOpen} onClose={() => setRxOpen(false)} />
    </div>
  )
}
