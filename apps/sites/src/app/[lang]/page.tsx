import Link from 'next/link'
import { notFound } from 'next/navigation'
import { Booking } from '@/components/Booking'
import { ContactForm } from '@/components/ContactForm'
import { TrackedLink } from '@/components/Tracker'
import { getNextSlots, getSite, type Locale } from '@/lib/api'
import { fmtDate, fmtPhone, hoursByDay, href, intlPhone, pick, t } from '@/lib/i18n'

type Block = { type: string; content: Record<string, Record<string, unknown>> | null }
const txt = (b: Block | undefined, locale: Locale, key: string) => {
  const v = (b?.content?.[locale]?.[key] ?? b?.content?.fr?.[key]) as string | undefined
  return v && !/^\[.*\]$/.test(v) ? v : undefined
}

export default async function Home({ params }: { params: Promise<{ lang: string }> }) {
  const locale = ((await params).lang === 'ar' ? 'ar' : 'fr') as Locale
  const data = await getSite()
  if (!data) notFound()
  const L = t(locale)
  const doc = data.practitioners[0]
  const c = data.cabinet
  const blocks = data.pages.find((p) => p.type === 'home')?.blocks ?? []
  const hero = blocks.find((b) => b.type === 'hero')
  // Une section masquée dans « Mon site » n'est pas renvoyée par l'API ; sans aucun bloc, on affiche tout.
  const on = (type: string) => blocks.length === 0 || blocks.some((b) => b.type === type)
  // Titre personnalisé dans cette langue, sinon le libellé traduit : jamais un titre français sur la page arabe.
  const title = (type: string, fallback: string, key = 'title') => {
    const b = blocks.find((x) => x.type === type)
    return (b?.content?.[locale]?.[key] ? txt(b, locale, key) : undefined) ?? fallback
  }
  const firstType = data.appointment_types[0]
  const next = firstType && doc?.online_booking ? (await getNextSlots(firstType.id))?.next : null
  const week = hoursByDay(doc?.hours ?? [])
  const todayWd = ((new Date().getUTCDay() + 6) % 7) + 1
  const todayHours = week.find((h) => h.weekday === todayWd)?.label
  // Cabinet qui démarre : on n'affiche pas de case vide (« — ») pour le téléphone ou l'adresse.
  const infos = [
    [L.today, todayHours ? `${L.open} · ${todayHours}` : L.closed],
    c.phone ? [L.phone, fmtPhone(c.phone)] : null,
    c.address ? [L.address, c.address] : null,
    [L.payment, c.payment_methods.map((m) => L.pay[m] ?? m).join(', ')],
  ].filter((x): x is string[] => x !== null)
  const hasMap = !!(c.latitude && c.longitude)
  const bio = pick(locale, doc?.bio_fr, doc?.bio_ar)
  const hasBio = bio && !/^\[.*\]$/.test(bio)
  const education = (doc?.education ?? [])
    .map((e) => (typeof e === 'string' ? e : [e.diplome, e.etablissement, e.annee].filter((x) => x && !/^\[.*\]$/.test(x)).join(', ')))
    .filter(Boolean)
  // Regroupe lundi–vendredi quand les horaires sont identiques.
  const weekdaysSame = week.slice(0, 5).every((d) => d.label === week[0].label)
  const hoursRows = weekdaysSame
    ? [{ j: L.weekdays, h: week[0].label }, { j: L.days[6], h: week[5].label }, { j: L.days[0], h: week[6].label }]
    : week.map((d) => ({ j: L.days[d.weekday % 7], h: d.label }))

  return (
    <>
      {/* ---------- Accroche ---------- */}
      <section className="mx-auto grid max-w-[1200px] items-center gap-14 px-5 pt-14 pb-14 sm:px-8 lg:grid-cols-[1.1fr_1fr] lg:pt-20">
        <div className="min-w-0">
          <p className="text-primary mb-4 text-sm font-semibold tracking-[.08em] uppercase">{txt(hero, locale, 'eyebrow') ?? `${pick(locale, doc?.specialty, doc?.specialty_ar)} · ${pick(locale, c.city, c.city_ar)}`}</p>
          <h1 className="font-serif text-[40px] leading-[1.08] font-medium sm:text-[58px]">{txt(hero, locale, 'title') ?? doc?.name}</h1>
          <p className="mt-6 mb-8 max-w-[520px] text-lg leading-relaxed text-body sm:text-[19px]">{txt(hero, locale, 'text')}</p>
          <div className="flex flex-wrap gap-3">
            <a href="#rdv" className="bg-primary rounded-full px-7 py-4 font-semibold text-paper hover:opacity-90">{L.book}</a>
            {c.whatsapp && <TrackedLink event="whatsapp_click" href={`https://wa.me/${intlPhone(c.whatsapp)}`} target="_blank" rel="noopener" className="rounded-full border-[1.5px] border-[#B9D3CC] px-6 py-[15px] font-semibold text-ink hover:border-ink">{L.whatsapp}</TrackedLink>}
          </div>
        </div>
        <div className="relative min-h-[380px] sm:min-h-[480px]">
          <div className="flex h-[380px] items-center justify-center overflow-hidden rounded-[28px] bg-mint-3 sm:h-[480px]">
            {doc?.photo ? <img src={doc.photo} alt={doc.name} className="h-full w-full object-cover" /> : (
              <svg viewBox="0 0 200 200" className="h-2/3 text-[#B9D3CC]" aria-hidden><circle cx="100" cy="70" r="38" fill="currentColor" /><path d="M30 190c4-45 34-70 70-70s66 25 70 70Z" fill="currentColor" /><path d="M85 120v28a15 15 0 0 0 30 0v-10" stroke="#fff" strokeWidth="5" fill="none" /><circle cx="115" cy="135" r="6" fill="#fff" /></svg>
            )}
          </div>
          {next && (
            <div className="absolute -bottom-6 start-4 w-[290px] rounded-[20px] bg-paper p-5 shadow-[0_18px_40px_rgba(18,48,44,.14)] sm:-start-7">
              <p className="mb-1 text-[13px] text-soft">{L.nextSlot}</p>
              <p className="mb-3.5 font-serif text-xl font-semibold first-letter:uppercase">{fmtDate(locale, next.date)}</p>
              <div className="flex flex-wrap gap-2">
                {next.slots.slice(0, 3).map((s) => <a key={s} href="#rdv" className="rounded-[10px] bg-mint-2 px-3 py-2 text-sm font-semibold text-primary tabular-nums">{s}</a>)}
              </div>
            </div>
          )}
        </div>
      </section>

      {/* ---------- Infos pratiques ---------- */}
      <section className="mx-auto max-w-[1200px] px-5 py-6 sm:px-8">
        <div className={`grid gap-px overflow-hidden rounded-[20px] border border-line bg-line sm:grid-cols-2 ${['', '', 'lg:grid-cols-2', 'lg:grid-cols-3', 'lg:grid-cols-4'][infos.length]}`}>
          {infos.map(([k, v]) => (
            <div key={k} className="bg-paper px-6 py-5">
              <p className="text-primary mb-1.5 text-[13px] font-semibold tracking-[.06em] uppercase">{k}</p>
              <p className="leading-snug" dir={k === L.phone ? 'ltr' : undefined}><bdi>{v}</bdi></p>
            </div>
          ))}
        </div>
      </section>

      {/* ---------- Soins ---------- */}
      {on('services') && data.services.length > 0 && (
        <section id="soins" className="mx-auto max-w-[1200px] scroll-mt-24 px-5 pt-16 pb-8 sm:px-8">
          <h2 className="mb-2 font-serif text-[34px] font-medium sm:text-[40px]">{title('services', L.services)}</h2>
          <p className="mb-8 text-[17px] text-body">{title('services', L.servicesIntro, 'text')}</p>
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {data.services.map((s) => (
              <div key={s.id} className="rounded-[20px] border border-line bg-paper p-6">
                <div className="mb-4 flex size-11 items-center justify-center rounded-xl bg-mint-2"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" strokeWidth="2" strokeLinecap="round" aria-hidden><path d="M12 5v14M5 12h14" /></svg></div>
                <h3 className="mb-2 text-[19px] font-semibold">{pick(locale, s.name_fr, s.name_ar)}</h3>
                <p className="leading-relaxed text-body">{pick(locale, s.description_fr, s.description_ar)}</p>
              </div>
            ))}
          </div>
        </section>
      )}

      {/* ---------- Le médecin ---------- */}
      {doc && on('practitioner') && (
        <section id="medecin" className="mx-auto grid max-w-[1200px] scroll-mt-24 items-center gap-14 px-5 py-14 sm:px-8 lg:grid-cols-[440px_1fr]">
          <div className="flex aspect-[4/5] max-w-[440px] items-center justify-center overflow-hidden rounded-[28px] bg-sand">
            {doc.photo ? <img src={doc.photo} alt="" className="h-full w-full object-cover" /> : <span className="font-serif text-7xl text-[#B8AE98]">{doc.first_name[0]}{doc.last_name[0]}</span>}
          </div>
          <div className="min-w-0">
            <p className="text-primary mb-3 text-sm font-semibold tracking-[.08em] uppercase">{L.doctor}</p>
            <h2 className="mb-5 font-serif text-[34px] font-medium sm:text-[40px]">{doc.name}</h2>
            {hasBio && <p className="mb-6 text-[17px] leading-relaxed text-body">{bio}</p>}
            <div className="grid gap-4 sm:grid-cols-2">
              {education.length > 0 && <Fact k={L.education} v={education.join(' · ')} />}
              {doc.inpe && !/^\[.*\]$/.test(doc.inpe) && <Fact k={L.inpe} v={doc.inpe} />}
              {doc.languages.length > 0 && <Fact k={L.languages} v={doc.languages.map((l) => L.langs[l] ?? l).join(', ')} />}
              {doc.insurers.length > 0 && <Fact k={L.insurers} v={doc.insurers.join(', ')} />}
            </div>
          </div>
        </section>
      )}

      {/* ---------- Rendez-vous ---------- */}
      {doc?.online_booking && data.appointment_types.length > 0 && (
        <section id="rdv" className="scroll-mt-20 bg-ink text-mint">
          <div className="mx-auto max-w-[1200px] px-5 py-16 sm:px-8 sm:py-20">
            <h2 className="mb-3 font-serif text-[34px] font-medium sm:text-[40px]">{title('booking', L.book)}</h2>
            <p className="mb-8 max-w-2xl text-[17px] leading-relaxed text-[#C6DCD6]">{L.bookingIntro}</p>
            <Booking locale={locale} types={data.appointment_types} booking={data.booking} />
          </div>
        </section>
      )}

      {/* ---------- Horaires et accès ---------- */}
      <section className={`mx-auto grid max-w-[1200px] gap-8 px-5 pt-16 pb-8 sm:px-8 ${hasMap || c.address ? 'lg:grid-cols-[1fr_1.4fr]' : 'lg:grid-cols-[minmax(0,560px)]'}`}>
        <div>
          <h2 className="mb-5 font-serif text-[34px] font-medium">{title('hours', L.hours)}</h2>
          {hoursRows.map((r) => (
            <div key={r.j} className="flex justify-between border-b border-line py-3"><span className="font-medium">{r.j}</span><span className="text-body tabular-nums">{r.h ?? L.closed}</span></div>
          ))}
        </div>
        {(hasMap || c.address) && <div className="min-h-[340px] overflow-hidden rounded-3xl bg-mint-3">
          {hasMap && c.latitude && c.longitude ? (
            <iframe title={L.mapTitle} className="h-full min-h-[340px] w-full" loading="lazy"
              src={`https://www.openstreetmap.org/export/embed.html?bbox=${c.longitude - 0.006}%2C${c.latitude - 0.004}%2C${c.longitude + 0.006}%2C${c.latitude + 0.004}&layer=mapnik&marker=${c.latitude}%2C${c.longitude}`} />
          ) : <p className="p-8 text-soft">{c.address}</p>}
        </div>}
      </section>

      {/* ---------- Conseils santé ---------- */}
      {on('posts') && data.posts.length > 0 && (
        <section className="mx-auto max-w-[1200px] px-5 pt-14 pb-8 sm:px-8">
          <div className="mb-7 flex flex-wrap items-baseline justify-between gap-3">
            <h2 className="font-serif text-[34px] font-medium">{title('posts', L.advice)}</h2>
            <Link href={href(locale, '/conseils')} className="text-primary font-semibold">{L.allPosts}</Link>
          </div>
          <div className="grid gap-5 md:grid-cols-3">
            {data.posts.slice(0, 3).map((p) => (
              <Link key={p.slug} href={href(locale, `/conseils/${p.slug}`)} className="block rounded-[20px] border border-line bg-paper p-6 text-ink transition hover:-translate-y-0.5 hover:shadow-md">
                <p className="text-primary mb-2.5 text-[13px] font-semibold">{p.category}</p>
                <h3 dir="auto" className="mb-2.5 text-start font-serif text-[22px] leading-snug font-medium">{p.title}</h3>
                {p.reading_minutes && <p className="text-sm text-soft">{L.reading.replace('{n}', String(p.reading_minutes))}</p>}
              </Link>
            ))}
          </div>
        </section>
      )}

      {/* ---------- FAQ ---------- */}
      {data.faqs.length > 0 && (
        <section className="mx-auto max-w-[900px] px-5 pt-14 pb-8 sm:px-8">
          <h2 className="mb-6 font-serif text-[34px] font-medium">{L.faq}</h2>
          {data.faqs.map((f, i) => (
            <details key={i} className="group border-b border-line py-4">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium">{pick(locale, f.question_fr, f.question_ar)}<span className="text-primary text-2xl transition group-open:rotate-45">+</span></summary>
              <p className="mt-3 leading-relaxed text-body">{pick(locale, f.answer_fr, f.answer_ar)}</p>
            </details>
          ))}
        </section>
      )}

      {/* ---------- Contact ---------- */}
      <section id="contact" className="mx-auto grid max-w-[1200px] scroll-mt-24 gap-10 px-5 pt-14 pb-20 sm:px-8 lg:grid-cols-[1fr_1.4fr]">
        <div>
          <h2 className="mb-4 font-serif text-[34px] font-medium">{L.contact}</h2>
          <p className="mb-6 leading-relaxed text-body">{L.contactIntro}</p>
          {c.phone && <TrackedLink event="phone_click" href={`tel:${c.phone}`} className="text-primary block text-2xl font-semibold"><span dir="ltr">{fmtPhone(c.phone)}</span></TrackedLink>}
          {c.email && <p className="mt-2 text-body">{c.email}</p>}
        </div>
        <ContactForm locale={locale} />
      </section>
    </>
  )
}

function Fact({ k, v }: { k: string; v: string }) {
  return (
    <div className="rounded-2xl border border-line bg-paper p-4">
      <p className="mb-1 text-[13px] text-soft">{k}</p>
      <p className="font-semibold">{v}</p>
    </div>
  )
}
