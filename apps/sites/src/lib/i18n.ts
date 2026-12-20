import type { Locale } from './api'

const fr = {
  book: 'Prendre rendez-vous', whatsapp: 'Écrire sur WhatsApp', call: 'Appeler', home: 'Accueil', doctor: 'Le médecin', services: 'Consultations et soins',
  servicesIntro: 'Ce que le cabinet vous propose, sur rendez-vous.', advice: 'Conseils santé', allPosts: 'Tous les articles', contact: 'Contact',
  nextSlot: 'Prochain créneau disponible', today: 'Aujourd’hui', open: 'Ouvert', closed: 'Fermé', phone: 'Téléphone', address: 'Adresse', payment: 'Paiement',
  hours: 'Horaires', education: 'Formation', languages: 'Langues parlées', insurers: 'Conventionné', inpe: 'INPE', reading: 'Lecture {n} min',
  faq: 'Questions fréquentes', bookingIntro: 'Les créneaux affichés sont ceux de l’agenda du cabinet, en temps réel. Le cabinet vous rappelle le rendez-vous par téléphone ou WhatsApp.',
  reason: 'Motif de la consultation', noSlot: 'Aucun créneau libre sur cette période.', moreDays: 'Jours suivants', prevDays: 'Jours précédents', choose: 'Choisissez un créneau',
  firstName: 'Prénom', lastName: 'Nom', phoneField: 'Téléphone (WhatsApp de préférence)', email: 'E-mail (facultatif)', message: 'Message pour le médecin (facultatif)',
  consent: 'J’accepte que le cabinet utilise ces informations pour gérer mon rendez-vous et m’envoyer un rappel.', confirm: 'Confirmer le rendez-vous', sending: 'Envoi…', change: 'Modifier',
  booked: 'Rendez-vous enregistré', bookedPending: 'Votre demande est enregistrée. Le cabinet la confirme rapidement par WhatsApp ou téléphone.', bookedOk: 'Votre rendez-vous est confirmé.',
  reference: 'Référence', another: 'Prendre un autre rendez-vous', mapTitle: 'Accès au cabinet', directions: 'Itinéraire',
  contactIntro: 'Une question ? Laissez un message, le cabinet vous rappelle. Pour une urgence, appelez le 15 ou le 141.', name: 'Nom complet', subject: 'Objet', send: 'Envoyer', sent: 'Message envoyé. Le cabinet vous recontacte rapidement.',
  error: 'Une erreur est survenue. Réessayez ou appelez le cabinet.', legal: 'Site d’information médicale', poweredBy: 'Propulsé par', notFound: 'Ce site n’existe pas ou n’est pas encore publié.',
  toCode: 'Recevoir mon code de confirmation', codeTitle: 'Confirmez votre numéro', codeHint: 'Un code à 6 chiffres vient d’être envoyé sur WhatsApp au {phone}. Il est valable 10 minutes.', codeField: 'Code reçu', resend: 'Renvoyer le code', resendIn: 'Renvoyer le code dans {n} s', changePhone: 'Changer de numéro',
  noCode: 'Pas de code ou pas de WhatsApp ?', withoutCode: 'Envoyer ma demande sans code', withoutCodeHint: 'Le cabinet vous appellera pour confirmer le rendez-vous.', bookedUnverified: 'Votre demande est enregistrée. Le cabinet vous appellera pour la confirmer : gardez votre téléphone à portée de main.', required: 'Ce champ est obligatoire.', consentRequired: 'Merci d’accepter pour continuer.', tooMany: 'Trop de demandes. Patientez un instant ou appelez le cabinet.', demoCode: 'Mode démonstration : aucun message n’est envoyé, votre code est {code}.',
  legalNotice: 'Mentions légales', privacy: 'Confidentialité', privacyLink: 'En savoir plus sur vos données',
  back: 'Retour', days: ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'], weekdays: 'Lundi – vendredi', min: 'min',
  pay: { cash: 'Espèces', card: 'Carte', cheque: 'Chèque', transfer: 'Virement' } as Record<string, string>,
  langs: { ar: 'Arabe', fr: 'Français', zgh: 'Amazigh', en: 'Anglais', es: 'Espagnol' } as Record<string, string>,
}
type Dict = typeof fr
const ar: Dict = {
  book: 'احجز موعداً', whatsapp: 'راسلنا على واتساب', call: 'اتصل', home: 'الرئيسية', doctor: 'الطبيب', services: 'الفحوصات والعلاجات',
  servicesIntro: 'ما تقدمه العيادة، بموعد مسبق.', advice: 'نصائح صحية', allPosts: 'كل المقالات', contact: 'اتصل بنا',
  nextSlot: 'أقرب موعد متاح', today: 'اليوم', open: 'مفتوح', closed: 'مغلق', phone: 'الهاتف', address: 'العنوان', payment: 'الأداء',
  hours: 'أوقات العمل', education: 'التكوين', languages: 'اللغات', insurers: 'متعاقد مع', inpe: 'INPE', reading: 'قراءة {n} دقائق',
  faq: 'أسئلة شائعة', bookingIntro: 'المواعيد المعروضة هي مواعيد العيادة في الوقت الفعلي. ستذكركم العيادة بالموعد عبر الهاتف أو واتساب.',
  reason: 'سبب الزيارة', noSlot: 'لا توجد مواعيد متاحة في هذه الفترة.', moreDays: 'الأيام التالية', prevDays: 'الأيام السابقة', choose: 'اختر موعداً',
  firstName: 'الاسم الشخصي', lastName: 'الاسم العائلي', phoneField: 'الهاتف (واتساب إن أمكن)', email: 'البريد الإلكتروني (اختياري)', message: 'رسالة للطبيب (اختياري)',
  consent: 'أوافق على استعمال العيادة لهذه المعلومات لتدبير موعدي وإرسال تذكير.', confirm: 'تأكيد الموعد', sending: 'جارٍ الإرسال…', change: 'تعديل',
  booked: 'تم تسجيل الموعد', bookedPending: 'تم تسجيل طلبكم. ستؤكده العيادة قريباً عبر واتساب أو الهاتف.', bookedOk: 'تم تأكيد موعدكم.',
  reference: 'المرجع', another: 'حجز موعد آخر', mapTitle: 'الوصول إلى العيادة', directions: 'الاتجاهات',
  contactIntro: 'لديكم سؤال؟ اتركوا رسالة وستتصل بكم العيادة. في حالة الاستعجال اتصلوا بالرقم 15 أو 141.', name: 'الاسم الكامل', subject: 'الموضوع', send: 'إرسال', sent: 'تم إرسال الرسالة. ستتصل بكم العيادة قريباً.',
  error: 'حدث خطأ. أعيدوا المحاولة أو اتصلوا بالعيادة.', legal: 'موقع للمعلومات الطبية', poweredBy: 'بدعم من', notFound: 'هذا الموقع غير موجود أو لم يُنشر بعد.',
  toCode: 'الحصول على رمز التأكيد', codeTitle: 'أكدوا رقمكم', codeHint: 'أُرسل رمز من 6 أرقام عبر واتساب إلى {phone}. صالح لمدة 10 دقائق.', codeField: 'الرمز', resend: 'إعادة إرسال الرمز', resendIn: 'إعادة الإرسال بعد {n} ث', changePhone: 'تغيير الرقم',
  noCode: 'لم يصلكم الرمز أو ليس لديكم واتساب؟', withoutCode: 'إرسال الطلب بدون رمز', withoutCodeHint: 'ستتصل بكم العيادة لتأكيد الموعد.', bookedUnverified: 'تم تسجيل طلبكم. ستتصل بكم العيادة لتأكيده، فأبقوا هاتفكم قريباً منكم.', required: 'هذا الحقل إلزامي.', consentRequired: 'المرجو الموافقة للمتابعة.', tooMany: 'طلبات كثيرة. انتظروا قليلاً أو اتصلوا بالعيادة.', demoCode: 'وضع تجريبي: لا تُرسل أي رسالة، رمزكم هو {code}.',
  legalNotice: 'إشعار قانوني', privacy: 'الخصوصية', privacyLink: 'المزيد حول بياناتكم',
  back: 'رجوع', days: ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'], weekdays: 'الإثنين – الجمعة', min: 'د',
  pay: { cash: 'نقداً', card: 'بطاقة', cheque: 'شيك', transfer: 'تحويل' },
  langs: { ar: 'العربية', fr: 'الفرنسية', zgh: 'الأمازيغية', en: 'الإنجليزية', es: 'الإسبانية' },
}
const dicts = { fr, ar }

