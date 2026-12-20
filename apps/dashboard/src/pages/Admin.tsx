import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { ExternalLink, LogOut, Plus } from 'lucide-react'
import { useState } from 'react'
import { Button, Card, ErrorBox, Field, inputCls, Kpi, Modal, PageHeader, Spinner, Table, Td } from '../components/ui'
import { TwoFactorGate } from '../components/AccountSecurity'
import { api, ApiError } from '../lib/api'
import { useLogout } from '../lib/auth'
import { date, money, num } from '../lib/format'
import { fieldError, formError } from '../lib/settings'

/** Back-office interne de l'équipe Tabib Pro (français uniquement). */

interface AdminCabinet {
  ulid: string; name: string; slug: string; city: string | null; status: 'trial' | 'active' | 'suspended' | 'archived'; credits: number; created_at: string
  owner: { name: string; email: string; two_factor: boolean } | null
  pending_invitation: { email: string; expires_at: string } | null
  license: { code: string; name: string; price_paid: string; max_practitioners: number; purchased_on: string } | null
  contract: { ends_on: string; expired: boolean } | null
  site: { status: 'draft' | 'published' | 'suspended'; url: string } | null
  last_login_at: string | null
  appointments_30d: number
}
interface Overview {
  cabinets: AdminCabinet[]
  plans: { code: string; name: string; type: 'license' | 'credit_pack'; credits: number | null }[]
  cities: { id: number; name_fr: string }[]
  base_domain: string
  messaging: 'manual' | 'auto'
}

export const adminQuery = { queryKey: ['admin'], queryFn: () => api<Overview>('/admin/overview'), retry: false }

const slugify = (s: string) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
  .replace(/^cabinet\s+/, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60)
const soon = (d: string) => (new Date(d).getTime() - Date.now()) / 86_400_000 < 30

export function AdminPage() {
  const q = useQuery(adminQuery)
  const logout = useLogout()
  const [creating, setCreating] = useState(false)
  const [acting, setActing] = useState<{ c: AdminCabinet; kind: 'credits' | 'renew' } | null>(null)

  if (q.error instanceof ApiError && q.error.code === 'two_factor_required') return <TwoFactorGate onDone={() => q.refetch()} />
  if (q.isPending) return <div className="p-10"><Spinner /></div>
  if (q.isError) return <div className="p-10"><ErrorBox error={q.error} onRetry={() => q.refetch()} /></div>
  const { cabinets } = q.data
  const auto = q.data.messaging === 'auto' // sans envoi automatique, les crédits ne servent pas
  const active = cabinets.filter((c) => c.status === 'active' || c.status === 'trial')

  return (
    <div className="min-h-screen bg-paper">
      <header className="flex items-center justify-between bg-ink px-6 py-3 text-paper">
        <div className="flex items-center gap-2.5">
          <div className="flex size-8 items-center justify-center rounded-lg bg-accent font-display font-bold">T</div>
          <span className="font-display text-lg font-bold">Tabib Pro · Back-office</span>
        </div>
        <button onClick={logout} className="flex items-center gap-1.5 text-sm text-mist hover:text-white"><LogOut size={14} />Déconnexion</button>
      </header>
      <main className="mx-auto max-w-7xl p-6">
        <PageHeader eyebrow="Clients" title="Cabinets" actions={<Button variant="primary" onClick={() => setCreating(true)}><Plus size={16} />Nouveau cabinet</Button>} />
        <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <Kpi label="Cabinets actifs" value={num(active.length)} hint={`${cabinets.length} au total`} />
          <Kpi label="En attente d’activation" value={num(cabinets.filter((c) => c.pending_invitation).length)} hint="Invitation non acceptée" />
          <Kpi label="Forfaits à renouveler" tone={cabinets.some((c) => c.contract && soon(c.contract.ends_on)) ? 'danger' : 'muted'}
            value={num(cabinets.filter((c) => c.contract && soon(c.contract.ends_on)).length)} hint="Échéance sous 30 jours ou dépassée" />
          {auto && <Kpi label="Crédits bas" tone={active.some((c) => c.credits < 50) ? 'danger' : 'muted'} value={num(active.filter((c) => c.credits < 50).length)} hint="Moins de 50 messages" />}
        </div>
        <Card className="overflow-x-auto p-0">
          <Table head={['Cabinet', 'Titulaire', 'Licence', 'Forfait annuel', ...(auto ? ['Crédits'] : []), 'Activité', 'Site', '']}>
            {cabinets.map((c) => <Row key={c.ulid} c={c} auto={auto} onAct={(kind) => setActing({ c, kind })} />)}
          </Table>
        </Card>
      </main>
      <CreateCabinet open={creating} onClose={() => setCreating(false)} data={q.data} />
      {acting?.kind === 'credits' && <Credits c={acting.c} plans={q.data.plans} onClose={() => setActing(null)} />}
      {acting?.kind === 'renew' && <Renew c={acting.c} onClose={() => setActing(null)} />}
    </div>
  )
}

