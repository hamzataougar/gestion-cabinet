import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import { arExtra } from './i18n.ar'
import { arCalls, frCalls } from './i18n.calls'
import { arV1, frV1 } from './i18n.v1'

const fr = {
  nav: { today: 'Aujourd’hui', agenda: 'Agenda', patients: 'Patients', consultations: 'Consultations', prescriptions: 'Ordonnances', billing: 'Facturation', messages: 'Messages', site: 'Mon site', stats: 'Statistiques', settings: 'Paramètres', badge: { today: '{{n}} rendez-vous à valider', messages: '{{n}} nouveaux messages' } },
  common: {
    search: 'Rechercher un patient, un téléphone, une ordonnance…', newAppointment: 'Nouveau rendez-vous', newPrescription: 'Nouvelle ordonnance',
    newPatient: 'Nouveau patient', logout: 'Se déconnecter', loading: 'Chargement…', empty: 'Rien à afficher pour le moment.', error: 'Une erreur est survenue.',
    retry: 'Réessayer', save: 'Enregistrer', cancel: 'Annuler', close: 'Fermer', see: 'Voir', open: 'Ouvrir', all: 'Tous', previous: 'Précédent', next: 'Suivant',
    page: 'Page {{page}} sur {{last}}', credits: 'Crédits WhatsApp', creditsValue: '{{n}} messages', reload: 'Recharger', creditsLow: 'Bientôt épuisés : les rappels s’arrêtent à 0.', contractSoon: 'Votre forfait annuel Tabib Pro se termine le {{date}}. Contactez-nous pour le renouveler et garder votre site, vos rappels et les mises à jour.', contractExpired: 'Votre forfait annuel Tabib Pro a pris fin le {{date}}. Contactez-nous pour le renouveler.', forbidden: 'Votre rôle ne donne pas accès à cette page.',
    language: 'العربية', change: 'Modifier', delete: 'Supprimer', add: 'Ajouter', years: '{{n}} ans', minutes: '{{n}} min', justNow: 'à l’instant',
  },
  login: { title: 'Connexion à votre cabinet', subtitle: 'Agenda, dossiers patients, ordonnances et votre site, au même endroit.', email: 'Adresse e-mail', password: 'Mot de passe', submit: 'Se connecter', invalid: 'E-mail ou mot de passe incorrect.', demo: 'Comptes de démonstration', twoFactorTitle: 'Vérification en deux étapes', twoFactorHint: 'Saisissez le code à 6 chiffres affiché par votre application d’authentification.', recoveryHint: 'Saisissez l’un de vos codes de secours. Chaque code ne sert qu’une fois.', code: 'Code', recoveryCode: 'Code de secours', verify: 'Vérifier', useRecovery: 'Je n’ai pas accès à mon téléphone', useApp: 'Utiliser l’application d’authentification' },
  today: {
    hello: 'Bonjour {{name}}, {{count}} patients aujourd’hui', appointments: 'Rendez-vous', onlineShare: 'dont {{n}} pris sur votre site', waiting: 'En salle d’attente',
    avgWait: 'attente moyenne {{n}} min', confirmed: 'Rappels confirmés', confirmedHint: 'par WhatsApp hier soir', collected: 'Encaissé aujourd’hui', paidCount: '{{n}} consultations réglées',
    agenda: 'Agenda du jour', weekView: 'Vue semaine', next: 'Patient suivant · {{time}}', allergy: 'Allergie : {{list}}', openFile: 'Ouvrir le dossier', call: 'Appeler',
    waitingRoom: 'Salle d’attente', noWaiting: 'Personne en salle d’attente.', siteWeek: 'Votre site cette semaine', seeSite: 'Voir le site', visits: 'visites', onlineBookings: 'RDV en ligne', whatsappClicks: 'clics WhatsApp',
    bookedOnline: 'pris sur le site', checkIn: 'Arrivé', startConsult: 'Commencer la consultation', start: 'Commencer', finish: 'Terminer', noShow: 'Absent', noNext: 'Aucun patient en attente.',
    pending: 'À valider', pendingHint: 'Demandes prises sur votre site', accept: 'Accepter', decline: 'Refuser', declineReason: 'Refusé par le cabinet', declineConfirm: 'Refuser ce rendez-vous ? Pensez à prévenir le patient.', patientNote: 'Message du patient', requested: 'demandé {{when}}', showAll: 'Voir les {{n}} autres demandes', showLess: 'Réduire',
  },
  status: { pending: 'En attente', confirmed: 'Confirmé', arrived: 'Arrivé', in_consultation: 'En consultation', done: 'Terminé', no_show: 'Absent', cancelled: 'Annulé', draft: 'Brouillon', issued: 'Émise', partially_paid: 'Partiel', paid: 'Payée', signed: 'Signée', queued: 'En file', sent: 'Envoyé', delivered: 'Distribué', read: 'Lu', failed: 'Échec', received: 'Reçu', published: 'Publié', new: 'Nouveau', active: 'Actif' },
  source: { desk: 'Accueil', phone: 'Téléphone', online: 'Site', whatsapp: 'WhatsApp' },
  agenda: { count_one: '{{count}} RDV', count_other: '{{count}} RDV', title: 'Agenda', today: 'Aujourd’hui', week: 'Semaine', day: 'Jour', create: 'Planifier un rendez-vous', patient: 'Patient', practitioner: 'Praticien', type: 'Motif', date: 'Date', time: 'Heure', urgent: 'Urgent', note: 'Note interne', created: 'Rendez-vous planifié.', searchPatient: 'Tapez un nom ou un téléphone' },
  patients: { title: 'Patients', count: '{{n}} dossiers', file: 'Dossier', name: 'Nom', age: 'Âge', phone: 'Téléphone', insurer: 'Couverture', visits: 'Visites', lastVisit: 'Dernière visite', firstName: 'Prénom', lastName: 'Nom', sex: 'Sexe', male: 'Homme', female: 'Femme', birthDate: 'Date de naissance', email: 'E-mail', locale: 'Langue des messages', created: 'Dossier créé.' },
  patient: { identity: 'Identité', coverage: 'Couverture', history: 'Antécédents', treatments: 'Traitements en cours', vitals: 'Constantes', consultations: 'Consultations', prescriptions: 'Ordonnances', invoices: 'Factures', appointments: 'Rendez-vous', none: 'Non renseigné', medicalHidden: 'Le dossier médical est réservé aux soignants.', weight: 'Poids', bp: 'Tension', hr: 'Pouls', temp: 'Température', bloodGroup: 'Groupe sanguin', back: 'Retour aux patients', hist: { medical: 'Médical', surgical: 'Chirurgical', family: 'Familial', allergy: 'Allergie', gyneco_obstetric: 'Gynéco-obstétrical', lifestyle: 'Mode de vie' } },
  consultations: { title: 'Consultations', reason: 'Motif', diagnosis: 'Diagnostic', practitioner: 'Praticien' },
  prescriptions: { title: 'Ordonnances', templates: 'Modèles', items: 'Médicaments', code: 'Code de vérification', drugs: 'Base médicaments', drugSearch: 'Chercher un médicament (nom ou DCI)' },
  billing: { title: 'Facturation', today: 'Encaissé aujourd’hui', month: 'Encaissé ce mois', outstanding: 'Reste à encaisser', byMethod: 'Par mode de paiement', number: 'N°', total: 'Total', paid: 'Réglé', balance: 'Reste', acts: 'Actes et tarifs', collect: 'Encaisser', newInvoice: 'Nouvelle facture', alreadyInvoiced: 'Ce rendez-vous a déjà une facture.', qty: 'Quantité', unitPrice: 'Prix unitaire', addLine: 'Ajouter une ligne', discount: 'Remise', collectNow: 'Encaissé maintenant', reference: 'N° de chèque ou de transaction', invoiceAndCollect: 'Facturer et encaisser', createInvoice: 'Créer la facture', invoice: 'Facture', confirmCancel: 'Annuler cette facture ? Son numéro restera réservé.', cancelInvoice: 'Annuler la facture', method: { cash: 'Espèces', card: 'Carte', cheque: 'Chèque', transfer: 'Virement', other: 'Autre' } },
  messages: { title: 'Messages', credits: 'Crédits restants', read: 'Lus', delivered: 'Distribués', logs: 'Envois récents', inbox: 'Demandes du site', rules: 'Rappels automatiques', before: '{{h}} h avant le rendez-vous', transactions: 'Mouvements de crédits', reply: 'Réponse du patient', markRead: 'Marquer comme lu', archive: 'Archiver', call: 'Appeler', noInbox: 'Aucune demande en attente.', template: { appointment_reminder: 'Rappel de rendez-vous', appointment_confirmation: 'Confirmation', appointment_cancelled: 'Annulation' } },
  site: { title: 'Mon site', status: 'Statut', template: 'Modèle', domains: 'Adresses', pages: 'Pages', blocks: '{{n}} blocs', posts: 'Articles', faqs: 'Questions fréquentes', analytics: '30 derniers jours', visitors: 'Visiteurs', views: 'Pages vues', bookings: 'RDV en ligne', whatsapp: 'Clics WhatsApp', phone: 'Appels', version: 'Version {{n}} publiée le {{date}}', open: 'Ouvrir le site', seo: 'Référencement Google' },
  stats: { title: 'Statistiques', last30: '30 derniers jours', appointments: 'Rendez-vous', noShow: 'Taux d’absence', online: 'Part en ligne', revenue: 'Chiffre encaissé', newPatients: 'Nouveaux patients', weekly: 'Activité par semaine', revenueWeekly: 'Encaissements par semaine', topTypes: 'Motifs les plus fréquents' },
  settings: { title: 'Paramètres', cabinet: 'Cabinet', team: 'Équipe', practitioners: 'Praticiens', schedules: 'Horaires', types: 'Types de rendez-vous', services: 'Prestations affichées sur le site', license: 'Licence et contrat', online: 'Prise de RDV en ligne', enabled: 'Activée', disabled: 'Désactivée', twoFactor: 'Double authentification', lastLogin: 'Dernière connexion', duration: '{{n}} min', price: 'Tarif', notice: 'Délai minimum {{h}} h · jusqu’à {{d}} jours', validation: 'Validation manuelle', until: 'Jusqu’au {{date}}', days: ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'],
    reminders: 'Rappels WhatsApp', reminderOn: 'Envoyer un rappel automatique', reminderWhen: 'Moment du rappel', reminderHint: 'Le patient peut répondre 1 pour confirmer ou 2 pour annuler : l’agenda se met à jour tout seul. 1 crédit par rappel.',
    seats_one: '{{count}} médecin', seats_other: '{{count}} médecins', absences: 'Congés et absences', noAbsence: 'Aucune absence prévue.', autoConfirm: 'Confirmation automatique', knownOnly: 'Patients déjà suivis uniquement',
    inactive: 'désactivé', onlineShort: 'En ligne', disable: 'Désactiver', enable: 'Réactiver', disableConfirm: 'Désactiver l’accès de {{name}} ? Cette personne ne pourra plus se connecter au cabinet.',
    invitedUntil: 'invitation valable jusqu’au {{date}}', revoke: 'Annuler l’invitation',
    absence: { holiday: 'Congés', absence: 'Absence', training: 'Formation', extra_opening: 'Ouverture exceptionnelle' },
    roleHint: { secretary: 'Agenda, patients (sans le dossier médical), facturation et messages.', practitioner: 'Consultations, ordonnances et dossier médical de ses patients. Compte dans votre licence.', nurse: 'Agenda et dossier médical en lecture.', accountant: 'Facturation et statistiques uniquement.' },
    f: { name: 'Nom affiché', legalName: 'Raison sociale', address: 'Adresse', city: 'Ville', postalCode: 'Code postal', latitude: 'Latitude', longitude: 'Longitude', locale: 'Langue par défaut',
      slot: 'Pas de l’agenda', invoicePrefix: 'Préfixe des factures', nextInvoice: 'Facture suivante', payments: 'Moyens de paiement acceptés',
      title: 'Titre', firstName: 'Prénom', lastName: 'Nom', specialty: 'Spécialité', orderNumber: 'N° d’ordre', fee: 'Tarif de consultation', color: 'Couleur',
      onlineEnabled: 'Prise de rendez-vous en ligne', onlineEnabledHint: 'Vos patients réservent depuis votre site, 24 h/24.', validationHint: 'Chaque demande attend votre accord avant d’être confirmée.',
      newPatients: 'Accepter les nouveaux patients', minNotice: 'Délai minimum avant un RDV', maxAhead: 'Réservable jusqu’à', hours_one: '{{n}} heure', hours_other: '{{n}} heures', days: '{{n}} jours',
      messageFr: 'Message affiché aux patients (français)', messageAr: 'Message affiché aux patients (arabe)',
      from: 'Du', to: 'Au', closed: 'Fermé', addRange: 'Plage', copyMonday: 'Recopier les horaires du lundi du mardi au vendredi',
      addAbsence: 'Ajouter une absence', absenceType: 'Type', reason: 'Motif (interne)', reasonHint: 'ex. Congrès à Marrakech',
      conflicts_one: 'Absence enregistrée. Attention : {{count}} rendez-vous est déjà prévu sur cette période. Pensez à prévenir le patient.', conflicts_other: 'Absence enregistrée. Attention : {{count}} rendez-vous sont déjà prévus sur cette période. Pensez à prévenir les patients.',
      newType: 'Nouveau type de rendez-vous', typeName: 'Nom', typeNameAr: 'Nom en arabe (site)', duration: 'Durée', bookable: 'Réservable en ligne', bookableHint: 'Proposé aux patients sur votre site.', newOnly: 'Réservé aux nouveaux patients',
      active: 'Actif', activeHint: 'Un type désactivé n’est plus proposé ; l’historique est conservé.', invite: 'Inviter', role: 'Rôle', send: 'Envoyer l’invitation' } },
  consult: {
    title: 'Consultation', sign: 'Signer et terminer', signedAt: 'Signée à {{time}}', saving: 'Enregistrement…', unsaved: 'Modifications non enregistrées', saved: 'Enregistré',
    certificate: 'Certificat', history: 'Histoire de la maladie', examination: 'Examen clinique', diagnosis: 'Diagnostic', plan: 'Conduite à tenir', private_note: 'Note privée (visible par vous seul)',
    historyHint: 'Symptômes, début, évolution…', examinationHint: 'Constatations de l’examen', diagnosisHint: 'Diagnostic retenu', planHint: 'Traitement, examens demandés, prochain contrôle',
    issued: 'Documents remis', rx: 'Ordonnance', previous: 'Consultations précédentes', firstVisit: 'Première consultation au cabinet.', historyLabel: 'Ex. Diabète de type 2, Pénicilline…',
    severity: 'Gravité', sev: { mild: 'Légère', moderate: 'Modérée', severe: 'Sévère' }, stop: 'Arrêter', treatment: 'Traitement en cours', start: 'Consultation', open: 'Ouvrir la consultation', new: 'Nouvelle consultation',
  },
  vitals: { weight_kg: 'Poids', height_cm: 'Taille', systolic: 'TA systolique', diastolic: 'TA diastolique', heart_rate: 'Pouls', temperature_c: 'Température', spo2: 'SpO₂', glycemia_g_l: 'Glycémie' },
  rx: { send: 'WhatsApp', sent: 'Envoyée ✓', sendHint: 'Envoyer au patient un lien vers l’ordonnance (1 crédit, valable 7 jours)', title: 'Nouvelle ordonnance', dosage: 'Posologie', days: 'Jours', quantity: 'Quantité', instructions: 'Précision (ex. au milieu du repas)', nonSubstitutable: 'Non substituable', add: 'Ajouter un médicament', notes: 'Recommandations', issue: 'Émettre et imprimer', allergyWarning: 'Attention : le patient est allergique à « {{a}} ».', print: 'Imprimer' },
  doc: { title: 'Certificat ou courrier', content: 'Texte du document', issue: 'Émettre et imprimer', fillVars: 'Complétez les champs entre accolades : {{vars}}', types: { certificate: 'Certificat médical', sick_leave: 'Arrêt de travail', referral_letter: 'Lettre d’orientation', other: 'Document' } },
  aside: { eyebrow: 'Logiciel de cabinet médical · Maroc', title: 'Votre site, votre agenda et vos dossiers patients, au même endroit.', site: 'Un site à votre nom, en français et en arabe, où vos patients prennent rendez-vous.', agenda: 'Un agenda partagé avec le secrétariat, la salle d’attente en temps réel.', reminders: 'Des rappels WhatsApp automatiques : le patient confirme ou annule en une réponse.', records: 'Dossier médical, ordonnances vérifiables par QR code, factures et encaissements.' },
  invite: { title: 'Rejoindre {{cabinet}}', subtitle: 'Invitation pour {{email}} · {{role}}', newPassword: 'Choisissez un mot de passe', currentPassword: 'Mot de passe de votre compte Tabib Pro', confirm: 'Confirmez le mot de passe', rules: '10 caractères minimum, avec des lettres et des chiffres.', join: 'Rejoindre le cabinet', invalidTitle: 'Invitation expirée', invalid: 'Ce lien n’est plus valable. Demandez au cabinet de vous renvoyer une invitation.' },
  reset: { forgot: 'Mot de passe oublié ?', forgotTitle: 'Mot de passe oublié', forgotHint: 'Indiquez l’adresse e-mail de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.', send: 'Recevoir le lien', sent: 'Si un compte existe pour {{email}}, un e-mail vient de lui être envoyé. Le lien est valable 60 minutes.', back: 'Retour à la connexion', title: 'Nouveau mot de passe', submit: 'Enregistrer le mot de passe', done: 'Mot de passe modifié. Vous allez être redirigé vers la connexion.', expired: 'Ce lien n’est plus valable.', again: 'Faire une nouvelle demande' },
  se: {
    tab: { overview: 'Vue d’ensemble', content: 'Page d’accueil', doctor: 'Médecin', services: 'Soins et questions', posts: 'Conseils santé', look: 'Apparence et Google' },
    saved: 'Enregistré', hidden: 'Masquée', hide: 'Masquer', show: 'Afficher', conversion: 'des visiteurs',
    homeTitle: 'Textes de la page d’accueil', homeHint: 'Les changements sont visibles sur votre site dès l’enregistrement. Laissez un champ arabe vide pour reprendre le texte français.',
    arFallback: 'Vide : texte français', eyebrowHint: 'ex. Médecine générale · Casablanca',
    block: { hero: 'En-tête', services: 'Soins', practitioner: 'Le médecin', booking: 'Prise de rendez-vous', hours: 'Horaires et accès', posts: 'Conseils santé', text: 'Texte', faq: 'Questions fréquentes', contact: 'Contact' },
    field: { eyebrow: 'Sur-titre', title: 'Titre', text: 'Texte' },
    changePhoto: 'Changer la photo', addPhoto: 'Ajouter une photo', photoHint: 'Photo professionnelle, visage bien visible. Recadrée en carré.',
    bioFr: 'Présentation (français)', bioAr: 'Présentation (arabe)', bioHint: 'Parcours, approche, ce qui compte pour vos patients…', education: 'Diplômes et formations', educationHint: 'ex. Doctorat en médecine, Faculté de Casablanca', languages: 'Langues parlées',
    services: 'Soins proposés', newService: 'Nouveau soin', serviceName: 'Nom du soin', serviceNameAr: 'Nom en arabe', description: 'Description', descriptionAr: 'Description en arabe', showOnSite: 'Afficher sur le site',
    newFaq: 'Nouvelle question', editFaq: 'Modifier la question', question: 'Question', questionAr: 'Question en arabe', answer: 'Réponse', answerAr: 'Réponse en arabe',
    confirmDelete: 'Supprimer définitivement ?', up: 'Monter', down: 'Descendre',
    newPost: 'Nouvel article', editPost: 'Modifier l’article', noPost: 'Aucun article pour le moment.', postTitle: 'Titre', language: 'Langue', category: 'Catégorie', excerpt: 'Résumé (affiché dans la liste)',
    body: 'Texte de l’article', bodyHint: 'Séparez les paragraphes par une ligne vide.', publishPost: 'Publier sur le site',
    postEthics: 'Information générale uniquement : pas de promesse de guérison, pas de comparaison avec des confrères, pas de cas patient identifiable.',
    seoTitle: 'Titre Google ({{n}}/70)', seoDescription: 'Description Google ({{n}}/170)', googlePreview: 'Aperçu dans Google',
    look: 'Apparence', color: 'Couleur principale', siteLanguages: 'Langues du site', google: 'Lien de votre fiche Google', googleHint: 'Affiche un bouton « Voir les avis Google » et aide votre référencement local.',
    publication: 'Publication', onlineHint: 'Votre site est en ligne. « Publier à nouveau » enregistre une version que vous pourrez restaurer.', offlineHint: 'Votre site est hors ligne : les visiteurs voient une page introuvable.',
    noVisits: 'Les visites de votre site s’afficheront ici dès sa mise en ligne.', publish: 'Mettre en ligne', republish: 'Publier à nouveau', unpublish: 'Mettre hors ligne', offlineConfirm: 'Mettre le site hors ligne ? Vos patients ne pourront plus réserver en ligne.',
    versions: 'Versions publiées', noVersion: 'Aucune version enregistrée.', current: 'en ligne', restore: 'Restaurer', restoreConfirm: 'Revenir aux textes, soins et questions de la version {{n}} ?',
  },
  account: { title: 'Sécurité du compte', twoFactor: 'Double authentification', on: 'Activée', off: 'Désactivée',
    twoFactorWhy: 'Vous accédez à des dossiers médicaux : en plus du mot de passe, un code à 6 chiffres de votre téléphone sera demandé à chaque connexion. Fortement recommandé.',
    currentPassword: 'Mot de passe actuel', enable: 'Activer', disable: 'Désactiver', newCodes: 'Nouveaux codes de secours', activate: 'Confirmer et activer',
    step1: 'Installez Google Authenticator, Microsoft Authenticator ou Authy sur votre téléphone.', step2: 'Scannez ce QR code, puis saisissez le code à 6 chiffres affiché.',
    manual: 'Ou saisissez la clé :', qrAlt: 'QR code à scanner avec votre application', codesWarning: 'Conservez ces codes de secours en lieu sûr (hors de ce téléphone). Chacun permet une connexion si vous perdez votre téléphone. Ils ne seront plus affichés.',
    copy: 'Copier les codes', copied: 'Copiés', password: 'Mot de passe', changePassword: 'Changer le mot de passe', passwordChanged: 'Mot de passe modifié.' },
  roles: { owner: 'Titulaire', practitioner: 'Médecin', secretary: 'Secrétariat', nurse: 'Infirmier·e', accountant: 'Comptable' },
}

