import { useQuery } from '@tanstack/react-query'
import { ExternalLink, Globe, RotateCcw } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ContentTab, DoctorTab, LookTab, PostsTab, ServicesTab } from '../components/SiteEditor'
import { Bars, Button, Card, CardTitle, ErrorBox, Kpi, PageHeader, Spinner, StatusBadge } from '../components/ui'
import { api } from '../lib/api'
import { date, num, time } from '../lib/format'
import { useSiteWrite, type SiteData } from '../lib/site'

const TABS = ['overview', 'content', 'doctor', 'services', 'posts', 'look'] as const
type Tab = (typeof TABS)[number]

function Overview({ s }: { s: SiteData }) {
  const { t } = useTranslation()
  const sum = (k: keyof SiteData['analytics'][number]) => s.analytics.reduce((a, r) => a + Number(r[k]), 0)
  const publish = useSiteWrite<boolean>('POST', () => '/site/publish', (online) => ({ online }))
  const restore = useSiteWrite<number>('POST', (v) => `/site/versions/${v}/restore`, () => ({}))
  const online = s.status === 'published'

  return (
    <>
      <div className="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <Kpi label={t('site.visitors')} value={num(sum('visitors'))} hint={t('site.analytics')} />
        <Kpi label={t('site.bookings')} value={num(sum('booking_completed'))} tone="accent" hint={`${((sum('booking_completed') / Math.max(1, sum('visitors'))) * 100).toFixed(1)} % ${t('se.conversion')}`} />
        <Kpi label={t('site.whatsapp')} value={num(sum('whatsapp_clicks'))} />
        <Kpi label={t('site.phone')} value={num(sum('phone_clicks'))} />
      </div>
      <div className="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <Card className="min-w-0">
          <CardTitle>{t('site.visitors')} · {t('site.analytics')}</CardTitle>
          {s.analytics.some((r) => r.visitors > 0)
            ? <Bars data={s.analytics.slice(-30).map((r) => ({ label: r.date.slice(8), value: r.visitors }))} />
            : <p className="py-16 text-center text-muted">{t('se.noVisits')}</p>}
        </Card>
        <div className="flex min-w-0 flex-col gap-5">
          <Card>
            <CardTitle action={<StatusBadge status={online ? 'published' : 'draft'} />}>{t('se.publication')}</CardTitle>
            <p className="mb-4 text-[15px] text-muted">{online ? t('se.onlineHint') : t('se.offlineHint')}</p>
            <div className="flex flex-wrap gap-2.5">
              <Button variant="dark" disabled={publish.isPending} onClick={() => publish.mutate(true)}><Globe size={16} />{online ? t('se.republish') : t('se.publish')}</Button>
              {online && <Button disabled={publish.isPending} onClick={() => confirm(t('se.offlineConfirm')) && publish.mutate(false)}>{t('se.unpublish')}</Button>}
            </div>
            <p className="mt-5 mb-1.5 text-sm font-semibold text-muted">{t('site.domains')}</p>
            {s.domains.map((d) => <a key={d.hostname} href={`http://${d.hostname}`} target="_blank" rel="noreferrer" dir="ltr" className="block text-start text-accent hover:underline">{d.hostname}</a>)}
          </Card>
          <Card>
            <CardTitle>{t('se.versions')}</CardTitle>
            {s.versions.length === 0 && <p className="text-sm text-muted">{t('se.noVersion')}</p>}
            {s.versions.map((v, i) => (
              <div key={v.version} className="flex items-center gap-3 border-t border-line-soft py-2 text-[15px] first:border-0">
                <span className="font-semibold">v{v.version}</span>
                <span className="flex-1 text-muted">{date(v.published_at)} · {time(v.published_at)}{i === 0 && ` · ${t('se.current')}`}</span>
                <button className="flex items-center gap-1 text-sm font-semibold text-accent disabled:opacity-40" disabled={restore.isPending}
                  onClick={() => confirm(t('se.restoreConfirm', { n: v.version })) && restore.mutate(v.version)}><RotateCcw size={14} />{t('se.restore')}</button>
              </div>
            ))}
          </Card>
        </div>
      </div>
    </>
  )
}

export function SitePage() {
  const { t } = useTranslation()
  const q = useQuery({ queryKey: ['site'], queryFn: () => api<SiteData>('/site') })
  const [tab, setTab] = useState<Tab>('overview')
  if (q.isError) return <ErrorBox error={q.error} onRetry={() => q.refetch()} />
  if (q.isPending) return <Spinner />
  const s = q.data
  const v = s.versions[0]

  return (
    <>
      <PageHeader
        eyebrow={v ? t('site.version', { n: v.version, date: date(v.published_at) }) : undefined}
        title={t('site.title')}
        actions={<a href={s.url} target="_blank" rel="noreferrer" className="inline-flex h-11 items-center gap-2 rounded-xl bg-ink px-5 font-semibold text-paper"><ExternalLink size={16} />{t('site.open')}</a>}
      />
      <div role="tablist" aria-label={t('site.title')} className="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1">
        {TABS.map((k) => (
          <button key={k} role="tab" aria-selected={tab === k} onClick={() => setTab(k)}
            className={`h-10 shrink-0 rounded-xl px-4 text-[15px] font-semibold transition-colors ${tab === k ? 'bg-ink text-paper' : 'text-ink hover:bg-card'}`}>
            {t(`se.tab.${k}`)}
          </button>
        ))}
      </div>
      <div role="tabpanel" className="flex flex-col gap-5">
        {tab === 'overview' && <Overview s={s} />}
        {tab === 'content' && <ContentTab s={s} />}
        {tab === 'doctor' && <DoctorTab s={s} />}
        {tab === 'services' && <ServicesTab s={s} />}
        {tab === 'posts' && <PostsTab s={s} />}
        {tab === 'look' && <LookTab s={s} />}
      </div>
    </>
  )
}
