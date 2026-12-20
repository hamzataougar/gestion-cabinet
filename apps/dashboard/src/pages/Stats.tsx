import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { Bars, Card, CardTitle, ErrorBox, Kpi, PageHeader, Spinner } from '../components/ui'
import { api } from '../lib/api'
import { date, money, num } from '../lib/format'

interface StatsData {
  weeks: { week_start: string; appointments: number; done: number; no_show: number; cancelled: number; online: number; revenue: number }[]
  last_30_days: { appointments: number; no_show_rate: number; online_rate: number; revenue: number; new_patients: number }
  top_types: { name: string; color: string; n: number }[]
}

export function StatsPage() {
  const { t } = useTranslation()
  const q = useQuery({ queryKey: ['stats'], queryFn: () => api<StatsData>('/stats') })
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const d = q.data
  const l = d.last_30_days
  const wk = (w: string) => date(w, { day: 'numeric', month: 'short' })
  const maxType = Math.max(1, ...d.top_types.map((x) => x.n))

  return (
    <>
      <PageHeader eyebrow={t('stats.last30')} title={t('stats.title')} />
      <div className="grid grid-cols-2 gap-4 xl:grid-cols-5">
        <Kpi label={t('stats.appointments')} value={num(l.appointments)} />
        <Kpi label={t('stats.revenue')} value={money(l.revenue)} tone="accent" />
        <Kpi label={t('stats.online')} value={`${l.online_rate} %`} tone="accent" />
        <Kpi label={t('stats.noShow')} value={`${l.no_show_rate} %`} tone={l.no_show_rate > 10 ? 'danger' : 'muted'} />
        <Kpi label={t('stats.newPatients')} value={num(l.new_patients)} />
      </div>
      <div className="grid gap-5 xl:grid-cols-2">
        <Card>
          <CardTitle>{t('stats.weekly')}</CardTitle>
          <Bars data={d.weeks.map((w) => ({ label: wk(w.week_start), value: w.appointments }))} />
          <div className="mt-4 flex flex-wrap gap-4 text-sm text-muted">
            <span>{t('status.done')} : <b className="text-ink">{num(d.weeks.reduce((a, w) => a + w.done, 0))}</b></span>
            <span>{t('status.no_show')} : <b className="text-danger">{num(d.weeks.reduce((a, w) => a + w.no_show, 0))}</b></span>
            <span>{t('source.online')} : <b className="text-accent">{num(d.weeks.reduce((a, w) => a + w.online, 0))}</b></span>
          </div>
        </Card>
        <Card>
          <CardTitle>{t('stats.revenueWeekly')}</CardTitle>
          <Bars data={d.weeks.map((w) => ({ label: wk(w.week_start), value: w.revenue }))} color="#E9925E" format={money} />
        </Card>
      </div>
      <Card>
        <CardTitle>{t('stats.topTypes')}</CardTitle>
        <div className="flex flex-col gap-3">
          {d.top_types.map((x) => (
            <div key={x.name} className="grid grid-cols-[minmax(0,200px)_1fr_auto] items-center gap-4">
              <span className="truncate">{x.name}</span>
              <div className="h-2.5 rounded-full bg-line-soft"><div className="h-full rounded-full" style={{ width: `${(x.n / maxType) * 100}%`, background: x.color }} /></div>
              <span className="tabular font-semibold">{num(x.n)}</span>
            </div>
          ))}
        </div>
      </Card>
    </>
  )
}
