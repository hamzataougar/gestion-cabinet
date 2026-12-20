import type { MetadataRoute } from 'next'
import { getSite, siteHost } from '@/lib/api'

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const host = await siteHost()
  const data = await getSite()
  if (!data) return []
  const base = `https://${host}`
  const urls: MetadataRoute.Sitemap = [{ url: base, priority: 1 }, { url: `${base}/conseils`, priority: 0.6 }]
  if (data.site.locales.includes('ar')) urls.push({ url: `${base}/ar`, priority: 0.9 })
  for (const p of data.posts) urls.push({ url: `${base}/conseils/${p.slug}`, lastModified: p.published_at ?? undefined, priority: 0.5 })
  return urls
}