type Dict = typeof fr
type DeepPartial<T> = { [K in keyof T]?: T[K] extends object ? DeepPartial<T[K]> : T[K] }

const ar: DeepPartial<Dict> = {
  nav: { today: 'اليوم', agenda: 'المواعيد', patients: 'المرضى', consultations: 'الفحوصات', prescriptions: 'الوصفات', billing: 'الفوترة', messages: 'الرسائل', site: 'موقعي', stats: 'الإحصائيات', settings: 'الإعدادات', badge: { today: '{{n}} مواعيد للتأكيد', messages: '{{n}} رسائل جديدة' } },
  common: { search: 'ابحث عن مريض، رقم هاتف، وصفة…', newAppointment: 'موعد جديد', newPrescription: 'وصفة جديدة', newPatient: 'مريض جديد', logout: 'تسجيل الخروج', loading: 'جارٍ التحميل…', empty: 'لا شيء للعرض حالياً.', error: 'حدث خطأ.', retry: 'إعادة المحاولة', save: 'حفظ', cancel: 'إلغاء', close: 'إغلاق', see: 'عرض', open: 'فتح', all: 'الكل', previous: 'السابق', next: 'التالي', page: 'صفحة {{page}} من {{last}}', credits: 'رصيد واتساب', creditsValue: '{{n}} رسالة', reload: 'شحن', creditsLow: 'على وشك النفاد: تتوقف التذكيرات عند 0.', contractSoon: 'ينتهي اشتراككم السنوي في Tabib Pro يوم {{date}}. تواصلوا معنا لتجديده والحفاظ على موقعكم والتذكيرات والتحديثات.', contractExpired: 'انتهى اشتراككم السنوي في Tabib Pro يوم {{date}}. تواصلوا معنا لتجديده.', forbidden: 'دورك لا يسمح بالوصول إلى هذه الصفحة.', language: 'Français', change: 'تعديل', delete: 'حذف', add: 'إضافة', years: '{{n}} سنة', minutes: '{{n}} د', justNow: 'الآن' },
  login: { title: 'الدخول إلى عيادتك', subtitle: 'المواعيد، ملفات المرضى، الوصفات وموقعك في مكان واحد.', email: 'البريد الإلكتروني', password: 'كلمة المرور', submit: 'دخول', invalid: 'البريد أو كلمة المرور غير صحيحة.', demo: 'حسابات تجريبية', twoFactorTitle: 'التحقق بخطوتين', twoFactorHint: 'أدخل الرمز المكون من 6 أرقام الظاهر في تطبيق المصادقة.', code: 'الرمز', verify: 'تحقق' },
  today: { hello: 'مرحباً {{name}}، {{count}} مريضاً اليوم', appointments: 'المواعيد', onlineShare: 'منها {{n}} عبر موقعك', waiting: 'في قاعة الانتظار', avgWait: 'متوسط الانتظار {{n}} د', confirmed: 'تذكيرات مؤكدة', confirmedHint: 'عبر واتساب مساء أمس', collected: 'المحصّل اليوم', paidCount: '{{n}} فحوصات مدفوعة', agenda: 'مواعيد اليوم', weekView: 'عرض الأسبوع', next: 'المريض التالي · {{time}}', allergy: 'حساسية: {{list}}', openFile: 'فتح الملف', call: 'اتصال', waitingRoom: 'قاعة الانتظار', noWaiting: 'لا أحد في قاعة الانتظار.', siteWeek: 'موقعك هذا الأسبوع', seeSite: 'عرض الموقع', visits: 'زيارة', onlineBookings: 'موعد عبر الإنترنت', whatsappClicks: 'نقرة واتساب', bookedOnline: 'عبر الموقع', checkIn: 'وصل', start: 'بدء', finish: 'إنهاء', noShow: 'غائب', noNext: 'لا يوجد مريض في الانتظار.', pending: 'للتأكيد', pendingHint: 'طلبات من موقعكم', accept: 'قبول', decline: 'رفض', declineReason: 'رفضته العيادة', declineConfirm: 'رفض هذا الموعد؟ لا تنسوا إخبار المريض.', patientNote: 'رسالة المريض', requested: 'طُلب {{when}}', showAll: 'عرض {{n}} طلبات أخرى', showLess: 'إخفاء' },
  status: { pending: 'قيد الانتظار', confirmed: 'مؤكد', arrived: 'وصل', in_consultation: 'في الفحص', done: 'منتهٍ', no_show: 'غائب', cancelled: 'ملغى', draft: 'مسودة', issued: 'صادرة', partially_paid: 'جزئي', paid: 'مدفوعة', signed: 'موقّعة', sent: 'أُرسل', delivered: 'وصل', read: 'مقروء', failed: 'فشل', published: 'منشور', new: 'جديد', active: 'نشط' },
  source: { desk: 'الاستقبال', phone: 'الهاتف', online: 'الموقع', whatsapp: 'واتساب' },
  patients: { title: 'المرضى', count: '{{n}} ملف', file: 'الملف', name: 'الاسم', age: 'السن', phone: 'الهاتف', insurer: 'التغطية', visits: 'الزيارات', lastVisit: 'آخر زيارة', firstName: 'الاسم الشخصي', lastName: 'الاسم العائلي', sex: 'الجنس', male: 'ذكر', female: 'أنثى', birthDate: 'تاريخ الازدياد', email: 'البريد', locale: 'لغة الرسائل', created: 'تم إنشاء الملف.' },
  stats: { title: 'الإحصائيات', last30: 'آخر 30 يوماً', appointments: 'المواعيد', noShow: 'نسبة الغياب', online: 'نسبة الحجز عبر الإنترنت', revenue: 'المداخيل', newPatients: 'مرضى جدد', weekly: 'النشاط الأسبوعي', revenueWeekly: 'المداخيل الأسبوعية', topTypes: 'الأسباب الأكثر تكراراً' },
  settings: { title: 'الإعدادات', cabinet: 'العيادة', team: 'الفريق', schedules: 'أوقات العمل', types: 'أنواع المواعيد', license: 'الترخيص والعقد', online: 'الحجز عبر الإنترنت', enabled: 'مفعّل', disabled: 'غير مفعّل', validation: 'تأكيد يدوي', reminders: 'تذكيرات واتساب', absences: 'العطل والغيابات', days: ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'] },
  aside: { eyebrow: 'برنامج العيادة الطبية · المغرب', title: 'موقعكم، مواعيدكم وملفات مرضاكم في مكان واحد.', site: 'موقع باسمكم، بالعربية والفرنسية، يحجز فيه المرضى مواعيدهم.', agenda: 'مواعيد مشتركة مع الكتابة، وقاعة الانتظار في الوقت الفعلي.', reminders: 'تذكيرات واتساب تلقائية: يؤكد المريض أو يلغي بردّ واحد.', records: 'الملف الطبي، وصفات يمكن التحقق منها برمز QR، الفواتير والتحصيل.' },
  invite: { title: 'الانضمام إلى {{cabinet}}', subtitle: 'دعوة لـ {{email}} · {{role}}', newPassword: 'اختر كلمة مرور', currentPassword: 'كلمة مرور حسابك', confirm: 'أكد كلمة المرور', rules: '10 أحرف على الأقل، مع حروف وأرقام.', join: 'الانضمام إلى العيادة', invalidTitle: 'انتهت صلاحية الدعوة', invalid: 'هذا الرابط لم يعد صالحاً. اطلب من العيادة إرسال دعوة جديدة.' },
  reset: { forgot: 'نسيت كلمة المرور؟', forgotTitle: 'نسيت كلمة المرور', forgotHint: 'أدخل البريد الإلكتروني لحسابك وسنرسل لك رابطاً لاختيار كلمة مرور جديدة.', send: 'إرسال الرابط', sent: 'إذا كان هناك حساب مرتبط بـ {{email}} فقد أُرسل إليه بريد إلكتروني. الرابط صالح لمدة 60 دقيقة.', back: 'العودة إلى تسجيل الدخول', title: 'كلمة مرور جديدة', submit: 'حفظ كلمة المرور', done: 'تم تغيير كلمة المرور. سيتم تحويلك إلى صفحة الدخول.', expired: 'هذا الرابط لم يعد صالحاً.', again: 'طلب رابط جديد' },
  se: { tab: { overview: 'نظرة عامة', content: 'الصفحة الرئيسية', doctor: 'الطبيب', services: 'العلاجات والأسئلة', posts: 'نصائح صحية', look: 'المظهر وغوغل' }, saved: 'تم الحفظ', publish: 'نشر الموقع', unpublish: 'إيقاف الموقع', publication: 'النشر', versions: 'النسخ المنشورة', restore: 'استرجاع' },
  account: { title: 'أمان الحساب', twoFactor: 'التحقق بخطوتين', on: 'مفعّل', off: 'غير مفعّل', enable: 'تفعيل', disable: 'إلغاء التفعيل', password: 'كلمة المرور', currentPassword: 'كلمة المرور الحالية' },
  roles: { owner: 'صاحب العيادة', practitioner: 'طبيب', secretary: 'الكتابة', nurse: 'ممرض(ة)', accountant: 'محاسب' },
}

export function applyDirection(lng: string) {
  document.documentElement.lang = lng
  document.documentElement.dir = lng === 'ar' ? 'rtl' : 'ltr'
}

type Tree = { [k: string]: string | string[] | Tree }
const merge = (a: Tree, b: Tree): Tree => {
  const out: Tree = { ...a }
  for (const [k, v] of Object.entries(b)) out[k] = v && typeof v === 'object' && !Array.isArray(v) && typeof out[k] === 'object' ? merge(out[k] as Tree, v as Tree) : v
  return out
}

i18n.use(initReactI18next).init({
  resources: { fr: { translation: merge(merge(fr as Tree, frV1), frCalls) }, ar: { translation: merge(merge(merge(ar as Tree, arExtra as unknown as Tree), arV1), arCalls) } },
  lng: localStorage.getItem('tabibpro.lang') ?? 'fr',
  fallbackLng: 'fr',
  interpolation: { escapeValue: false },
  returnObjects: true,
})
applyDirection(i18n.language)
i18n.on('languageChanged', (l) => {
  localStorage.setItem('tabibpro.lang', l)
  applyDirection(l)
})

export default i18n
