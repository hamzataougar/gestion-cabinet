import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useNavigate, useSearch } from '@tanstack/react-router'
import { Archive, Search, UserPlus } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { PatientForm } from '../components/PatientForm'
import { Avatar, Button, Card, ErrorBox, PageHeader, Pager, Spinner, Table, Td } from '../components/ui'
import { api, qs } from '../lib/api'
import { useCan } from '../lib/auth'
import { date, num } from '../lib/format'
import type { Paginated, PatientRow } from '../lib/types'

export function PatientsPage() {
  const { t } = useTranslation()
  const can = useCan()
  const s = useSearch({ from: '/app/patients' })
  const navigate = useNavigate({ from: '/patients' })
  const [term, setTerm] = useState(s.search ?? '')
  const [creating, setCreating] = useState(false)
  useEffect(() => setTerm(s.search ?? ''), [s.search])
  useEffect(() => {
    const id = setTimeout(() => term !== (s.search ?? '') && navigate({ search: { search: term || undefined, page: 1, archived: s.archived }, replace: true }), 300)
    return () => clearTimeout(id)
  }, [term, s.search, s.archived, navigate])

  const q = useQuery({
    queryKey: ['patients', s.search, s.page, !!s.archived],
    queryFn: () => api<Paginated<PatientRow>>(`/patients${qs({ search: s.search, page: s.page, archived: s.archived ? 1 : undefined })}`),
    placeholderData: keepPreviousData,
  })

  return (
    <>
      <PageHeader
        eyebrow={q.data ? t('patients.count', { n: num(q.data.meta.total) }) : ' '}
        title={s.archived ? t('patients.archived') : t('patients.title')}
        actions={can('patients.manage') && <Button variant="primary" onClick={() => setCreating(true)}><UserPlus size={18} />{t('common.newPatient')}</Button>}
      />
      <Card>
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <label className="flex h-11 w-full max-w-md items-center gap-2 rounded-xl border-[1.5px] border-line px-3 focus-within:border-accent">
          <Search size={16} className="text-muted" />
          <input className="flex-1 bg-transparent outline-none" value={term} onChange={(e) => setTerm(e.target.value)} placeholder={t('common.search')} aria-label={t('common.search')} />
        </label>
        <button className="flex items-center gap-1.5 text-sm font-semibold text-muted hover:text-accent" onClick={() => navigate({ search: { search: s.search, page: 1, archived: s.archived ? undefined : true } })}><Archive size={15} />{s.archived ? t('patients.active') : t('patients.archived')}</button>
        </div>
        {q.isError ? <ErrorBox error={q.error} onRetry={() => q.refetch()} /> : q.isPending ? <Spinner /> : (
          <>
            <Table head={[t('patients.name'), t('patients.file'), t('patients.age'), t('patients.phone'), t('patients.insurer'), t('patients.visits'), t('patients.lastVisit')]}>
              {q.data.data.map((p) => (
                <tr key={p.ulid} className="cursor-pointer hover:bg-paper" onClick={() => navigate({ to: '/patients/$ulid', params: { ulid: p.ulid } })}>
                  <Td>
                    <Link to="/patients/$ulid" params={{ ulid: p.ulid }} className="flex items-center gap-3 font-semibold text-text hover:text-accent">
                      <Avatar name={p.full_name} size={32} color={p.sex === 'female' ? '#3E9B82' : '#176B57'} />{p.full_name}
                    </Link>
                  </Td>
                  <Td className="tabular text-muted">{p.file_number}</Td>
                  <Td className="tabular">{p.age ?? '—'}</Td>
                  <Td className="tabular" ><span dir="ltr">{p.phone ?? '—'}</span></Td>
                  <Td>{p.insurer ? <span className="rounded-full bg-accent-soft px-2.5 py-0.5 text-[13px] font-semibold text-accent">{p.insurer}</span> : <span className="text-muted">—</span>}</Td>
                  <Td className="tabular">{p.appointments_count}</Td>
                  <Td className="text-muted">{date(p.last_visit)}</Td>
                </tr>
              ))}
            </Table>
            {q.data.data.length === 0 && <p className="p-6 text-center text-muted">{t('common.empty')}</p>}
            <Pager page={q.data.meta.page} last={q.data.meta.last_page} onChange={(page) => navigate({ search: { ...s, page } })} />
          </>
        )}
      </Card>
      {creating && <PatientForm onClose={() => setCreating(false)} onSaved={(p) => navigate({ to: '/patients/$ulid', params: { ulid: p.ulid } })} />}
    </>
  )
}
