import { headers } from 'next/headers'
import { cache } from 'react'

const API = process.env.API_INTERNAL_URL ?? 'http://api.tabibpro.localhost'

export type Locale = 'fr' | 'ar'
export interface SiteData {
  site: { locales: Locale[]; default_locale: Locale; theme: { primary?: string }; seo_title: string | null; seo_description: string | null; template: string; google_business_url: string | null }
  cabinet: { name: string; address: string | null; postal_code: string | null; city: string | null; city_ar: string | null; phone: string | null; whatsapp: string | null; email: string | null; latitude: number | null; longitude: number | null; payment_methods: string[]; legal_name: string | null; ice: string | null; cndp_number: string | null; hosting: string | null }
  practitioners: {
    ulid: string; name: string; title: string; first_name: string; last_name: string; specialty: string | null; specialty_ar: string | null; inpe: string | null; order_number: string | null
    bio_fr: string | null; bio_ar: string | null; education: (string | { diplome?: string; etablissement?: string; annee?: string })[]; languages: string[]; photo: string | null
    insurers: string[]; online_booking: boolean; hours: { weekday: number; start: string; end: string }[]
  }[]
  services: { id: number; name_fr: string; name_ar: string | null; description_fr: string | null; description_ar: string | null }[]
  appointment_types: { id: number; name_fr: string; name_ar: string | null; duration_minutes: number }[]
  booking: { requires_confirmation: boolean; verify_phone: boolean; max_days_ahead: number; message_fr: string | null; message_ar: string | null } | null
  pages: { type: string; slug: string; title_fr: string; title_ar: string | null; in_menu: boolean; blocks: { type: string; content: Record<string, Record<string, unknown>> | null }[] }[]
  faqs: { question_fr: string; answer_fr: string; question_ar: string | null; answer_ar: string | null }[]
  posts: PostSummary[]
}
export interface PostSummary { slug: string; locale: string; title: string; excerpt: string | null; category: string | null; reading_minutes: number | null; published_at: string | null }
export interface Post extends PostSummary { body: string; author: string | null; seo_title: string | null; seo_description: string | null }

/** Nom de domaine du site demandé (le cabinet en découle côté API). */
export async function siteHost(): Promise<string> {
  const h = await headers()
  return (h.get('x-forwarded-host') ?? h.get('host') ?? '').split(':')[0].toLowerCase()
}

async function get<T>(path: string, revalidate = 60): Promise<T | null> {
  const host = await siteHost()
  const res = await fetch(`${API}/api/public${path}`, {
    headers: { 'X-Site-Host': host, Accept: 'application/json' },
    next: { revalidate, tags: [`site:${host}`] },
  })
  if (res.status === 404) return null
  if (!res.ok) throw new Error(`API ${res.status} sur ${path}`)
  return res.json() as Promise<T>
}

export const getSite = cache(() => get<SiteData>('/site'))
export const getPost = cache((slug: string) => get<Post>(`/posts/${encodeURIComponent(slug)}`))
export const getNextSlots = cache((type: number) =>
  get<{ next: { date: string; slots: string[] } | null }>(`/availability?type=${type}&days=14`, 30),
)
