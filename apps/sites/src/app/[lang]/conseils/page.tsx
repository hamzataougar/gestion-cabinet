import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { getSite, type Locale } from '@/lib/api'
import { fmtDate, href, t } from '@/lib/i18n'

export const metadata: Metadata = { title: 'Conseils santé' }

export default async function Posts({ params }: { params: Promise<{ lang: string }> }) {
  const locale = ((await params).lang === 'ar' ? 'ar' : 'fr') as Locale
  const data = await getSite()
  if (!data) notFound()
  const L = t(locale)
  return (
    <section className="mx-auto max-w-[1200px] px-5 py-16 sm:px-8">
      <h1 className="mb-10 font-serif text-[44px] font-medium">{L.advice}</h1>
      <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        {data.posts.map((p) => (
          <Link key={p.slug} href={href(locale, `/conseils/${p.slug}`)} className="block rounded-[20px] border border-line bg-paper p-6 text-ink hover:shadow-md">
            <p className="text-primary mb-2 text-[13px] font-semibold">{p.category}{p.published_at && ` · ${fmtDate(locale, p.published_at, { day: 'numeric', month: 'long', year: 'numeric' })}`}</p>
            <h2 dir="auto" className="mb-2 font-serif text-2xl font-medium">{p.title}</h2>
            {p.excerpt && !/^\[.*\]$/.test(p.excerpt) && <p className="text-body">{p.excerpt}</p>}
          </Link>
        ))}
      </div>
    </section>
  )
}
