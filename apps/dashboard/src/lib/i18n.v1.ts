// Textes ajoutés pour la V1 (fusionnés dans lib/i18n.ts). Les deux langues côte à côte : rien ne manque en arabe.
export const frV1 = {
  consult: { certificate: 'Certificats et examens' },
  doc: {
    title: 'Certificat, courrier ou demande d’examens', exams: 'Examens à réaliser', insert: { diagnosis: 'Ajouter le diagnostic', drugs: 'Ajouter les médicaments prescrits' },
    secret: 'Secret médical : n’ajoutez le diagnostic ou le traitement que si le patient le demande. Un employeur ou une école n’a pas à les connaître.',
    types: { imaging_request: 'Demande d’imagerie', lab_request: 'Demande d’analyses' },
  },
  common: { download: 'Télécharger', switchCabinet: 'Changer de cabinet', optional: 'facultatif' },
  patients: {
    edit: 'Modifier le dossier', firstNameAr: 'Prénom en arabe', lastNameAr: 'Nom en arabe', cin: 'CIN', phone2: 'Autre téléphone', address: 'Adresse', city: 'Ville',
    profession: 'Profession', referring: 'Médecin traitant', emergencyName: 'Personne à prévenir', emergencyPhone: 'Son téléphone', notes: 'Notes administratives',
    notesHint: 'Visibles par le secrétariat : n’y écrivez rien de médical.', contact: 'Coordonnées', more: 'Autres informations',
    whatsapp: 'Le patient accepte les messages WhatsApp', whatsappHint: 'Rappels de rendez-vous et ordonnances. Décochez s’il s’y oppose.',
    noCoverage: 'Sans couverture', membership: 'N° d’immatriculation', relation: 'Assuré', rel: { self: 'Le patient', spouse: 'Son conjoint', child: 'Son parent' }, insuredName: 'Nom de l’assuré', validUntil: 'Valable jusqu’au',
    archived: 'Dossiers archivés', active: 'Dossiers actifs',
  },
  patient: {
    archive: 'Archiver le dossier', archiveConfirm: 'Archiver ce dossier ? Il sort des listes, mais rien n’est effacé : vous pourrez le restaurer.', restore: 'Restaurer le dossier', archivedOn: 'Dossier archivé le {{date}}. Restaurez-le pour le modifier ou planifier un rendez-vous.',
    export: 'Exporter le dossier', journal: 'Qui a consulté ce dossier ?', manage: 'Gestion du dossier', optOut: 'Refuse les messages WhatsApp',
  },
  files: {
    title: 'Pièces jointes', add: 'Ajouter un fichier', file: 'Fichier', hint: 'PDF, JPG, PNG ou WebP, 15 Mo maximum. Chiffré avant d’être enregistré.', type: 'Nature', date: 'Date du document', name: 'Titre',
    types: { lab_result: 'Analyses', imaging: 'Imagerie', letter: 'Courrier', report: 'Compte rendu', other: 'Autre' },
    none: 'Aucune pièce jointe.', secretary: 'Déposez ici les documents remis à l’accueil. Seuls les soignants peuvent les ouvrir.', done: 'Fichier ajouté au dossier.', confirmDelete: 'Supprimer « {{name}} » ?', send: 'Envoyer',
  },
  agenda: {
    move: 'Déplacer', moveTitle: 'Déplacer le rendez-vous', moveHint: 'Le patient n’est pas prévenu automatiquement : pensez à l’appeler. Le rappel WhatsApp partira avec le nouvel horaire.', confirmMove: 'Confirmer le nouvel horaire',
    cancel: 'Annuler le rendez-vous', cancelConfirm: 'Annuler ce rendez-vous ? Pensez à prévenir le patient.', allPractitioners: 'Tous les praticiens', dragHint: 'Glissez un rendez-vous pour le déplacer, double-cliquez sur un créneau pour en créer un.', unverified: 'Numéro non vérifié',
    unverifiedHint: 'Le patient n’a pas confirmé son numéro par code. Appelez-le avant d’accepter.',
  },
  rx: { saveTemplate: 'Enregistrer comme modèle', templateName: 'Nom du modèle', templateSaved: 'Modèle enregistré.', newTemplate: 'Nouveau modèle', editTemplate: 'Modifier le modèle', deleteTemplate: 'Supprimer le modèle « {{name}} » ?', noTemplate: 'Aucun modèle. Enregistrez une ordonnance fréquente pour la réutiliser en un clic.' },
  settings: {
    acts: 'Actes et tarifs', act: 'Acte', newAct: 'Nouvel acte', noAct: 'Aucun acte enregistré.', actHint: 'Proposés à la facturation. Un acte désactivé n’est plus proposé ; les anciennes factures ne changent pas.', actCode: 'Code interne', actNomenclature: 'Code nomenclature', actPrice: 'Tarif (MAD)',
    documents: 'Ordonnances et factures', logo: 'Logo du cabinet', signature: 'Signature', stamp: 'Cachet', choose: 'Choisir une image', replace: 'Remplacer', imageHint: 'PNG à fond transparent de préférence, 4 Mo maximum.',
    printedOn: 'Signature et cachet sont imprimés sur vos ordonnances et certificats. Ils sont chiffrés ; seul le titulaire les voit ici.',
    header: 'Ligne sous le nom du médecin', headerHint: 'Vide : la spécialité', footer: 'Pied de page', footerHint: 'Vide : nom et adresse du cabinet',
    cndp: 'N° de déclaration CNDP', cndpHint: 'Affiché dans la politique de confidentialité de votre site.',
    security: 'Sécurité et données', require2fa: 'Exiger la double authentification de toute l’équipe', require2faHint: 'Sans elle, un membre ne peut plus ouvrir l’application. Activez d’abord la vôtre.', imposed2fa: 'Obligatoire pour tous les cabinets.',
    journal: 'Journal des accès', journalHint: 'Qui a ouvert, modifié ou imprimé un dossier, et quand.', openJournal: 'Ouvrir le journal',
    export: 'Exporter mes données', exportHint: 'Patients, consultations, ordonnances, factures (fichiers Excel) et pièces jointes, dans une archive ZIP.', exportWarning: 'Ce fichier contient tous vos dossiers médicaux en clair. Ne l’envoyez pas par e-mail et rangez-le dans un endroit sûr.', exportFiles: 'Inclure les pièces jointes', exportGo: 'Créer et télécharger', exporting: 'Préparation de l’archive…',
  },
  audit: {
    title: 'Journal des accès', subtitle: 'Chaque ouverture, modification ou impression est enregistrée et ne peut pas être effacée.', when: 'Date', who: 'Qui', what: 'Action', patient: 'Patient', ip: 'Adresse IP', everyone: 'Toute l’équipe', everyAction: 'Toutes les actions', from: 'Du', to: 'Au', onlyPatient: 'Dossier : {{name}}', clear: 'Voir tout', visitor: 'Visiteur du site',
    action: { view: 'Consultation', create: 'Création', update: 'Modification', delete: 'Suppression', export: 'Export', print: 'Impression', login: 'Connexion', login_failed: 'Connexion échouée' },
    subject: { Patient: 'dossier patient', Appointment: 'rendez-vous', Consultation: 'consultation', Prescription: 'ordonnance', GeneratedDocument: 'certificat ou courrier', Document: 'pièce jointe', Invoice: 'facture', Payment: 'paiement', Cabinet: 'cabinet', Practitioner: 'praticien', User: 'compte', Act: 'acte', Invitation: 'invitation', AppointmentType: 'type de rendez-vous', Post: 'article', Site: 'site', MedicalHistory: 'antécédent', CurrentTreatment: 'traitement' },
  },
  account: { forcedTitle: 'Protégez votre compte pour continuer', forcedWhy: 'Votre cabinet exige la double authentification : vous accédez à des dossiers médicaux. Comptez deux minutes, avec votre téléphone.', codesSaved: 'J’ai noté mes codes, continuer' },
}

