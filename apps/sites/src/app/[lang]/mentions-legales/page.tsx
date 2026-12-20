import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { Legal } from '@/components/Legal'
import { getSite, type Locale } from '@/lib/api'
import { fmtPhone, pick } from '@/lib/i18n'

export const metadata: Metadata = { title: 'Mentions légales', robots: { index: false } }

/** Modèle rempli avec les données du cabinet. À faire valider par un juriste avant la commercialisation. */
export default async function LegalNotice({ params }: { params: Promise<{ lang: string }> }) {
  const locale = ((await params).lang === 'ar' ? 'ar' : 'fr') as Locale
  const data = await getSite()
  if (!data) notFound()
  const c = data.cabinet
  const ar = locale === 'ar'
  const address = [c.address, c.postal_code, pick(locale, c.city, c.city_ar)].filter(Boolean).join(', ')
  const doctors = data.practitioners.map((d) => [d.name, pick(locale, d.specialty, d.specialty_ar), d.inpe && `INPE ${d.inpe}`, d.order_number && (ar ? `رقم التسجيل بالهيئة ${d.order_number}` : `n° d’ordre ${d.order_number}`)].filter(Boolean).join(' · '))

  return ar ? (
    <Legal title="إشعار قانوني" sections={[
      { h: 'ناشر الموقع', p: [c.legal_name ?? c.name, address && <bdi key="a">{address}</bdi>, c.phone && <bdi key="t" dir="ltr">{fmtPhone(c.phone)}</bdi>, c.email, c.ice && `ICE : ${c.ice}`] },
      { h: 'الأطباء', p: [...doctors, 'يخضع الأطباء لمدونة أخلاقيات المهنة وللهيئة الوطنية للطبيبات والأطباء بالمغرب.'] },
      { h: 'الاستضافة والتقنية', p: ['أُنجز هذا الموقع ويُدار تقنياً بواسطة Tabib Pro.', c.hosting && `الاستضافة: ${c.hosting}`] },
      { h: 'المعلومات الصحية', p: ['المقالات معلومات عامة ولا تعوّض الفحص الطبي. في الحالات المستعجلة اتصلوا بالرقم 15 أو 141.'] },
      { h: 'الملكية الفكرية', p: ['لا يجوز نقل نصوص هذا الموقع وصوره دون موافقة العيادة.'] },
    ]} />
  ) : (
    <Legal title="Mentions légales" sections={[
      { h: 'Éditeur du site', p: [c.legal_name ?? c.name, address, c.phone && `Téléphone : ${fmtPhone(c.phone)}`, c.email && `E-mail : ${c.email}`, c.ice && `ICE : ${c.ice}`] },
      { h: data.practitioners.length > 1 ? 'Médecins' : 'Médecin', p: [...doctors, 'Profession réglementée, soumise au code de déontologie et au Conseil national de l’Ordre des médecins du Maroc.'] },
      { h: 'Réalisation et hébergement', p: ['Site réalisé et maintenu techniquement par Tabib Pro.', c.hosting && `Hébergement : ${c.hosting}`] },
      { h: 'Informations de santé', p: ['Les articles donnent une information générale. Ils ne remplacent pas une consultation. En cas d’urgence, appelez le 15 ou le 141.'] },
      { h: 'Propriété intellectuelle', p: ['Les textes et les images de ce site ne peuvent pas être reproduits sans l’accord du cabinet.'] },
    ]} />
  )
}
