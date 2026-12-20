import type { Metadata, Viewport } from 'next'
import Link from 'next/link'
import { notFound } from 'next/navigation'
import { TrackedLink, Tracker } from '@/components/Tracker'
import { getSite, siteHost, type Locale } from '@/lib/api'
import { fmtPhone, hoursByDay, href, intlPhone, pick, t } from '@/lib/i18n'
import '../globals.css'

export async function generateMetadata({ params }: { params: Promise<{ lang: string }> }): Promise<Metadata> {
  const { lang } = await params
  const data = await getSite()
  if (!data) return { title: 'Site introuvable', robots: { index: false } }
  const host = await siteHost()
  const doc = data.practitioners[0]
  const title = data.site.seo_title ?? `${doc?.name ?? data.cabinet.name} — ${doc?.specialty ?? ''} à ${data.cabinet.city ?? ''}`
  return {
    metadataBase: new URL(`https://${host}`),
    title: { default: title, template: `%s · ${doc?.name ?? data.cabinet.name}` },
    description: data.site.seo_description ?? undefined,
    alternates: { canonical: lang === 'ar' ? '/ar' : '/', languages: { fr: '/', ar: '/ar' } },
    openGraph: { type: 'website', locale: lang === 'ar' ? 'ar_MA' : 'fr_MA', title, description: data.site.seo_description ?? undefined, siteName: data.cabinet.name },
  }
}

export const viewport: Viewport = { themeColor: '#12302C', width: 'device-width', initialScale: 1 }