export const arV1 = {
  consult: { certificate: 'الشهادات والفحوصات' },
  doc: {
    title: 'شهادة أو رسالة أو طلب فحوصات', exams: 'الفحوصات المطلوبة', insert: { diagnosis: 'إضافة التشخيص', drugs: 'إضافة الأدوية الموصوفة' },
    secret: 'السر الطبي: لا تضيفوا التشخيص أو العلاج إلا بطلب من المريض. لا يحق للمشغّل أو المدرسة الاطلاع عليهما.',
    types: { imaging_request: 'طلب تصوير طبي', lab_request: 'طلب تحاليل' },
  },
  common: { download: 'تحميل', switchCabinet: 'تغيير العيادة', optional: 'اختياري' },
  patients: {
    edit: 'تعديل الملف', firstNameAr: 'الاسم الشخصي بالعربية', lastNameAr: 'الاسم العائلي بالعربية', cin: 'رقم البطاقة الوطنية', phone2: 'هاتف آخر', address: 'العنوان', city: 'المدينة',
    profession: 'المهنة', referring: 'الطبيب المعالج', emergencyName: 'شخص يمكن الاتصال به', emergencyPhone: 'هاتفه', notes: 'ملاحظات إدارية',
    notesHint: 'تراها الكتابة: لا تكتبوا فيها أي معلومة طبية.', contact: 'معلومات الاتصال', more: 'معلومات أخرى',
    whatsapp: 'يقبل المريض رسائل واتساب', whatsappHint: 'تذكيرات المواعيد والوصفات. أزيلوا العلامة إذا رفض.',
    noCoverage: 'بدون تغطية', membership: 'رقم التسجيل', relation: 'المؤمَّن له', rel: { self: 'المريض', spouse: 'الزوج(ة)', child: 'أحد الوالدين' }, insuredName: 'اسم المؤمَّن له', validUntil: 'صالح إلى غاية',
    archived: 'الملفات المؤرشفة', active: 'الملفات النشطة',
  },
  patient: {
    archive: 'أرشفة الملف', archiveConfirm: 'أرشفة هذا الملف؟ سيختفي من القوائم دون حذف أي شيء، ويمكن استرجاعه.', restore: 'استرجاع الملف', archivedOn: 'أُرشف الملف يوم {{date}}. استرجعوه لتعديله أو لبرمجة موعد.',
    export: 'تصدير الملف', journal: 'من اطّلع على هذا الملف؟', manage: 'إدارة الملف', optOut: 'يرفض رسائل واتساب',
  },
  files: {
    title: 'المرفقات', add: 'إضافة ملف', file: 'الملف', hint: 'PDF أو JPG أو PNG أو WebP، 15 ميغابايت كحد أقصى. يُشفَّر قبل الحفظ.', type: 'النوع', date: 'تاريخ الوثيقة', name: 'العنوان',
    types: { lab_result: 'تحاليل', imaging: 'أشعة', letter: 'رسالة', report: 'تقرير', other: 'أخرى' },
    none: 'لا توجد مرفقات.', secretary: 'ضعوا هنا الوثائق المسلَّمة في الاستقبال. لا يفتحها إلا الطاقم الطبي.', done: 'أُضيف الملف.', confirmDelete: 'حذف « {{name}} »؟', send: 'إرسال',
  },
  agenda: {
    move: 'تغيير الموعد', moveTitle: 'تغيير الموعد', moveHint: 'لا يُخبَر المريض تلقائياً: اتصلوا به. سيُرسل تذكير واتساب بالتوقيت الجديد.', confirmMove: 'تأكيد التوقيت الجديد',
    cancel: 'إلغاء الموعد', cancelConfirm: 'إلغاء هذا الموعد؟ لا تنسوا إخبار المريض.', allPractitioners: 'كل الأطباء', dragHint: 'اسحبوا موعداً لتغييره، أو انقروا مرتين على وقت فارغ لإنشاء موعد.', unverified: 'رقم غير مؤكد',
    unverifiedHint: 'لم يؤكد المريض رقمه بالرمز. اتصلوا به قبل القبول.',
  },
  rx: { saveTemplate: 'حفظ كنموذج', templateName: 'اسم النموذج', templateSaved: 'تم حفظ النموذج.', newTemplate: 'نموذج جديد', editTemplate: 'تعديل النموذج', deleteTemplate: 'حذف النموذج « {{name}} »؟', noTemplate: 'لا توجد نماذج. احفظوا وصفة متكررة لإعادة استعمالها بنقرة واحدة.' },
  settings: {
    acts: 'الأعمال والأسعار', act: 'عمل', newAct: 'عمل جديد', noAct: 'لا توجد أعمال.', actHint: 'تُقترح عند الفوترة. العمل المعطَّل لا يُقترح؛ والفواتير القديمة لا تتغير.', actCode: 'الرمز الداخلي', actNomenclature: 'رمز المصنَّف', actPrice: 'السعر (درهم)',
    documents: 'الوصفات والفواتير', logo: 'شعار العيادة', signature: 'التوقيع', stamp: 'الختم', choose: 'اختيار صورة', replace: 'استبدال', imageHint: 'يُفضَّل PNG بخلفية شفافة، 4 ميغابايت كحد أقصى.',
    printedOn: 'يُطبع التوقيع والختم على الوصفات والشهادات. وهما مشفَّران ولا يراهما هنا إلا صاحب العيادة.',
    header: 'السطر تحت اسم الطبيب', headerHint: 'فارغ: التخصص', footer: 'أسفل الصفحة', footerHint: 'فارغ: اسم العيادة وعنوانها',
    cndp: 'رقم التصريح لدى اللجنة الوطنية CNDP', cndpHint: 'يظهر في سياسة الخصوصية بموقعكم.',
    security: 'الأمان والبيانات', require2fa: 'فرض التحقق بخطوتين على كل الفريق', require2faHint: 'بدونه لا يمكن لأي عضو فتح التطبيق. فعّلوا تحققكم أولاً.', imposed2fa: 'إلزامي لكل العيادات.',
    journal: 'سجل الاطلاع', journalHint: 'من فتح أو عدّل أو طبع ملفاً، ومتى.', openJournal: 'فتح السجل',
    export: 'تصدير بياناتي', exportHint: 'المرضى والفحوصات والوصفات والفواتير (ملفات Excel) والمرفقات، في ملف ZIP.', exportWarning: 'يحتوي هذا الملف على كل ملفاتكم الطبية دون تشفير. لا ترسلوه بالبريد الإلكتروني واحفظوه في مكان آمن.', exportFiles: 'تضمين المرفقات', exportGo: 'إنشاء وتحميل', exporting: 'جارٍ تحضير الملف…',
  },
  audit: {
    title: 'سجل الاطلاع', subtitle: 'كل فتح أو تعديل أو طباعة يُسجَّل ولا يمكن محوه.', when: 'التاريخ', who: 'من', what: 'العملية', patient: 'المريض', ip: 'عنوان IP', everyone: 'كل الفريق', everyAction: 'كل العمليات', from: 'من', to: 'إلى', onlyPatient: 'الملف: {{name}}', clear: 'عرض الكل', visitor: 'زائر الموقع',
    action: { view: 'اطلاع', create: 'إنشاء', update: 'تعديل', delete: 'حذف', export: 'تصدير', print: 'طباعة', login: 'دخول', login_failed: 'محاولة دخول فاشلة' },
    subject: { Patient: 'ملف مريض', Appointment: 'موعد', Consultation: 'فحص', Prescription: 'وصفة', GeneratedDocument: 'شهادة أو رسالة', Document: 'مرفق', Invoice: 'فاتورة', Payment: 'أداء', Cabinet: 'العيادة', Practitioner: 'طبيب', User: 'حساب', Act: 'عمل', Invitation: 'دعوة', AppointmentType: 'نوع موعد', Post: 'مقال', Site: 'الموقع', MedicalHistory: 'سابقة', CurrentTreatment: 'علاج' },
  },
  account: { forcedTitle: 'أمّنوا حسابكم للمتابعة', forcedWhy: 'تفرض عيادتكم التحقق بخطوتين لأنكم تطّلعون على ملفات طبية. دقيقتان تكفيان، وهاتفكم بيدكم.', codesSaved: 'سجّلت الرموز، متابعة' },
}
