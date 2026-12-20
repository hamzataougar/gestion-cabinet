import type { Metadata } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { getPost, type Locale } from '@/lib/api'
import { fmtDate, href, t } from '@/lib/i18n'

type P = { params: Promise<{ lang: string; slug: string }> }

export async function generateMetadata({ params }: P): Promise<Metadata> {
  const post = await getPost((await params).slug)
  return post ? { title: post.seo_title ?? post.title, description: post.seo_description ?? post.excerpt ?? undefined, openGraph: { type: 'article' } } : {}
}

/** Le contenu des articles est saisi par le médecin : rendu en paragraphes de texte (jamais de HTML brut). */
export default async function PostPage({ params }: P) {
  const { lang, slug } = await params
  const locale = (lang === 'ar' ? 'ar' : 'fr') as Locale
  const post = await getPost(slug)
  if (!post) notFound()
  const L = t(locale)
  return (
    <article className="mx-auto max-w-[760px] px-5 py-16 sm:px-8">
      <Link href={href(locale, '/conseils')} className="text-primary text-sm font-semibold">← {L.advice}</Link>
      <p className="text-primary mt-8 mb-3 text-sm font-semibold">{post.category}{post.published_at && ` · ${fmtDate(locale, post.published_at, { day: 'numeric', month: 'long', year: 'numeric' })}`}</p>
      <h1 dir="auto" className="mb-8 font-serif text-[40px] leading-tight font-medium">{post.title}</h1>
      <div className="prose-site text-lg text-body">
        {post.body.split(/\n{2,}/).map((para, i) => <p key={i}>{para}</p>)}
      </div>
      {post.author && <p className="mt-10 border-t border-line pt-6 text-soft">{post.author}</p>}
      <a href={`${href(locale, '/')}#rdv`} className="bg-primary mt-8 inline-block rounded-full px-7 py-4 font-semibold text-paper">{L.book}</a>
    </article>
  )
}
