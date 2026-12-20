// Liste d'appels du secrétariat et mode gratuit (aucun envoi automatique). Fusionné dans lib/i18n.ts.
export const frCalls = {
  nav: { calls: 'Appels', badge: { calls: '{{n}} patients à contacter' } },
  calls: {
    title: 'Patients à contacter', intro: 'La liste se prépare toute seule. Appelez, ou ouvrez WhatsApp : le message est déjà écrit, il ne reste qu’à l’envoyer.',
    progress: '{{done}} sur {{total}} contactés', day: 'Jour à préparer', print: 'Imprimer la liste',
    notices: 'À prévenir d’un changement', noticesHint: 'Demandes acceptées, rendez-vous déplacés ou annulés.', cancelledBadge: 'Rendez-vous annulé', fixedBadge: 'Nouvel horaire ou demande acceptée', notified: 'Patient prévenu',
    todo: 'À rappeler', waiting: 'Message ouvert, réponse attendue', done: 'Terminé', allDone: 'Tous les patients de ce jour ont été contactés.', none: 'Aucun rendez-vous ce jour-là.',
    call: 'Appeler', whatsapp: 'WhatsApp', confirmed: 'Confirmé', noAnswer: 'Pas de réponse', cancel: 'Annule', move: 'Déplacer', undo: 'Remettre dans la liste',
    cancelConfirm: 'Le patient annule son rendez-vous ? Le créneau sera libéré.', attempts_one: '{{count}} essai sans réponse', attempts_other: '{{count}} essais sans réponse',
    refused: 'Refuse WhatsApp', landline: 'Fixe : appel uniquement', noPhone: 'Pas de téléphone', by: '{{name}} · {{time}}', auto: 'Rappel envoyé automatiquement', pending: 'Demande à valider',
  },
  today: { confirmed: 'Rendez-vous confirmés', confirmedHint: 'sur le total du jour', declineConfirm: 'Refuser ce rendez-vous ? Le patient sera ajouté à la liste d’appels pour être prévenu.' },
  agenda: {
    moveHint: 'Le patient n’est pas prévenu automatiquement : il sera ajouté à la liste d’appels.', cancelConfirm: 'Annuler ce rendez-vous ? Le patient sera ajouté à la liste d’appels pour être prévenu.',
  },
  rx: { sendHint: 'Ouvrir WhatsApp avec un lien vers l’ordonnance, valable 7 jours' },
  aside: { reminders: 'Une liste de rappels prête chaque jour : un appel ou un message WhatsApp déjà écrit.' },
  settings: {
    message: 'Message de rappel', messageHint: 'Texte ouvert dans WhatsApp depuis la page « Appels ». Vous pouvez y ajouter une consigne, par exemple « Apportez vos analyses ». N’y mettez aucune information médicale.',
    messageFr: 'En français', messageAr: 'En arabe', messageTags: 'Remplacés automatiquement :', messageReset: 'Revenir au texte par défaut', messageSaved: 'Message enregistré.',
  },
}

export const arCalls: typeof frCalls = {
  nav: { calls: 'الاتصالات', badge: { calls: '{{n}} مرضى للاتصال بهم' } },
  calls: {
    title: 'مرضى للاتصال بهم', intro: 'تُحضَّر اللائحة تلقائياً. اتصلوا، أو افتحوا واتساب: الرسالة مكتوبة مسبقاً وما عليكم إلا إرسالها.',
    progress: 'تم الاتصال بـ {{done}} من {{total}}', day: 'اليوم المطلوب', print: 'طباعة اللائحة',
    notices: 'مرضى يجب إخبارهم بتغيير', noticesHint: 'طلبات مقبولة، مواعيد غُيّرت أو أُلغيت.', cancelledBadge: 'موعد ملغى', fixedBadge: 'توقيت جديد أو طلب مقبول', notified: 'تم إخبار المريض',
    todo: 'للتذكير', waiting: 'فُتحت الرسالة، في انتظار الرد', done: 'منتهٍ', allDone: 'تم الاتصال بجميع مرضى هذا اليوم.', none: 'لا توجد مواعيد في هذا اليوم.',
    call: 'اتصال', whatsapp: 'واتساب', confirmed: 'أكّد', noAnswer: 'لا يجيب', cancel: 'ألغى', move: 'تغيير الموعد', undo: 'إعادة إلى اللائحة',
    cancelConfirm: 'هل ألغى المريض موعده؟ سيصبح الوقت متاحاً.', attempts_one: 'محاولة واحدة دون رد', attempts_other: '{{count}} محاولات دون رد',
    refused: 'يرفض واتساب', landline: 'هاتف ثابت: اتصال فقط', noPhone: 'لا يوجد هاتف', by: '{{name}} · {{time}}', auto: 'أُرسل التذكير تلقائياً', pending: 'طلب للتأكيد',
  },
  today: { confirmed: 'مواعيد مؤكدة', confirmedHint: 'من مجموع اليوم', declineConfirm: 'رفض هذا الموعد؟ سيُضاف المريض إلى لائحة الاتصالات لإخباره.' },
  agenda: {
    moveHint: 'لا يُخبَر المريض تلقائياً: سيُضاف إلى لائحة الاتصالات.', cancelConfirm: 'إلغاء هذا الموعد؟ سيُضاف المريض إلى لائحة الاتصالات لإخباره.',
  },
  rx: { sendHint: 'فتح واتساب مع رابط الوصفة، صالح لمدة 7 أيام' },
  aside: { reminders: 'لائحة تذكير جاهزة كل يوم: مكالمة أو رسالة واتساب مكتوبة مسبقاً.' },
  settings: {
    message: 'رسالة التذكير', messageHint: 'نص يُفتح في واتساب من صفحة « الاتصالات ». يمكنكم إضافة توجيه، مثل « أحضروا تحاليلكم ». لا تكتبوا أي معلومة طبية.',
    messageFr: 'بالفرنسية', messageAr: 'بالعربية', messageTags: 'تُستبدل تلقائياً:', messageReset: 'العودة إلى النص الأصلي', messageSaved: 'تم حفظ الرسالة.',
  },
}
