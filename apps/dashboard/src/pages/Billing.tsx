import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import clsx from 'clsx'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button, Card, CardTitle, ErrorBox, Kpi, PageHeader, Pager, Spinner, StatusBadge, Table, Td } from '../components/ui'
import { InvoiceModal, InvoiceSheet } from '../components/InvoiceModal'
import { useCan } from '../lib/auth'
import { Plus } from 'lucide-react'
import { api, qs } from '../lib/api'
import { date, money } from '../lib/format'
import type { Invoice, Paginated } from '../lib/types'

interface BillingData extends Paginated<Invoice> {
  summary: { collected_today: number; collected_month: number; outstanding: number; by_method: Record<string, string> }
  acts: { id: number; code: string; name: string; price: string }[]
}
const FILTERS = ['', 'issued', 'partially_paid', 'paid'] as const

export function BillingPage() {
  const { t } = useTranslation()
  const [page, setPage] = useState(1)
  const [status, setStatus] = useState<string>('')
  const [open, setOpen] = useState<string | null>(null)
  const [creating, setCreating] = useState(false)
  const can = useCan()
  const q = useQuery({ queryKey: ['invoices', status, page], queryFn: () => api<BillingData>(`/invoices${qs({ status, page })}`), placeholderData: keepPreviousData })

  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const d = q.data
  const methodTotal = Object.values(d.summary.by_method).reduce((s, v) => s + Number(v), 0) || 1

  return (
    <>
      <PageHeader title={t('billing.title')} actions={can('billing.manage') && <Button variant="primary" onClick={() => setCreating(true)}><Plus size={18} />{t('billing.newInvoice')}</Button>} />
      <div className="grid gap-4 sm:grid-cols-3">
        <Kpi label={t('billing.today')} value={money(d.summary.collected_today)} />
        <Kpi label={t('billing.month')} value={money(d.summary.collected_month)} tone="accent" />
        <Kpi label={t('billing.outstanding')} value={money(d.summary.outstanding)} tone="danger" />
      </div>
      <div className="grid gap-5 2xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <Card className="min-w-0">
          <div className="mb-4 flex flex-wrap gap-2">
            {FILTERS.map((f) => (
              <button key={f} onClick={() => { setStatus(f); setPage(1) }} className={clsx('rounded-full px-3.5 py-1.5 text-sm font-semibold', status === f ? 'bg-ink text-paper' : 'bg-paper text-muted hover:text-ink')}>
                {f ? t(`status.${f}`) : t('common.all')}
              </button>
            ))}
          </div>
          <Table head={[t('billing.number'), t('agenda.date'), t('agenda.patient'), t('billing.total'), t('billing.paid'), t('billing.balance'), '']}>
            {d.data.map((i) => (
              <tr key={i.ulid} className="cursor-pointer hover:bg-paper" onClick={() => setOpen(i.ulid)}>
                <Td className="tabular font-semibold whitespace-nowrap">{i.number}</Td>
                <Td className="whitespace-nowrap text-muted">{date(i.issued_on)}</Td>
                <Td>{!can('patients.view') ? i.patient.full_name : <Link to="/patients/$ulid" params={{ ulid: i.patient.ulid }} className="hover:text-accent" onClick={(e) => e.stopPropagation()}>{i.patient.full_name}</Link>}</Td>
                <Td className="tabular whitespace-nowrap">{money(i.total)}</Td>
                <Td className="tabular whitespace-nowrap">{money(i.amount_paid)}</Td>
                <Td className={clsx('tabular whitespace-nowrap', i.balance > 0 && 'font-semibold text-danger')}>{money(i.balance)}</Td>
                <Td><StatusBadge status={i.status} /></Td>
              </tr>
            ))}
          </Table>
          <Pager page={d.meta.page} last={d.meta.last_page} onChange={setPage} />
        </Card>
        <div className="grid min-w-0 items-start gap-5 lg:grid-cols-2 2xl:grid-cols-1">
          <Card>
            <CardTitle>{t('billing.byMethod')}</CardTitle>
            <div className="mb-4 flex h-3 overflow-hidden rounded-full">
              {Object.entries(d.summary.by_method).map(([m, v], i) => (
                <div key={m} style={{ width: `${(Number(v) / methodTotal) * 100}%`, background: ['#176B57', '#E9925E', '#3E9B82', '#0F2E2E'][i % 4] }} />
              ))}
            </div>
            {Object.entries(d.summary.by_method).map(([m, v], i) => (
              <p key={m} className="flex items-center justify-between py-1">
                <span className="flex items-center gap-2"><span className="size-2.5 rounded-full" style={{ background: ['#176B57', '#E9925E', '#3E9B82', '#0F2E2E'][i % 4] }} />{t(`billing.method.${m}`)}</span>
                <span className="tabular font-semibold">{money(v)}</span>
              </p>
            ))}
          </Card>
          <Card>
            <CardTitle>{t('billing.acts')}</CardTitle>
            {d.acts.length === 0 && <p className="text-sm text-muted">{t('settings.noAct')}</p>}
            {d.acts.map((a) => (
              <p key={a.id} className="flex justify-between gap-2 border-t border-line-soft py-2 first:border-0">
                <span><span className="me-2 rounded bg-paper px-1.5 text-xs font-semibold text-muted">{a.code}</span>{a.name}</span>
                <span className="tabular font-semibold">{money(a.price)}</span>
              </p>
            ))}
          </Card>
        </div>
      </div>
      <InvoiceSheet ulid={open} onClose={() => setOpen(null)} canManage={can('billing.manage')} />
      <InvoiceModal open={creating} onClose={() => setCreating(false)} onDone={setOpen} />
    </>
  )
}
