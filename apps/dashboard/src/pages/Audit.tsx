import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useNavigate, useSearch } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { Card, Empty, ErrorBox, inputCls, PageHeader, Pager, Spinner, Table, Td } from '../components/ui'
import { api, qs } from '../lib/api'
import { date, time } from '../lib/format'
import type { Paginated } from '../lib/types'

interface Entry { id: number; at: string; action: string; subject: string | null; user: string | null; patient: { ulid: string; name: string } | null; ip: string | null }
const ACTIONS = ['view', 'create', 'update', 'delete', 'print', 'export', 'login', 'login_failed'] as const
export interface AuditSearch { patient?: string; user?: string; action?: string; from?: string; to?: string; page?: number }

export function AuditPage() {
  const { t } = useTranslation()
  const s = useSearch({ from: '/app/journal' })
  const navigate = useNavigate({ from: '/journal' })
  const set = (p: AuditSearch) => navigate({ search: { ...s, page: undefined, ...p }, replace: true })
  const q = useQuery({ queryKey: ['audit', s], queryFn: () => api<Paginated<Entry> & { users: { ulid: string; name: string }[] }>(`/audit-logs${qs({ ...s })}`), placeholderData: keepPreviousData })
  const patient = s.patient ? q.data?.data.find((e) => e.patient)?.patient?.name : undefined

  return (
    <>
      <PageHeader title={t('audit.title')} />
      <p className="-mt-3 text-muted">{t('audit.subtitle')}</p>
      <Card>
        <div className="mb-4 flex flex-wrap items-center gap-3">
          <select aria-label={t('audit.who')} className={inputCls} value={s.user ?? ''} onChange={(e) => set({ user: e.target.value || undefined })}>
            <option value="">{t('audit.everyone')}</option>{q.data?.users.map((u) => <option key={u.ulid} value={u.ulid}>{u.name}</option>)}
          </select>
          <select aria-label={t('audit.what')} className={inputCls} value={s.action ?? ''} onChange={(e) => set({ action: e.target.value || undefined })}>
            <option value="">{t('audit.everyAction')}</option>{ACTIONS.map((a) => <option key={a} value={a}>{t(`audit.action.${a}`)}</option>)}
          </select>
          <label className="flex items-center gap-2 text-sm">{t('audit.from')}<input type="date" className={inputCls} value={s.from ?? ''} onChange={(e) => set({ from: e.target.value || undefined })} /></label>
          <label className="flex items-center gap-2 text-sm">{t('audit.to')}<input type="date" className={inputCls} value={s.to ?? ''} onChange={(e) => set({ to: e.target.value || undefined })} /></label>
          {s.patient && (
            <span className="inline-flex items-center gap-2 rounded-full bg-accent-soft px-3 py-1.5 text-sm font-semibold text-ink">
              {t('audit.onlyPatient', { name: patient ?? '…' })}<button className="text-accent underline" onClick={() => set({ patient: undefined })}>{t('audit.clear')}</button>
            </span>
          )}
        </div>
        {q.isError ? <ErrorBox error={q.error} onRetry={() => q.refetch()} /> : q.isPending ? <Spinner /> : q.data.data.length === 0 ? <Empty /> : (
          <>
            <Table head={[t('audit.when'), t('audit.who'), t('audit.what'), t('audit.patient'), t('audit.ip')]}>
              {q.data.data.map((e) => (
                <tr key={e.id}>
                  <Td className="tabular whitespace-nowrap">{date(e.at)} · {time(e.at)}</Td>
                  <Td className="font-medium">{e.user ?? <span className="text-muted">{t('audit.visitor')}</span>}</Td>
                  <Td><span className={e.action === 'login_failed' || e.action === 'delete' ? 'font-semibold text-danger' : ''}>{t(`audit.action.${e.action}`)}</span>{e.subject && !e.action.startsWith('login') && <span className="text-muted"> · {t(`audit.subject.${e.subject}`, { defaultValue: e.subject })}</span>}</Td>
                  <Td>{e.patient ? <Link to="/patients/$ulid" params={{ ulid: e.patient.ulid }} className="text-accent">{e.patient.name}</Link> : '—'}</Td>
                  <Td className="tabular text-muted"><span dir="ltr">{e.ip}</span></Td>
                </tr>
              ))}
            </Table>
            <Pager page={q.data.meta.page} last={q.data.meta.last_page} onChange={(page) => navigate({ search: { ...s, page } })} />
          </>
        )}
      </Card>
    </>
  )
}