export default async function SiteLayout({ children, params }: { children: React.ReactNode; params: Promise<{ lang: string }> }) {
  const { lang } = await params
  const locale = (lang === 'ar' ? 'ar' : 'fr') as Locale
  const data = await getSite()
  if (!data) {
    return (
      <html lang="fr"><body className="flex min-h-screen items-center justify-center bg-[#F5F9F7] p-8 font-sans text-[#12302C]">
        <p className="text-center text-lg">Ce site n’existe pas ou n’est pas encore publié.<br /><span className="text-sm opacity-70">Tabib Pro</span></p>
      </body></html>
    )
  }
  if (!data.site.locales.includes(locale)) notFound()
  const L = t(locale)
  const doc = data.practitioners[0]
  const c = data.cabinet
  const primary = data.site.theme.primary ?? '#1E6F65'
  const host = await siteHost()

  // Données structurées : fiche « médecin » lisible par Google (adresse, horaires, téléphone).
  const jsonLd = {
    '@context': 'https://schema.org', '@type': 'Physician', name: doc?.name ?? c.name, medicalSpecialty: doc?.specialty ?? undefined,
    url: `https://${host}`, telephone: c.phone ? `+${intlPhone(c.phone)}` : undefined,
    address: { '@type': 'PostalAddress', streetAddress: c.address, postalCode: c.postal_code, addressLocality: c.city, addressCountry: 'MA' },
    geo: c.latitude ? { '@type': 'GeoCoordinates', latitude: c.latitude, longitude: c.longitude } : undefined,
    openingHoursSpecification: (doc?.hours ?? []).map((h) => ({ '@type': 'OpeningHoursSpecification', dayOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][h.weekday - 1], opens: h.start, closes: h.end })),
    availableLanguage: doc?.languages,
    paymentAccepted: c.payment_methods.join(', '),
  }
  const menu = [
    { label: L.home, to: href(locale, '/') }, { label: L.doctor, to: `${href(locale, '/')}#medecin` }, ...(data.services.length ? [{ label: L.services.split(' ')[0], to: `${href(locale, '/')}#soins` }] : []),
    { label: L.advice, to: href(locale, '/conseils') }, { label: L.contact, to: `${href(locale, '/')}#contact` },
  ]
  const todayWd = ((new Date().getUTCDay() + 6) % 7) + 1
  const todayHours = hoursByDay(doc?.hours ?? []).find((h) => h.weekday === todayWd)?.label

  return (
    <html lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'} style={{ ['--primary' as string]: primary }}>
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&family=Noto+Kufi+Arabic:wght@400;600&family=Noto+Naskh+Arabic:wght@500;600&display=swap" />
        <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }} />
      </head>
      <body>
        <Tracker />
        <a href="#contenu" className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Aller au contenu</a>
        <div className="bg-ink text-sm text-[#D5E6E1]">
          <div className="mx-auto flex max-w-[1200px] flex-wrap justify-between gap-x-6 gap-y-1 px-5 py-2.5 sm:px-8">
            <span>{c.address && <><bdi>{c.address}</bdi>, </>}{pick(locale, c.city, c.city_ar)}{c.phone && <> · <TrackedLink event="phone_click" href={`tel:${c.phone}`} className="text-[#D5E6E1] hover:text-white"><span dir="ltr">{fmtPhone(c.phone)}</span></TrackedLink></>}</span>
            {data.site.locales.length > 1 && (
              <span>
                <Link href="/" className={locale === 'fr' ? 'font-semibold text-white' : 'hover:text-white'} hrefLang="fr">FR</Link> · <Link href="/ar" className={locale === 'ar' ? 'font-semibold text-white' : 'hover:text-white'} hrefLang="ar">العربية</Link>
              </span>
            )}
          </div>
        </div>
        <header className="sticky top-0 z-30 border-b border-line bg-paper/95 backdrop-blur">
          <div className="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8">
            <Link href={href(locale, '/')} className="text-ink">
              <p className="font-serif text-2xl font-semibold">{doc?.name ?? c.name}</p>
              <p className="text-sm text-soft">{pick(locale, doc?.specialty, doc?.specialty_ar)}</p>
            </Link>
            <nav aria-label="Menu" className="hidden flex-wrap gap-7 text-[15px] font-medium md:flex">
              {menu.map((m) => <Link key={m.label} href={m.to} className="text-ink hover:text-primary">{m.label}</Link>)}
            </nav>
            <Link href={`${href(locale, '/')}#rdv`} className="bg-primary rounded-full px-5 py-3 font-semibold text-paper shadow-sm hover:opacity-90">{L.book}</Link>
          </div>
        </header>
        <main id="contenu">{children}</main>
        <footer className="border-t border-line bg-paper">
          <div className="mx-auto grid max-w-[1200px] gap-6 px-5 py-10 text-sm text-soft sm:grid-cols-3 sm:px-8">
            <div>
              <p className="font-serif text-lg text-ink">{doc?.name ?? c.name}</p>
              <p>{c.address && <><bdi>{c.address}</bdi><br /></>}{c.postal_code} {pick(locale, c.city, c.city_ar)}</p>
            </div>
            <div>
              <p className="font-semibold text-ink">{L.today}</p>
              <p>{todayHours ?? L.closed}</p>
              {c.phone && <p dir="ltr" className="text-start">{fmtPhone(c.phone)}</p>}
            </div>
            <div className="sm:text-end">
              <p>© {new Date().getFullYear()} {c.name} · {L.legal}</p>
              <p><Link href={href(locale, '/mentions-legales')} className="hover:text-ink hover:underline">{L.legalNotice}</Link> · <Link href={href(locale, '/confidentialite')} className="hover:text-ink hover:underline">{L.privacy}</Link></p>
              <p>{L.poweredBy} <b className="text-ink">Tabib Pro</b></p>
            </div>
          </div>
        </footer>
        {c.whatsapp && (
          <TrackedLink event="whatsapp_click" href={`https://wa.me/${intlPhone(c.whatsapp)}`} target="_blank" rel="noopener" aria-label={L.whatsapp}
            className="fixed bottom-5 end-5 z-40 flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg transition hover:scale-105">
            <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.7 11.7 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.4-.3Z" /></svg>
          </TrackedLink>
        )}
      </body>
    </html>
  )
}