export const t = (l: Locale) => dicts[l] ?? fr
export const pick = (l: Locale, frText: string | null | undefined, arText: string | null | undefined) => (l === 'ar' && arText ? arText : frText ?? '')
export const href = (l: Locale, path: string) => (l === 'ar' ? `/ar${path === '/' ? '' : path}` : path)
export const fmtDate = (l: Locale, iso: string, opts: Intl.DateTimeFormatOptions = { weekday: 'long', day: 'numeric', month: 'long' }) =>
  new Intl.DateTimeFormat(l === 'ar' ? 'ar-MA' : 'fr-FR', { ...opts, timeZone: 'Africa/Casablanca', numberingSystem: 'latn' }).format(new Date(`${iso}T12:00:00Z`))
export const fmtPhone = (p: string) => p.replace(/^(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})$/, '$1 $2 $3 $4 $5')
export const intlPhone = (p: string) => `212${p.replace(/\D/g, '').replace(/^0/, '')}`

/** Horaires regroupés par jour : « 9:00–13:00 · 15:00–19:00 », isolés pour ne pas s'inverser dans la page arabe. */
export function hoursByDay(hours: { weekday: number; start: string; end: string }[]) {
  const map = new Map<number, string[]>()
  for (const h of hours) map.set(h.weekday, [...(map.get(h.weekday) ?? []), `${h.start.replace(/^0/, '')}–${h.end.replace(/^0/, '')}`])
  return [1, 2, 3, 4, 5, 6, 7].map((wd) => ({ weekday: wd, label: map.has(wd) ? `\u2066${map.get(wd)!.join(' · ')}\u2069` : null }))
}
