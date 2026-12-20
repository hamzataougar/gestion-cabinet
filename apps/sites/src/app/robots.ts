import type { MetadataRoute } from 'next'
import { siteHost } from '@/lib/api'

export default async function robots(): Promise<MetadataRoute.Robots> {
  const host = await siteHost()
  return { rules: [{ userAgent: '*', allow: '/', disallow: ['/api/'] }], sitemap: `https://${host}/sitemap.xml` }
}
