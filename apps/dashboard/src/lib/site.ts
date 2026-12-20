import { useMutation, useQueryClient } from '@tanstack/react-query'
import { api } from './api'

export interface Block { id: number; type: string; content: Partial<Record<'fr' | 'ar', Record<string, string>>> | null; is_visible: boolean }
export interface SiteData {
  ulid: string; status: 'draft' | 'published' | 'suspended'; template: string; url: string; themes: string[]
  locales: string[]; theme: { primary?: string }; seo_title: string | null; seo_description: string | null; google_business_url: string | null; published_at: string | null
  domains: { hostname: string; type: string; is_primary: boolean; ssl_status: string }[]
  pages: { id: number; type: string; slug: string; title_fr: string; title_ar: string | null; in_menu: boolean; is_published: boolean; blocks: Block[] }[]
  versions: { version: number; published_at: string }[]
  posts: { ulid: string; title: string; category: string | null; status: string; reading_minutes: number | null; published_at: string | null }[]
  faqs: { id: number; question_fr: string; answer_fr: string; question_ar: string | null; answer_ar: string | null; is_published: boolean }[]
  services: { id: number; name_fr: string; name_ar: string | null; description_fr: string | null; description_ar: string | null; is_public: boolean }[]
  categories: { id: number; name_fr: string }[]
  practitioners: { ulid: string; name: string; bio_fr: string | null; bio_ar: string | null; languages: string[]; education: string[]; photo: string | null }[]
  analytics: { date: string; page_views: number; visitors: number; booking_completed: number; whatsapp_clicks: number; phone_clicks: number }[]
  created?: string
}

/** Textes modifiables par type de bloc (identique à la liste blanche de l'API). */
export const BLOCK_FIELDS: Record<string, string[]> = {
  hero: ['eyebrow', 'title', 'text'], services: ['title', 'text'], practitioner: ['title'], booking: ['title'], hours: ['title'], posts: ['title'],
  text: ['title', 'text'], faq: ['title'], contact: ['title', 'text'],
}

export function useSiteWrite<V>(method: string, path: (v: V) => string, body: (v: V) => unknown = (v) => v, onDone?: (d: SiteData) => void) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (v: V) => {
      const b = body(v)
      return b instanceof FormData
        ? api<SiteData>(path(v), { method, body: b })
        : api<SiteData>(path(v), { method, json: method === 'DELETE' ? undefined : b })
    },
    onSuccess: (d) => { qc.setQueryData(['site'], d); onDone?.(d) },
  })
}