function useAdminWrite<V>(method: string, path: (v: V) => string, onDone?: () => void) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (v: V) => api(path(v), { method, json: v }),
    onSuccess: async () => { await qc.invalidateQueries({ queryKey: ['admin'] }); onDone?.() },
  })
}

function Row({ c, auto, onAct }: { c: AdminCabinet; auto: boolean; onAct: (k: 'credits' | 'renew') => void }) {
  const status = useAdminWrite<{ status: string }>('PATCH', () => `/admin/cabinets/${c.ulid}/status`)
  const resend = useAdminWrite<object>('POST', () => `/admin/cabinets/${c.ulid}/invitation`)
  const suspended = c.status === 'suspended'
  const link = 'text-[13px] font-semibold text-accent hover:underline disabled:opacity-50'

  return (
    <tr className={suspended ? 'opacity-60' : undefined}>
      <Td>
        <p className="font-semibold text-ink">{c.name}</p>
        <p className="text-[13px] text-muted">{c.city ?? '—'} · depuis le {date(c.created_at)}{suspended && <span className="ms-1.5 rounded bg-danger-soft px-1.5 font-semibold text-danger">Suspendu</span>}</p>
      </Td>
      <Td>
        {c.owner ? (
          <>
            <p>{c.owner.name}</p>
            <p className="text-[13px] text-muted">{c.owner.email}{!c.owner.two_factor && <span className="ms-1.5 text-danger">· sans 2FA</span>}</p>
          </>
        ) : c.pending_invitation ? (
          <>
            <p className="text-[13px]">Invitation envoyée à {c.pending_invitation.email}</p>
            <button className={link} disabled={resend.isPending} onClick={() => resend.mutate({})}>{resend.isSuccess ? 'Renvoyée ✓' : 'Renvoyer'}</button>
          </>
        ) : '—'}
      </Td>
      <Td>{c.license ? <><p>{c.license.name}</p><p className="tabular text-[13px] text-muted">{money(c.license.price_paid)}</p></> : '—'}</Td>
      <Td>
        {c.contract ? <p className={c.contract.expired ? 'font-semibold text-danger' : soon(c.contract.ends_on) ? 'inline rounded bg-cta-soft px-1 font-semibold text-ink' : undefined}>
          {c.contract.expired ? 'Expiré le ' : 'Jusqu’au '}{date(c.contract.ends_on)}</p> : '—'}
        <button className={link} onClick={() => onAct('renew')}>Renouveler</button>
      </Td>
      {auto && <Td>
        <p className={`tabular ${c.credits < 50 ? 'font-semibold text-danger' : ''}`}>{num(c.credits)}</p>
        <button className={link} onClick={() => onAct('credits')}>Recharger</button>
      </Td>}
      <Td>
        <p className="tabular">{num(c.appointments_30d)} RDV / 30 j</p>
        <p className="text-[13px] text-muted">{c.last_login_at ? `Connexion le ${date(c.last_login_at)}` : 'Jamais connecté'}</p>
      </Td>
      <Td>
        {c.site && (
          <a href={c.site.url} target="_blank" rel="noreferrer" className="flex items-center gap-1 text-[13px] text-accent hover:underline">
            {c.site.status === 'published' ? 'En ligne' : 'Brouillon'}<ExternalLink size={12} />
          </a>
        )}
      </Td>
      <Td>
        <button className={link} disabled={status.isPending} onClick={() => {
          if (suspended || confirm(`Suspendre ${c.name} ? L’équipe n’aura plus accès au tableau de bord et le site sera hors ligne.`)) {
            status.mutate({ status: suspended ? 'active' : 'suspended' })
          }
        }}>{suspended ? 'Réactiver' : 'Suspendre'}</button>
      </Td>
    </tr>
  )
}

