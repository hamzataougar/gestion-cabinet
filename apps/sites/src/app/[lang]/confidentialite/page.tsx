import type { Metadata } from 'next'
import { notFound } from 'next/navigation'
import { Legal } from '@/components/Legal'
import { getSite, type Locale } from '@/lib/api'
import { fmtPhone, pick } from '@/lib/i18n'

export const metadata: Metadata = { title: 'Confidentialité', robots: { index: false } }

/** Ce que le site fait réellement des données (loi 09-08). À faire valider par un juriste avant la commercialisation. */
export default async function Privacy({ params }: { params: Promise<{ lang: string }> }) {
  const locale = ((await params).lang === 'ar' ? 'ar' : 'fr') as Locale
  const data = await getSite()
  if (!data) notFound()
  const c = data.cabinet
  const who = c.legal_name ?? c.name
  const address = [c.address, c.postal_code, pick(locale, c.city, c.city_ar)].filter(Boolean).join(', ')
  const contact = [c.email, c.phone && fmtPhone(c.phone)].filter(Boolean).join(' · ')

  return locale === 'ar' ? (
    <Legal title="حماية المعطيات الشخصية" sections={[
      { h: 'المسؤول عن المعالجة', p: [who, address && <bdi key="a">{address}</bdi>, c.cndp_number && `رقم التصريح لدى اللجنة الوطنية لمراقبة حماية المعطيات ذات الطابع الشخصي (CNDP): ${c.cndp_number}`] },
      { h: 'ما نجمعه ولماذا', p: [
        'عند حجز موعد: الاسم، الهاتف، البريد الإلكتروني إن أدخلتموه، سبب الزيارة والرسالة التي تكتبونها. تُستعمل لتدبير الموعد وتأكيده وتذكيركم به.',
        'عند إرسال رسالة: ما تكتبونه في الاستمارة، للرد عليكم.',
        'لا تكتبوا معلومات طبية حساسة في الرسائل: سيُناقش ذلك مع الطبيب أثناء الفحص.'] },
      { h: 'من يطّلع عليها', p: [
        'العيادة وفريقها الملزم بالسر المهني، وTabib Pro بصفته مزوداً تقنياً يعمل لحساب العيادة.',
        'يتم التأكيد والتذكير عبر الهاتف أو واتساب (Meta). تتضمن الرسائل اسمكم الشخصي وتاريخ الموعد واسم العيادة فقط، دون أي معلومة طبية.',
        'لا تُباع معطياتكم ولا تُستعمل للإشهار.'] },
      { h: 'مدة الاحتفاظ', p: ['تُحفظ معلومات الموعد في ملفكم لدى العيادة طيلة المدة التي تفرضها القواعد المطبقة على الملفات الطبية.'] },
      { h: 'قياس الزيارات', p: ['نحسب عدد الزيارات دون ملفات تعريف الارتباط (cookies) ودون حفظ عنوانكم الإلكتروني (IP). تُحمَّل خطوط الكتابة من خوادم Google والخريطة من OpenStreetMap: تتوصل هذه الخدمات بعنوان IP الخاص بمتصفحكم.'] },
      { h: 'حقوقكم', p: ['يخوّلكم القانون 09-08 الاطلاع على معطياتكم وتصحيحها والاعتراض على معالجتها. تواصلوا مع العيادة:', contact && <bdi key="c" dir="ltr">{contact}</bdi>, 'ويمكنكم كذلك تقديم شكاية لدى اللجنة الوطنية CNDP ‏(www.cndp.ma).'] },
    ]} />
  ) : (
    <Legal title="Protection de vos données" sections={[
      { h: 'Responsable du traitement', p: [who, address, c.cndp_number && `Déclaration auprès de la CNDP (Commission nationale de contrôle de la protection des données à caractère personnel) : ${c.cndp_number}`] },
      { h: 'Ce que nous recueillons, et pourquoi', p: [
        'Quand vous prenez rendez-vous : votre nom, votre téléphone, votre e-mail si vous l’indiquez, le motif et le message que vous écrivez. Ils servent à gérer le rendez-vous, à le confirmer et à vous le rappeler.',
        'Quand vous nous écrivez : le contenu du formulaire, pour vous répondre.',
        'N’écrivez pas d’informations médicales sensibles dans ces messages : vous en parlerez avec le médecin pendant la consultation.'] },
      { h: 'Qui y a accès', p: [
        'Le cabinet et son équipe, tenus au secret professionnel, et Tabib Pro, prestataire technique qui agit pour le compte du cabinet.',
        'Les confirmations et les rappels se font par téléphone ou par WhatsApp (Meta). Les messages contiennent seulement votre prénom, la date du rendez-vous et le nom du cabinet, jamais d’information médicale.',
        'Vos données ne sont ni vendues ni utilisées pour de la publicité.'] },
      { h: 'Durée de conservation', p: ['Les informations du rendez-vous sont conservées dans votre dossier au cabinet, pendant la durée imposée par les règles applicables aux dossiers médicaux.'] },
      { h: 'Mesure d’audience', p: ['Nous comptons les visites sans cookie et sans enregistrer votre adresse IP. Les polices de caractères sont chargées depuis les serveurs de Google, et le plan depuis OpenStreetMap : ces services reçoivent l’adresse IP de votre navigateur.'] },
      { h: 'Vos droits', p: ['La loi 09-08 vous permet de consulter vos données, de les faire corriger et de vous opposer à leur utilisation. Adressez-vous au cabinet :', contact, 'Vous pouvez aussi déposer une plainte auprès de la CNDP (www.cndp.ma).'] },
    ]} />
  )
}