function CreateCabinet({ open, onClose, data }: { open: boolean; onClose: () => void; data: Overview }) {
  const initial = { name: '', slug: '', city_id: '', phone: '', owner_email: '', license_plan: 'license_solo', price_paid: '', contract_months: '12', credits: '200', notes: '' }
  const [f, setF] = useState(initial)
  const [slugTouched, setSlugTouched] = useState(false)
  const m = useAdminWrite<typeof f>('POST', () => '/admin/cabinets', () => { setF(initial); setSlugTouched(false); onClose() })
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value })
  const err = (k: string) => fieldError(m.error, k)

  return (
    <Modal open={open} onClose={onClose} title="Nouveau cabinet" wide>
      <form className="grid gap-4 sm:grid-cols-2" onSubmit={(e) => { e.preventDefault(); m.mutate(data.messaging === 'auto' ? f : { ...f, credits: '0' }) }}>
        <Field label="Nom du cabinet" error={err('name')}>
          <input required className={inputCls} value={f.name} placeholder="Cabinet Dr Karim Alaoui"
            onChange={(e) => setF({ ...f, name: e.target.value, slug: slugTouched ? f.slug : slugify(e.target.value) })} />
        </Field>
        <Field label={`Adresse du site (….${data.base_domain})`} error={err('slug')}>
          <input required className={inputCls} dir="ltr" value={f.slug} onChange={(e) => { setSlugTouched(true); setF({ ...f, slug: e.target.value.toLowerCase() }) }} />
        </Field>
        <Field label="Ville" error={err('city_id')}>
          <select required className={inputCls} value={f.city_id} onChange={set('city_id')}>
            <option value="">Choisir…</option>
            {data.cities.map((c) => <option key={c.id} value={c.id}>{c.name_fr}</option>)}
          </select>
        </Field>
        <Field label="Téléphone du cabinet" error={err('phone')}><input className={inputCls} dir="ltr" value={f.phone} onChange={set('phone')} /></Field>
        <Field label="E-mail du médecin titulaire" error={err('owner_email')}>
          <input required type="email" className={inputCls} dir="ltr" value={f.owner_email} onChange={set('owner_email')} />
        </Field>
        <Field label="Licence" error={err('license_plan')}>
          <select className={inputCls} value={f.license_plan} onChange={set('license_plan')}>
            {data.plans.filter((p) => p.type === 'license').map((p) => <option key={p.code} value={p.code}>{p.name}</option>)}
          </select>
        </Field>
        <Field label="Prix payé (MAD)" error={err('price_paid')}><input required type="number" min="0" step="1" className={inputCls} value={f.price_paid} onChange={set('price_paid')} /></Field>
        <Field label="Forfait annuel (mois inclus)" error={err('contract_months')}><input required type="number" min="1" max="36" className={inputCls} value={f.contract_months} onChange={set('contract_months')} /></Field>
        {data.messaging === 'auto' && <Field label="Crédits de messages offerts" error={err('credits')}><input required type="number" min="0" className={inputCls} value={f.credits} onChange={set('credits')} /></Field>}
        <Field label="Notes internes" error={err('notes')}><input className={inputCls} value={f.notes} onChange={set('notes')} /></Field>
        <p className="text-[13px] text-muted sm:col-span-2">
          Le médecin reçoit une invitation par e-mail pour créer son mot de passe. Son site est créé en brouillon : il le publie depuis « Mon site ».
        </p>
        {formError(m.error) && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger sm:col-span-2">{formError(m.error)}</p>}
        <div className="flex justify-end gap-2 sm:col-span-2">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="primary" disabled={m.isPending}>Créer le cabinet et inviter le médecin</Button>
        </div>
      </form>
    </Modal>
  )
}

function Credits({ c, plans, onClose }: { c: AdminCabinet; plans: Overview['plans']; onClose: () => void }) {
  const [f, setF] = useState({ amount: '500', type: 'purchase' })
  const m = useAdminWrite<typeof f>('POST', () => `/admin/cabinets/${c.ulid}/credits`, onClose)

  return (
    <Modal open onClose={onClose} title={`Crédits · ${c.name}`}>
      <p className="mb-4 text-muted">Solde actuel : <b className="tabular text-ink">{num(c.credits)}</b> messages.</p>
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate(f) }}>
        <div className="flex flex-wrap gap-2">
          {plans.filter((p) => p.type === 'credit_pack').map((p) => (
            <Button key={p.code} type="button" onClick={() => setF({ amount: String(p.credits), type: 'purchase' })}>{p.name}</Button>
          ))}
        </div>
        <div className="grid grid-cols-2 gap-3">
          <Field label="Nombre de messages" error={fieldError(m.error, 'amount')}><input required type="number" className={inputCls} value={f.amount} onChange={(e) => setF({ ...f, amount: e.target.value })} /></Field>
          <Field label="Type">
            <select className={inputCls} value={f.type} onChange={(e) => setF({ ...f, type: e.target.value })}>
              <option value="purchase">Achat</option><option value="bonus">Offert</option><option value="adjustment">Correction (±)</option>
            </select>
          </Field>
        </div>
        {formError(m.error) && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="primary" disabled={m.isPending}>Ajouter</Button>
        </div>
      </form>
    </Modal>
  )
}

function Renew({ c, onClose }: { c: AdminCabinet; onClose: () => void }) {
  const [months, setMonths] = useState('12')
  const m = useAdminWrite<{ months: string }>('POST', () => `/admin/cabinets/${c.ulid}/renew`, onClose)

  return (
    <Modal open onClose={onClose} title={`Forfait annuel · ${c.name}`}>
      <p className="mb-4 text-muted">
        {c.contract ? <>Échéance actuelle : <b className="text-ink">{date(c.contract.ends_on)}</b>. {c.contract.expired ? 'Le renouvellement part d’aujourd’hui.' : 'Le renouvellement prolonge à partir de cette date.'}</> : 'Aucun forfait en cours.'}
      </p>
      <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); m.mutate({ months }) }}>
        <Field label="Durée (mois)" error={fieldError(m.error, 'months')}><input required type="number" min="1" max="36" className={inputCls} value={months} onChange={(e) => setMonths(e.target.value)} /></Field>
        {formError(m.error) && <p role="alert" className="rounded-xl bg-danger-soft px-3 py-2 text-sm text-danger">{formError(m.error)}</p>}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="primary" disabled={m.isPending}>Renouveler</Button>
        </div>
      </form>
    </Modal>
  )
}

export function AdminLink() {
  return <Link to="/admin" className="rounded-lg px-2 py-1.5 text-[13px] text-mist hover:bg-ink-2 hover:text-white">Back-office Tabib Pro</Link>
}
