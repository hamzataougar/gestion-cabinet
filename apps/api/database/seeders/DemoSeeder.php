<?php

namespace Database\Seeders;

use App\Models\Act;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\CabinetUser;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Consultation;
use App\Models\CreditTransaction;
use App\Models\CurrentTreatment;
use App\Models\DocumentTemplate;
use App\Models\Drug;
use App\Models\Faq;
use App\Models\Insurer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MedicalHistory;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\OnlineBookingSetting;
use App\Models\Patient;
use App\Models\PatientInsurance;
use App\Models\Payment;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Practitioner;
use App\Models\PractitionerProfile;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\PrescriptionTemplate;
use App\Models\ReminderRule;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Site;
use App\Models\SiteAnalyticsDaily;
use App\Models\SiteBlock;
use App\Models\SiteDomain;
use App\Models\SitePage;
use App\Models\SiteTemplate;
use App\Models\SiteVersion;
use App\Models\Specialty;
use App\Models\User;
use App\Models\VitalSign;
use App\Support\CurrentCabinet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Cabinet de démonstration « Dr Salma Bennani » (données fictives), cohérent avec les maquettes v1.
 * Comptes (mot de passe : password) :
 *   dr.bennani@demo.tabibpro.ma (propriétaire + médecin)
 *   secretariat@demo.tabibpro.ma (secrétaire)
 *   admin@tabibpro.ma (administrateur de la plateforme)
 */
class DemoSeeder extends Seeder
{
    private const TZ = 'Africa/Casablanca';

    public function run(): void
    {
        mt_srand(42);
        if (app()->isLocal()) { // fichiers chiffrés de la base précédente, devenus orphelins
            \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory('cabinets');
        }
        \Illuminate\Support\Facades\Artisan::call('drugs:import'); // référentiel CNOPS (≈ 5 900 médicaments)
        $now = CarbonImmutable::now(self::TZ);
        $today = $now->startOfDay();

        User::create(['first_name' => 'Équipe', 'last_name' => 'Tabib Pro', 'email' => 'admin@tabibpro.ma',
            'password' => 'password', 'is_platform_admin' => true, 'email_verified_at' => now()]);

        $casa = City::where('name_fr', 'Casablanca')->firstOrFail();
        $cabinet = Cabinet::create([
            'name' => 'Cabinet Dr Salma Bennani', 'slug' => 'dr-bennani', 'address' => '12 rue Ibnou Mounir, Maârif',
            'city_id' => $casa->id, 'postal_code' => '20330', 'phone' => '0522254718', 'whatsapp_phone' => '0661472583',
            'email' => 'contact@dr-bennani.tabibpro.ma', 'latitude' => 33.5792, 'longitude' => -7.6326,
            'status' => 'active', 'message_credit_balance' => 0,
        ]);
        app(CurrentCabinet::class)->set($cabinet);
        RolesSeeder::createRolesFor($cabinet->id);

        CabinetSetting::create(['cabinet_id' => $cabinet->id, 'slot_minutes' => 15, 'invoice_prefix' => 'F', 'invoice_next_number' => 1,
            'prescription_layout' => ['header' => 'Dr Salma Bennani — Médecin généraliste', 'footer' => '12 rue Ibnou Mounir, Maârif, Casablanca · 05 22 00 00 00']]);

        $doctorUser = User::create(['first_name' => 'Salma', 'last_name' => 'Bennani', 'email' => 'dr.bennani@demo.tabibpro.ma',
            'phone' => '0600000001', 'password' => 'password', 'email_verified_at' => now()]);
        $secretaryUser = User::create(['first_name' => 'Amina', 'last_name' => 'Lahlou', 'email' => 'secretariat@demo.tabibpro.ma',
            'phone' => '0600000002', 'password' => 'password', 'email_verified_at' => now()]);
        CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $doctorUser->id, 'job_title' => 'Médecin généraliste', 'is_owner' => true, 'status' => 'active', 'joined_at' => now()]);
        CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $secretaryUser->id, 'job_title' => 'Secrétaire médicale', 'status' => 'active', 'joined_at' => now()]);
        $doctorUser->assignRole(['owner', 'practitioner']);
        $secretaryUser->assignRole('secretary');

        $doctor = Practitioner::create(['user_id' => $doctorUser->id, 'specialty_id' => Specialty::where('code', 'general_medicine')->value('id'),
            'title' => 'Dr', 'first_name' => 'Salma', 'last_name' => 'Bennani', 'inpe' => '112457309', 'order_number' => '14872',
            'agenda_color' => '#176B57', 'default_fee' => 250]);
        PractitionerProfile::create(['practitioner_id' => $doctor->id,
            'bio_fr' => "Médecin généraliste installée à Maârif depuis 2012, je suis des familles entières, des nourrissons aux grands-parents. Je prends le temps d’expliquer un diagnostic et un traitement, et je travaille en lien étroit avec les spécialistes et les laboratoires du quartier.\n\nMes domaines de prédilection : le suivi du diabète et de l’hypertension, la prévention (vaccins, bilans de santé) et la santé de la femme.",
            'bio_ar' => 'طبيبة عامة بالمعاريف منذ 2012، أتابع عائلات بأكملها من الرضع إلى الأجداد. أحرص على شرح التشخيص والعلاج بوضوح، وأعمل بتنسيق مع الأطباء المختصين والمختبرات بالحي.',
            'education' => ['Doctorat en médecine — Faculté de médecine et de pharmacie de Casablanca (2009)',
                'Diplôme universitaire de diabétologie pratique (2014)', 'Formation continue en médecine d’urgence et en vaccinologie'],
            'languages' => ['Arabe', 'Darija', 'Français', 'Amazigh']]);
        $doctor->insurers()->attach(Insurer::whereIn('code', ['CNSS', 'CNOPS'])->pluck('id'));

        $services = collect([
            ['Consultation générale', 'Examen, diagnostic et orientation pour adultes et enfants.'],
            ['Maladies chroniques', 'Suivi du diabète, de l’hypertension et du cholestérol.'],
            ['Vaccination', 'Calendrier vaccinal de l’enfant, rappels adultes, voyages.'],
            ['Bilan de santé', 'Bilan complet, prescription et lecture des analyses.'],
            ['Certificats médicaux', 'Aptitude au sport, certificats scolaires et administratifs.'],
            ['Suivi de la femme', 'Contraception, suivi gynécologique de base, ménopause.'],
        ])->map(fn ($s, $i) => Service::create(['name_fr' => $s[0], 'description_fr' => $s[1], 'sort_order' => $i]));
        $doctor->services()->attach($services->pluck('id'));

        // Horaires : lundi–vendredi 9h–13h et 15h–19h, samedi 9h–13h.
        foreach (range(1, 5) as $d) {
            Schedule::create(['practitioner_id' => $doctor->id, 'weekday' => $d, 'start_time' => '09:00', 'end_time' => '13:00']);
            Schedule::create(['practitioner_id' => $doctor->id, 'weekday' => $d, 'start_time' => '15:00', 'end_time' => '19:00']);
        }
        Schedule::create(['practitioner_id' => $doctor->id, 'weekday' => 6, 'start_time' => '09:00', 'end_time' => '13:00']);
        ScheduleException::create(['practitioner_id' => $doctor->id, 'type' => 'holiday', 'reason' => 'Congés',
            'starts_at' => $today->addDays(20)->utc(), 'ends_at' => $today->addDays(27)->utc()]);

        $types = collect([
            ['general', 'Consultation générale', 'استشارة عامة', 20, '#176B57', 250, true],
            ['chronic', 'Suivi maladie chronique', 'تتبع مرض مزمن', 20, '#3E9B82', 250, true],
            ['vaccine', 'Vaccination', 'تلقيح', 15, '#E9925E', 150, true],
            ['certificate', 'Certificat médical', 'شهادة طبية', 15, '#8A6FB0', 150, false],
            ['first', 'Première consultation', 'استشارة أولى', 30, '#2F7FB8', 300, true],
            ['results', 'Résultats d’analyses', 'نتائج التحاليل', 15, '#5B6B6B', 150, false],
        ])->mapWithKeys(fn ($t, $i) => [$t[0] => AppointmentType::create(['name_fr' => $t[1], 'name_ar' => $t[2], 'duration_minutes' => $t[3],
            'color' => $t[4], 'default_price' => $t[5], 'is_bookable_online' => $t[6], 'sort_order' => $i])]);

        OnlineBookingSetting::create(['cabinet_id' => $cabinet->id, 'practitioner_id' => $doctor->id, 'is_enabled' => true,
            'requires_confirmation' => true, 'message_fr' => 'Merci d’arriver 10 minutes avant l’heure du rendez-vous.',
            'message_ar' => 'المرجو الحضور 10 دقائق قبل الموعد.']);

        $acts = collect([
            ['C', 'Consultation', 250], ['CS', 'Consultation de contrôle', 150], ['ECG', 'Électrocardiogramme', 200],
            ['VAC', 'Acte de vaccination', 100], ['CERT', 'Certificat médical', 150],
        ])->mapWithKeys(fn ($a) => [$a[0] => Act::create(['code' => $a[0], 'name' => $a[1], 'price' => $a[2]])]);

        // Médicaments réels du référentiel CNOPS (importé plus haut). Libellé d'ordonnance : « Doliprane 1 g ».
        $med = function (string $name, string $dosage, ?string $form = null) {
            $d = Drug::where('source_version', 'cnops-2014')->where('name', $name)->where('dosage', $dosage)
                ->when($form, fn ($q) => $q->where('form', 'like', $form.'%'))->first();

            return $d ? ['drug' => $d, 'label' => mb_convert_case(preg_replace('/ '.preg_quote(strtok($d->dosage, ' '), '/').'$/', '', $d->name), MB_CASE_TITLE).' '.mb_strtolower($d->dosage)] : ['drug' => null, 'label' => "$name $dosage"];
        };
        // Scénarios cliniques par motif : [motif, examen, diagnostic, conduite à tenir, [[médicament, posologie, jours], …]]
        $scenarios = [
            'general' => [
                ['Fièvre, mal de gorge depuis 2 jours', 'T° 38,6 °C. Amygdales érythémato-pultacées, adénopathies sous-angulo-maxillaires sensibles. Pas de toux.', 'Angine bactérienne probable (score de McIsaac 4)',
                    'Antibiothérapie 6 jours, antipyrétique. Reconsulter si persistance de la fièvre au-delà de 48 h.', [[$med('AUGMENTIN', '1 G / 125 MG'), '1 sachet matin et soir au milieu du repas', 6], [$med('DOLIPRANE', '1 G'), '1 comprimé toutes les 6 heures si fièvre ou douleur, sans dépasser 4 par jour', 5]]],
                ['Toux et nez qui coule depuis 4 jours', 'Apyrétique. Rhinorrhée claire, auscultation pulmonaire libre, tympans normaux.', 'Rhinopharyngite virale',
                    'Lavages de nez au sérum physiologique, hydratation. Pas d’antibiotique.', [[$med('DOLIPRANE', '1 G'), '1 comprimé jusqu’à 3 fois par jour si besoin', 5], [$med('RHINATHIOL ADULTES EXPECTORANT', '5 %'), '1 cuillère à soupe 3 fois par jour', 5]]],
                ['Brûlures d’estomac après les repas', 'Abdomen souple, sensibilité épigastrique isolée. Poids stable.', 'Reflux gastro-œsophagien',
                    'Règles hygiéno-diététiques (dîner léger, surélever la tête du lit). IPP 4 semaines puis réévaluation.', [[$med('INEXIUM', '20 MG'), '1 comprimé le matin à jeun', 28], [$med('GAVISCON', '500 MG / 267 MG'), '1 sachet après les repas en cas de brûlures', 14]]],
                ['Douleurs abdominales et diarrhée depuis la veille', 'Apyrétique, bon état d’hydratation. Abdomen souple, bruits hydro-aériques augmentés.', 'Gastro-entérite aiguë',
                    'Réhydratation orale, alimentation adaptée. Arrêt de travail de 2 jours.', [[$med('SMECTA', '3 G'), '1 sachet 3 fois par jour', 3], [$med('SPASFON', '80 MG', 'COMPRIME'), '2 comprimés en cas de douleur, jusqu’à 3 fois par jour', 3]]],
                ['Lombalgie après un effort de port de charge', 'Contracture paravertébrale lombaire, pas de déficit neurologique, Lasègue négatif.', 'Lombalgie commune aiguë',
                    'Maintien de l’activité, chaleur locale. Anti-inflammatoire 5 jours au cours des repas.', [[$med('BRUFEN', '400 MG'), '1 comprimé 3 fois par jour au milieu des repas', 5], [$med('DOLIPRANE', '1 G'), '1 comprimé jusqu’à 3 fois par jour si douleur', 7]]],
                ['Éternuements et yeux qui piquent depuis le printemps', 'Conjonctives rouges, rhinorrhée claire. Auscultation normale.', 'Rhinite allergique saisonnière',
                    'Antihistaminique pendant la saison pollinique. Bilan allergologique si récidive.', [[$med('AERIUS', '5 MG', 'COMPRIME'), '1 comprimé le soir', 30]]],
            ],
            'chronic' => [
                ['Suivi diabète de type 2', 'Glycémie capillaire à jeun 1,32 g/L. Examen des pieds normal. HbA1c du mois dernier : 7,2 %.', 'Diabète de type 2 équilibré',
                    'Poursuite du traitement. Bilan à 3 mois : HbA1c, créatinine, microalbuminurie. Fond d’œil annuel.', [[$med('GLUCOPHAGE 850', '850 MG'), '1 comprimé matin et soir au cours des repas', 90]]],
                ['Suivi hypertension artérielle', 'TA 136/84 mmHg aux deux bras, FC 72/min. Pas d’œdème.', 'HTA contrôlée',
                    'Poursuite du traitement, réduction du sel. Automesure tensionnelle à domicile.', [[$med('AMLOR', '5 MG'), '1 comprimé le matin', 90]]],
                ['Suivi cholestérol', 'LDL-c à 1,62 g/L sur le dernier bilan. Pas de plainte musculaire.', 'Hypercholestérolémie',
                    'Statine et conseils alimentaires. Contrôle du bilan lipidique et des transaminases dans 3 mois.', [[$med('TAHOR', '10 MG'), '1 comprimé le soir', 90]]],
                ['Suivi hypothyroïdie', 'TSH 2,1 mUI/L sous traitement. Pas de signe clinique de dysthyroïdie.', 'Hypothyroïdie équilibrée',
                    'Même posologie, TSH dans 6 mois.', [[$med('LEVOTHYROX', '50 µG'), '1 comprimé le matin à jeun, 30 minutes avant le petit-déjeuner', 90]]],
            ],
            'vaccine' => [['Vaccination', 'Pas de contre-indication. Carnet de vaccination vérifié.', 'Vaccination à jour', 'Vaccin administré. Prochain rappel noté dans le carnet.', []]],
            'certificate' => [['Certificat d’aptitude au sport', 'TA 118/72 mmHg, FC 64/min, auscultation cardio-pulmonaire normale.', 'Aucune contre-indication à la pratique sportive', 'Certificat remis.', []]],
            'results' => [['Lecture d’un bilan biologique', 'Bilan : NFS normale, glycémie 0,98 g/L, cholestérol total 2,05 g/L, TSH normale.', 'Bilan sans anomalie', 'Pas de traitement. Bilan de contrôle dans un an.', []],
                ['Lecture du bilan : carence en vitamine D', 'Vitamine D 14 ng/mL. Fatigue, crampes nocturnes.', 'Carence en vitamine D', 'Supplémentation et exposition solaire. Contrôle dans 3 mois.', []]],
            'first' => [['Première consultation, bilan de santé', 'Examen clinique complet sans particularité. IMC 26,4. TA 128/80 mmHg.', 'Surpoids, pas d’autre facteur de risque',
                'Conseils hygiéno-diététiques, activité physique 30 min/jour. Bilan biologique prescrit.', []]],
        ];

        // ---------- Patients ----------
        $named = [
            ['Fatima Zahra', 'Alaoui', 'female', 34], ['Hamza', 'Berrada', 'male', 22], ['Nadia', 'Chraibi', 'female', 61],
            ['Youssef', 'El Amrani', 'male', 54], ['Imane', 'Tazi', 'female', 31], ['Omar', 'Benjelloun', 'male', 47],
            ['Salma', 'Idrissi', 'female', 28], ['Karim', 'Ouazzani', 'male', 39], ['Rachid', 'Fassi Fihri', 'male', 66],
            ['Khadija', 'Benkirane', 'female', 52], ['Mehdi', 'Squalli', 'male', 8], ['Laila', 'Kettani', 'female', 44],
            ['Anas', 'Lahlou', 'male', 19], ['Zineb', 'Sefrioui', 'female', 37],
        ];
        $firsts = [['Mohamed', 'male'], ['Ahmed', 'male'], ['Ayoub', 'male'], ['Adam', 'male'], ['Ilyas', 'male'], ['Said', 'male'],
            ['Hassan', 'male'], ['Abdellah', 'male'], ['Aya', 'female'], ['Meryem', 'female'], ['Houda', 'female'], ['Sanae', 'female'],
            ['Hajar', 'female'], ['Ghita', 'female'], ['Kenza', 'female'], ['Siham', 'female']];
        $lasts = ['Bennis', 'Cherkaoui', 'Daoudi', 'El Fassi', 'Haddad', 'Jaidi', 'Mansouri', 'Naciri', 'Rami', 'Saadi', 'Tahiri', 'Zerouali', 'Amrani', 'Belhaj'];
        for ($i = 0; count($named) < 60; $i++) {
            [$f, $sex] = $firsts[$i % count($firsts)];
            $named[] = [$f, $lasts[($i * 7) % count($lasts)], $sex, mt_rand(2, 85)];
        }
        $cnss = Insurer::where('code', 'CNSS')->first();
        $cnops = Insurer::where('code', 'CNOPS')->first();
        $patients = collect($named)->values()->map(function ($p, $i) use ($casa, $today, $cnss, $cnops) {
            $patient = Patient::create([
                'file_number' => sprintf('P%05d', $i + 1), 'first_name' => $p[0], 'last_name' => $p[1], 'sex' => $p[2],
                'birth_date' => $today->subYears($p[3])->subDays(mt_rand(0, 360))->toDateString(),
                'phone' => (mt_rand(0, 3) ? '06' : '07').str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT), 'city_id' => $casa->id, 'preferred_locale' => $i % 5 === 0 ? 'ar' : 'fr',
                'source' => $i % 6 === 0 ? 'online' : 'desk',
            ]);
            if ($i % 3 !== 2) {
                PatientInsurance::create(['patient_id' => $patient->id, 'insurer_id' => ($i % 4 === 0 ? $cnops : $cnss)->id,
                    'membership_number' => sprintf('%09d', 100000000 + $i * 104729)]);
            }

            return $patient;
        });
        $byName = $patients->keyBy(fn ($p) => $p->first_name.' '.$p->last_name);

        // Dossier : antécédents et allergies de quelques patients.
        $youssef = $byName['Youssef El Amrani'];
        MedicalHistory::create(['patient_id' => $youssef->id, 'type' => 'allergy', 'label' => 'Pénicilline', 'severity' => 'severe', 'details' => 'Urticaire généralisée en 2019.']);
        MedicalHistory::create(['patient_id' => $youssef->id, 'type' => 'medical', 'label' => 'Diabète de type 2', 'started_on' => $today->subYears(6)->toDateString()]);
        CurrentTreatment::create(['patient_id' => $youssef->id, 'drug_id' => $med('GLUCOPHAGE 850', '850 MG')['drug']?->id, 'label' => 'Glucophage 850 mg', 'dosage' => '1 comprimé matin et soir']);
        $nadia = $byName['Nadia Chraibi'];
        MedicalHistory::create(['patient_id' => $nadia->id, 'type' => 'medical', 'label' => 'Hypertension artérielle', 'started_on' => $today->subYears(4)->toDateString()]);
        CurrentTreatment::create(['patient_id' => $nadia->id, 'drug_id' => $med('AMLOR', '5 MG')['drug']?->id, 'label' => 'Amlor 5 mg', 'dosage' => '1 comprimé le matin']);
        MedicalHistory::create(['patient_id' => $byName['Khadija Benkirane']->id, 'type' => 'surgical', 'label' => 'Appendicectomie', 'started_on' => '2004-05-01', 'is_active' => false]);
        MedicalHistory::create(['patient_id' => $byName['Mehdi Squalli']->id, 'type' => 'allergy', 'label' => 'Arachide', 'severity' => 'moderate']);

        // ---------- Rendez-vous ----------
        $at = fn (CarbonImmutable $day, string $hm) => $day->setTimeFromTimeString($hm);
        $make = function (Patient $p, CarbonImmutable $start, string $type, string $status, string $source = 'desk', array $extra = []) use ($doctor, $types, $secretaryUser) {
            $t = $types[$type];

            return Appointment::create(array_merge([
                'practitioner_id' => $doctor->id, 'patient_id' => $p->id, 'appointment_type_id' => $t->id,
                'starts_at' => $start->utc(), 'ends_at' => $start->addMinutes($t->duration_minutes)->utc(),
                'status' => $status, 'source' => $source, 'booked_by' => $source === 'online' ? null : $secretaryUser->id,
            ], $extra));
        };

        // Aujourd'hui (cohérent avec la maquette).
        $todayPlan = [
            ['09:00', 'Fatima Zahra Alaoui', 'general', 'done'], ['09:30', 'Hamza Berrada', 'certificate', 'done'],
            ['10:00', 'Nadia Chraibi', 'chronic', 'in_consultation'], ['10:30', 'Youssef El Amrani', 'chronic', 'arrived', 'online'],
            ['11:00', 'Imane Tazi', 'vaccine', 'arrived'], ['11:30', 'Omar Benjelloun', 'results', 'confirmed'],
            ['12:00', 'Karim Ouazzani', 'general', 'arrived'], ['12:30', 'Rachid Fassi Fihri', 'chronic', 'confirmed'],
            ['14:00', 'Salma Idrissi', 'first', 'pending', 'online'], ['15:00', 'Khadija Benkirane', 'general', 'confirmed', 'online'],
            ['15:30', 'Mehdi Squalli', 'vaccine', 'confirmed'], ['16:00', 'Laila Kettani', 'general', 'confirmed', 'online'],
            ['17:00', 'Anas Lahlou', 'certificate', 'confirmed', 'online'], ['17:30', 'Zineb Sefrioui', 'results', 'confirmed'],
        ];
        $todayAppts = [];
        foreach ($todayPlan as $row) {
            $start = $at($today, $row[0]);
            $extra = [];
            if (in_array($row[3], ['arrived', 'in_consultation', 'done'])) {
                $extra['checked_in_at'] = $start->subMinutes(mt_rand(3, 12))->utc();
            }
            if (in_array($row[3], ['in_consultation', 'done'])) {
                $extra['started_at'] = $start->utc();
            }
            if ($row[3] === 'done') {
                $extra['completed_at'] = $start->addMinutes(20)->utc();
            }
            if ($row[3] === 'arrived') {
                $extra['checked_in_at'] = $now->subMinutes(mt_rand(1, 12))->utc();
            }
            $todayAppts[] = $make($byName[$row[1]], $start, $row[2], $row[3], $row[4] ?? 'desk', $extra);
        }

        // Historique : 6 semaines passées.
        $slots = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30'];
        $past = [];
        for ($d = 42; $d >= 1; $d--) {
            $day = $today->subDays($d);
            if ($day->isSunday()) {
                continue;
            }
            $daySlots = $day->isSaturday() ? array_slice($slots, 0, 8) : $slots;
            shuffle($daySlots);
            foreach (array_slice($daySlots, 0, mt_rand(8, 13)) as $hm) {
                $r = mt_rand(1, 100);
                $status = $r <= 84 ? 'done' : ($r <= 92 ? 'no_show' : 'cancelled');
                $typeKey = ['general', 'general', 'chronic', 'vaccine', 'certificate', 'results', 'first'][mt_rand(0, 6)];
                $start = $at($day, $hm);
                $extra = $status === 'done' ? ['checked_in_at' => $start->subMinutes(8)->utc(), 'started_at' => $start->utc(), 'completed_at' => $start->addMinutes(20)->utc()]
                    : ($status === 'cancelled' ? ['cancelled_at' => $start->subDay()->utc(), 'cancelled_by' => 'patient', 'cancellation_reason' => 'Empêchement'] : []);
                $past[] = $make($patients[mt_rand(0, $patients->count() - 1)], $start, $typeKey, $status, mt_rand(1, 100) <= 30 ? 'online' : 'desk', $extra);
            }
        }

        // À venir : 2 semaines.
        for ($d = 1; $d <= 14; $d++) {
            $day = $today->addDays($d);
            if ($day->isSunday()) {
                continue;
            }
            $daySlots = $day->isSaturday() ? array_slice($slots, 0, 8) : $slots;
            shuffle($daySlots);
            foreach (array_slice($daySlots, 0, max(2, 11 - $d)) as $hm) {
                $online = mt_rand(1, 100) <= 35;
                $make($patients[mt_rand(0, $patients->count() - 1)], $at($day, $hm), ['general', 'chronic', 'vaccine', 'first'][mt_rand(0, 3)],
                    $online && mt_rand(0, 1) ? 'pending' : 'confirmed', $online ? 'online' : 'desk');
            }
        }

        // ---------- Consultations, ordonnances, factures ----------
        $nextInvoice = 1;
        $done = collect($past)->merge($todayAppts)->filter(fn ($a) => $a->status->value === 'done');
        foreach ($done as $a) {
            $start = CarbonImmutable::parse($a->starts_at);
            $typeKey = $types->search(fn ($t) => $t->id === $a->appointment_type_id) ?: 'general';
            $pool = $scenarios[$typeKey] ?? $scenarios['general'];
            [$reason, $exam, $diag, $plan, $items] = $pool[mt_rand(0, count($pool) - 1)];
            $c = Consultation::create(['patient_id' => $a->patient_id, 'practitioner_id' => $doctor->id, 'appointment_id' => $a->id,
                'started_at' => $start, 'ended_at' => $start->addMinutes(20), 'reason' => $reason,
                'examination' => $exam, 'diagnosis' => $diag, 'plan' => $plan,
                'status' => 'signed', 'signed_at' => $start->addMinutes(20)]);
            VitalSign::create(['patient_id' => $a->patient_id, 'consultation_id' => $c->id, 'measured_at' => $start,
                'weight_kg' => mt_rand(550, 950) / 10, 'height_cm' => mt_rand(155, 188), 'systolic' => mt_rand(110, 145),
                'diastolic' => mt_rand(65, 90), 'heart_rate' => mt_rand(60, 92), 'temperature_c' => mt_rand(365, 378) / 10, 'recorded_by' => $doctorUser->id]);
            if ($items) {
                $rx = Prescription::create(['patient_id' => $a->patient_id, 'practitioner_id' => $doctor->id, 'consultation_id' => $c->id,
                    'issued_on' => $start->toDateString(), 'status' => 'issued', 'verification_code' => strtoupper(bin2hex(random_bytes(6)))]);
                foreach ($items as $k => [$m, $posology, $days]) {
                    PrescriptionItem::create(['prescription_id' => $rx->id, 'drug_id' => $m['drug']?->id, 'drug_label' => $m['label'],
                        'dosage' => $posology, 'duration_days' => $days, 'quantity' => $days > 30 ? (int) ceil($days / 30).' boîtes' : '1 boîte', 'sort_order' => $k]);
                }
            }
            $act = $a->appointmentType->duration_minutes >= 20 ? $acts['C'] : ($a->appointmentType->name_fr === 'Vaccination' ? $acts['VAC'] : $acts['CERT']);
            $paid = mt_rand(1, 100) <= 88;
            $invoice = Invoice::create(['number' => sprintf('F-%s-%05d', $start->format('Y'), $nextInvoice++), 'patient_id' => $a->patient_id,
                'practitioner_id' => $doctor->id, 'appointment_id' => $a->id, 'consultation_id' => $c->id, 'issued_on' => $start->toDateString(),
                'subtotal' => $act->price, 'discount_amount' => 0, 'total' => $act->price, 'amount_paid' => $paid ? $act->price : 0,
                'status' => $paid ? 'paid' : 'issued']);
            InvoiceItem::create(['invoice_id' => $invoice->id, 'act_id' => $act->id, 'label' => $act->name, 'quantity' => 1, 'unit_price' => $act->price, 'total' => $act->price]);
            if ($paid) {
                Payment::create(['invoice_id' => $invoice->id, 'amount' => $act->price, 'method' => ['cash', 'cash', 'cash', 'card', 'cheque'][mt_rand(0, 4)],
                    'paid_at' => $start->addMinutes(25), 'received_by' => $secretaryUser->id]);
            }
        }
        CabinetSetting::where('cabinet_id', $cabinet->id)->update(['invoice_next_number' => $nextInvoice]);

        PrescriptionTemplate::create(['practitioner_id' => $doctor->id, 'name' => 'Angine adulte', 'items' => [
            ['drug_label' => 'Augmentin 1 g / 125 mg', 'drug_id' => $med('AUGMENTIN', '1 G / 125 MG')['drug']?->id, 'dosage' => '1 sachet matin et soir au milieu du repas', 'duration_days' => 6],
            ['drug_label' => 'Doliprane 1 g', 'drug_id' => $med('DOLIPRANE', '1 G')['drug']?->id, 'dosage' => '1 comprimé toutes les 6 heures si fièvre, 4 par jour au maximum', 'duration_days' => 5],
        ]]);
        // ---------- Messages et crédits ----------
        ReminderRule::create(['channel' => 'whatsapp', 'minutes_before' => 1440, 'template_key' => 'appointment_reminder']);

        // Mode gratuit : les patients du jour ont été appelés hier par le secrétariat, la liste de demain est entamée.
        if (! \App\Messaging\Messenger::automatic()) {
            $calledBy = $secretaryUser->id;
            foreach ($todayAppts as $a) {
                $a->update(['contact_status' => $a->status->value === 'pending' ? 'no_answer' : 'confirmed', 'contact_attempts' => $a->status->value === 'pending' ? 1 : 0,
                    'contacted_at' => $today->subDay()->setTime(17, mt_rand(0, 50))->utc(), 'contacted_by' => $calledBy]);
            }
        }

        $automatic = \App\Messaging\Messenger::automatic();
        $balance = $automatic ? 500 : 0;
        if ($automatic) {
        CreditTransaction::create(['type' => 'purchase', 'amount' => 500, 'balance_after' => $balance, 'created_by' => $doctorUser->id, 'created_at' => $today->subDays(30)->utc()]);
        $reminded = collect($past)->filter(fn ($a) => CarbonImmutable::parse($a->starts_at)->gte($today->subDays(10)))->take(74)->merge(collect($todayAppts));
        foreach ($reminded as $a) {
            $start = CarbonImmutable::parse($a->starts_at);
            $sent = $start->subDay()->setTime(18, 0);
            $log = MessageLog::create(['patient_id' => $a->patient_id, 'appointment_id' => $a->id, 'channel' => 'whatsapp',
                'recipient' => $a->patient->phone, 'template_key' => 'appointment_reminder', 'provider' => 'whatsapp_cloud',
                'provider_message_id' => 'wamid.demo.'.$a->id, 'status' => in_array($a->status->value, ['pending']) ? 'delivered' : 'read',
                'credits_used' => 1, 'sent_at' => $sent->utc(), 'delivered_at' => $sent->addMinute()->utc(), 'read_at' => $sent->addMinutes(9)->utc(),
                'created_at' => $sent->utc()]);
            $balance--;
            CreditTransaction::create(['type' => 'usage', 'amount' => -1, 'balance_after' => $balance, 'message_log_id' => $log->id, 'created_at' => $sent->utc()]);
        }
        }
        $cabinet->update(['message_credit_balance' => $balance]);

        // ---------- Site du médecin ----------
        $site = Site::create(['site_template_id' => SiteTemplate::where('code', 'serenite')->value('id'), 'status' => 'published',
            'locales' => ['fr', 'ar'], 'default_locale' => 'fr', 'theme' => ['primary' => '#1E6F65'],
            'seo_title' => 'Dr Salma Bennani — Médecin généraliste à Casablanca', 'seo_description' => 'Consultations, suivi des maladies chroniques et prévention à Maârif, Casablanca. Prise de rendez-vous en ligne.',
            'cabinet_id' => $cabinet->id]);
        SiteDomain::create(['site_id' => $site->id, 'hostname' => 'dr-bennani.tabibpro.localhost', 'type' => 'subdomain', 'is_primary' => true, 'verified_at' => now(), 'ssl_status' => 'active']);
        $pages = [
            ['home', '', 'Accueil', 'الرئيسية'], ['about', 'le-medecin', 'Le médecin', 'الطبيبة'], ['services', 'consultations', 'Consultations', 'الاستشارات'],
            ['blog_index', 'conseils-sante', 'Conseils santé', 'نصائح صحية'], ['contact', 'contact', 'Contact', 'اتصل بنا'],
        ];
        $snapshotPages = [];
        foreach ($pages as $k => [$type, $slug, $fr, $ar]) {
            $page = SitePage::create(['site_id' => $site->id, 'type' => $type, 'slug' => $slug ?: '/', 'title_fr' => $fr, 'title_ar' => $ar, 'sort_order' => $k]);
            $blocks = $type === 'home' ? [
                ['hero', ['fr' => ['eyebrow' => 'Médecine générale · Casablanca, Maârif', 'title' => 'Une médecine attentive, pour toute la famille',
                    'text' => 'Consultations, suivi des maladies chroniques et prévention, de l’enfant à la personne âgée. Prenez rendez-vous en ligne en moins d’une minute.'],
                    'ar' => ['eyebrow' => 'الطب العام · الدار البيضاء، المعاريف', 'title' => 'طب منصت، لكل أفراد العائلة',
                    'text' => 'استشارات، تتبع الأمراض المزمنة والوقاية، من الطفل إلى المسن. احجزوا موعدكم عبر الإنترنت في أقل من دقيقة.']]],
                ['infos', ['fr' => ['items' => ['Aujourd’hui', 'Téléphone', 'Adresse', 'Paiement']]]],
                ['services', ['fr' => ['title' => 'Consultations et soins', 'text' => 'Ce que le cabinet vous propose, sur rendez-vous.'], 'ar' => ['title' => 'الاستشارات والعلاجات', 'text' => 'ما تقدمه العيادة، بموعد مسبق.']]],
                ['practitioner', ['fr' => ['title' => 'Le médecin']]],
                ['booking', ['fr' => ['title' => 'Prendre rendez-vous']]],
                ['hours', ['fr' => ['title' => 'Horaires']]],
                ['posts', ['fr' => ['title' => 'Conseils santé', 'count' => 3]]],
            ] : [['text', ['fr' => ['title' => $fr]]]];
            $snapshotBlocks = [];
            foreach ($blocks as $i => [$btype, $content]) {
                SiteBlock::create(['site_page_id' => $page->id, 'type' => $btype, 'content' => $content, 'sort_order' => $i]);
                $snapshotBlocks[] = ['type' => $btype, 'content' => $content];
            }
            $snapshotPages[] = ['type' => $type, 'slug' => $slug, 'title_fr' => $fr, 'title_ar' => $ar, 'blocks' => $snapshotBlocks];
        }
        $version = SiteVersion::create(['site_id' => $site->id, 'version' => 1, 'snapshot' => ['theme' => $site->theme, 'pages' => $snapshotPages],
            'published_by' => $doctorUser->id, 'published_at' => $now->subDays(12)->utc()]);
        $site->update(['current_version_id' => $version->id, 'published_at' => $now->subDays(12)->utc()]);

        $cats = collect(['Prévention', 'Enfants', 'Saison'])->mapWithKeys(fn ($c) => [$c => PostCategory::create(['name_fr' => $c, 'slug' => \Illuminate\Support\Str::slug($c)])]);
        $articles = [
            ['Prévention', 'Ramadan et diabète : bien se préparer', 9,
                'Jeûner avec un diabète est possible pour beaucoup de patients, à condition d’en parler à son médecin quelques semaines avant et d’adapter son traitement.',
                "Chaque année, beaucoup de patients diabétiques souhaitent jeûner pendant le Ramadan. C’est souvent possible, mais cela se prépare : le rythme des repas change, et certains traitements peuvent faire chuter le sucre dans le sang pendant la journée.\n\nPrenez rendez-vous quatre à six semaines avant le début du mois. Nous faisons le point sur votre équilibre (HbA1c récente), vos traitements et vos éventuelles complications. Certains patients ne doivent pas jeûner : diabète de type 1 mal équilibré, hypoglycémies fréquentes, insuffisance rénale avancée, grossesse.\n\nPendant le jeûne, mesurez votre glycémie plus souvent, y compris en journée : cela ne rompt pas le jeûne. Rompez-le sans attendre si la glycémie descend sous 0,70 g/L ou dépasse 3 g/L, ou en cas de malaise, sueurs ou confusion.\n\nAu ftour, commencez par de l’eau et des dattes en quantité raisonnable, puis un repas équilibré. Ne sautez pas le shour : prenez-le le plus tard possible, avec des sucres lents (pain complet, légumineuses) et suffisamment d’eau.\n\nEnfin, ne modifiez jamais seul vos doses de médicaments ou d’insuline : l’horaire et la dose se décident ensemble, en consultation."],
            ['Enfants', 'Le calendrier vaccinal expliqué aux parents', 20,
                'Quels vaccins, à quel âge, et que faire en cas de retard ? Les repères essentiels du Programme national d’immunisation.',
                "Le Programme national d’immunisation protège les enfants marocains contre une dizaine de maladies graves : tuberculose, diphtérie, tétanos, coqueluche, poliomyélite, hépatite B, rougeole, rubéole, infections à pneumocoque et à rotavirus.\n\nLes premières doses se font dès la naissance (BCG, hépatite B, polio), puis à 2, 3 et 4 mois. La vaccination contre la rougeole et la rubéole se fait à 9 mois puis à 18 mois, avec des rappels à 18 mois et à 5 ans pour les autres vaccins.\n\nApportez toujours le carnet de santé : il nous permet de vérifier ce qui a été fait et de noter chaque injection.\n\nUn retard n’oblige pas à tout recommencer. On reprend simplement là où l’on s’est arrêté, en respectant les intervalles minimaux entre les doses.\n\nUne petite fièvre ou une rougeur au point d’injection sont fréquentes et sans gravité. Du paracétamol adapté au poids suffit en général. Consultez si la fièvre dépasse 39 °C ou dure plus de 48 heures."],
            ['Saison', 'Grippe ou rhume : quand consulter ?', 35,
                'La plupart des infections de l’hiver guérissent seules en une semaine. Voici les signes qui doivent vous amener à consulter.',
                "Nez qui coule, gorge irritée, petite fièvre : le rhume est une infection virale bénigne, qui guérit seule en sept à dix jours. Les antibiotiques n’ont aucun effet sur les virus et ne raccourcissent pas la maladie.\n\nLa grippe commence plus brutalement : forte fièvre, courbatures, grande fatigue, toux sèche. Elle peut être sérieuse chez les personnes de plus de 65 ans, les femmes enceintes, les malades chroniques (diabète, asthme, maladie cardiaque) et les nourrissons.\n\nPour vous soulager : reposez-vous, buvez beaucoup, lavez-vous le nez au sérum physiologique et prenez du paracétamol si besoin, sans dépasser 3 grammes par jour chez l’adulte.\n\nConsultez sans attendre en cas de difficulté à respirer, de douleur dans la poitrine, de fièvre au-delà de trois jours, de somnolence inhabituelle, ou si l’état s’aggrave après une amélioration.\n\nLe meilleur moyen de se protéger reste le vaccin contre la grippe, chaque automne, recommandé aux personnes à risque et à leur entourage."],
        ];
        foreach ($articles as [$cat, $title, $ago, $excerpt, $body]) {
            Post::create(['author_id' => $doctor->id, 'post_category_id' => $cats[$cat]->id, 'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title),
                'excerpt' => $excerpt, 'body' => $body, 'reading_minutes' => max(2, (int) ceil(str_word_count($body) / 200)),
                'status' => 'published', 'published_at' => $now->subDays($ago)->utc()]);
        }
        foreach ([['Faut-il prendre rendez-vous ?', 'Oui, de préférence. Les urgences du jour sont reçues selon les disponibilités.'],
            ['Quels moyens de paiement acceptez-vous ?', 'Espèces, carte bancaire et chèque.'],
            ['Êtes-vous conventionnée CNSS et CNOPS ?', 'Oui. Pensez à apporter votre carte et votre feuille de soins.']] as $k => [$q, $ans]) {
            Faq::create(['question_fr' => $q, 'answer_fr' => $ans, 'sort_order' => $k]);
        }
        foreach ([['Siham Rami', 'Question sur un certificat', 'Bonjour, faut-il prendre rendez-vous pour un certificat d’aptitude au sport ?', 2],
            ['Adam Naciri', 'Horaires du samedi', 'Le cabinet est-il ouvert ce samedi après-midi ?', 5],
            ['Kenza Haddad', 'Résultats d’analyses', 'Puis-je déposer mes résultats d’analyses sans rendez-vous ?', 26]] as [$n, $sub, $msg, $h]) {
            ContactMessage::create(['site_id' => $site->id, 'name' => $n, 'phone' => '06'.mt_rand(10000000, 99999999), 'subject' => $sub,
                'message' => $msg, 'status' => 'new', 'created_at' => $now->subHours($h)->utc()]);
        }
        for ($d = 60; $d >= 0; $d--) {
            $views = mt_rand(30, 70);
            $booked = mt_rand(1, 5);
            SiteAnalyticsDaily::create(['site_id' => $site->id, 'date' => $today->subDays($d)->toDateString(), 'page_views' => $views,
                'visitors' => (int) round($views * 0.68), 'booking_started' => $booked + mt_rand(1, 3), 'booking_completed' => $booked,
                'phone_clicks' => mt_rand(1, 6), 'whatsapp_clicks' => mt_rand(2, 9)]);
        }

        // ---------- Commercial ----------
        DB::table('licenses')->insert(['cabinet_id' => $cabinet->id, 'plan_id' => DB::table('plans')->where('code', 'license_solo')->value('id'),
            'purchased_on' => $today->subMonths(2)->toDateString(), 'price_paid' => 14900, 'max_practitioners' => 1, 'notes' => 'Premier cabinet pilote, Casablanca', 'created_at' => now()]);
        DB::table('service_contracts')->insert(['cabinet_id' => $cabinet->id, 'plan_id' => DB::table('plans')->where('code', 'annual_service')->value('id'),
            'starts_on' => $today->subMonths(2)->toDateString(), 'ends_on' => $today->addMonths(10)->toDateString(), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);

        DB::table('cabinets')->where('id', $cabinet->id)->update(['created_at' => $today->subMonths(2)->utc()]);
        DB::table('users')->whereIn('id', [$doctorUser->id, $secretaryUser->id])->update(['last_login_at' => $today->setTime(8, 52)->utc()]);
        $this->otherCabinets($today);
        $this->call(DemoExtrasSeeder::class);
    }

    /**
     * Autres cabinets clients (fictifs) pour le back-office et la démonstration de l'isolation :
     * un pédiatre actif à Rabat, une gynécologue à Marrakech (forfait bientôt échu, crédits bas), un cabinet en attente à Tanger.
     */
    private function otherCabinets(CarbonImmutable $today): void
    {
        $admin = User::where('email', 'admin@tabibpro.ma')->first();
        $mailer = config('mail.default');
        config(['mail.default' => 'array']); // pas d'invitations envoyées pendant le chargement
        $provisioner = app(\App\Support\CabinetProvisioner::class);

        $specs = [
            ['Cabinet de pédiatrie Dr Youssef Tahiri', 'dr-tahiri', 'Rabat', '0537683214', 'Youssef', 'Tahiri', 'm', 'pediatrics', 'Pédiatre', 'license_cabinet', 24000, 12, 850, '24 avenue de France, Agdal', 34.0013, -6.8510],
            ['Cabinet Dr Nawal Chraibi — Gynécologie', 'dr-chraibi', 'Marrakech', '0524437816', 'Nawal', 'Chraibi', 'f', 'gynecology', 'Gynécologue-obstétricienne', 'license_solo', 14900, 1, 30, '61 rue de la Liberté, Guéliz', 31.6346, -8.0107],
        ];
        $firsts = [['Ilyas', 'male'], ['Aya', 'female'], ['Adam', 'male'], ['Lina', 'female'], ['Rayan', 'male'], ['Nour', 'female'], ['Sami', 'male'], ['Yasmine', 'female'], ['Taha', 'male'], ['Hiba', 'female']];
        $women = ['Aya', 'Lina', 'Nour', 'Yasmine', 'Hiba', 'Salma', 'Kawtar', 'Meryem', 'Ghita', 'Soukaina'];
        $lasts = ['Bouzidi', 'El Ouafi', 'Zahraoui', 'Benmoussa', 'Lamrani', 'Kabbaj', 'Sbai', 'Ait Lahcen', 'Filali', 'Rifai'];

        foreach ($specs as $n => [$name, $slug, $city, $phone, $first, $last, $sex, $spec, $job, $plan, $price, $months, $credits, $address, $lat, $lng]) {
            $cityId = City::where('name_fr', $city)->value('id');
            $cabinet = $provisioner->create(['name' => $name, 'slug' => $slug, 'city_id' => $cityId, 'phone' => $phone,
                'owner_email' => "$slug@demo.tabibpro.ma", 'license_plan' => $plan, 'price_paid' => $price, 'contract_months' => $months,
                'credits' => $credits, 'notes' => 'Cabinet de démonstration'], $admin);
            $cabinet->update(['address' => $address, 'latitude' => $lat, 'longitude' => $lng, 'whatsapp_phone' => '06'.mt_rand(10000000, 99999999)]);
            DB::table('cabinets')->where('id', $cabinet->id)->update(['created_at' => $today->subMonths(3 - $n)->utc()]);
            if ($months === 1) { // forfait qui arrive à échéance : alerte dans le back-office et chez le titulaire
                DB::table('service_contracts')->where('cabinet_id', $cabinet->id)->update(['starts_on' => $today->subMonths(11)->subDays(10)->toDateString(), 'ends_on' => $today->addDays(19)->toDateString()]);
            }

            app(CurrentCabinet::class)->set($cabinet);
            $user = User::create(['first_name' => $first, 'last_name' => $last, 'email' => "$slug@demo.tabibpro.ma", 'password' => 'password',
                'email_verified_at' => now(), 'last_login_at' => $today->subDays($n)->setTime(8, 40)->utc()]);
            CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $user->id, 'job_title' => $job, 'is_owner' => true, 'status' => 'active', 'joined_at' => now()]);
            $user->assignRole(['owner', 'practitioner']);
            DB::table('invitations')->where('cabinet_id', $cabinet->id)->update(['accepted_at' => now()]);
            $doc = Practitioner::create(['user_id' => $user->id, 'specialty_id' => Specialty::where('code', $spec)->value('id'), 'title' => 'Dr',
                'first_name' => $first, 'last_name' => $last, 'agenda_color' => '#2F7FB8', 'default_fee' => $spec === 'pediatrics' ? 250 : 350]);
            PractitionerProfile::create(['practitioner_id' => $doc->id, 'languages' => ['Arabe', 'Darija', 'Français'],
                'bio_fr' => $spec === 'pediatrics'
                    ? 'Pédiatre à Agdal, je suis les enfants de la naissance à l’adolescence : suivi de croissance, vaccinations, asthme et allergies de l’enfant.'
                    : 'Gynécologue-obstétricienne à Guéliz, j’accompagne les femmes à chaque étape : suivi de grossesse, contraception, ménopause et dépistage.']);
            foreach (range(1, 5) as $d) {
                Schedule::create(['practitioner_id' => $doc->id, 'weekday' => $d, 'start_time' => '09:00', 'end_time' => '13:00']);
                Schedule::create(['practitioner_id' => $doc->id, 'weekday' => $d, 'start_time' => '15:00', 'end_time' => '18:30']);
            }
            OnlineBookingSetting::create(['practitioner_id' => $doc->id, 'is_enabled' => true, 'requires_confirmation' => true]);
            $type = AppointmentType::where('cabinet_id', $cabinet->id)->first();

            $patients = collect(range(0, 9))->map(fn ($i) => Patient::create(['file_number' => sprintf('P%05d', $i + 1),
                'first_name' => $spec === 'gynecology' ? $women[$i] : $firsts[($i + $n) % 10][0], 'last_name' => $lasts[($i * 3 + $n) % 10], 'sex' => $spec === 'gynecology' ? 'female' : $firsts[($i + $n) % 10][1],
                'birth_date' => $today->subYears($spec === 'pediatrics' ? mt_rand(1, 14) : mt_rand(22, 55))->subDays(mt_rand(0, 360))->toDateString(),
                'phone' => '06'.mt_rand(10000000, 99999999), 'city_id' => $cityId, 'preferred_locale' => $i % 3 ? 'fr' : 'ar', 'source' => $i % 4 ? 'desk' : 'online']));
            for ($d = -30; $d <= 10; $d++) {
                $day = $today->addDays($d);
                if ($day->isWeekend()) {
                    continue;
                }
                foreach (array_slice(['09:00', '09:30', '10:00', '11:00', '15:00', '16:00', '17:00'], 0, mt_rand(3, 6)) as $hm) {
                    $start = $day->setTimeFromTimeString($hm);
                    Appointment::create(['practitioner_id' => $doc->id, 'patient_id' => $patients->random()->id, 'appointment_type_id' => $type->id,
                        'starts_at' => $start->utc(), 'ends_at' => $start->addMinutes(20)->utc(), 'source' => mt_rand(0, 2) ? 'desk' : 'online',
                        'status' => $d < 0 ? (mt_rand(1, 10) > 1 ? 'done' : 'no_show') : 'confirmed']);
                }
            }

            $site = Site::where('cabinet_id', $cabinet->id)->first();
            $v = SiteVersion::create(['site_id' => $site->id, 'version' => 1, 'snapshot' => ['theme' => $site->theme, 'pages' => []],
                'published_by' => $user->id, 'published_at' => $today->subMonths(2)->utc()]);
            $site->update(['status' => 'published', 'current_version_id' => $v->id, 'published_at' => $today->subMonths(2)->utc(),
                'theme' => ['primary' => $spec === 'pediatrics' ? '#2F7FB8' : '#8A4F7D']]);
        }

        // Cabinet vendu dont le médecin n'a pas encore activé son compte.
        $provisioner->create(['name' => 'Cabinet Dr Mehdi Benali — Cardiologie', 'slug' => 'dr-benali', 'city_id' => City::where('name_fr', 'Tanger')->value('id'),
            'phone' => '0539942651', 'owner_email' => 'dr-benali@demo.tabibpro.ma', 'license_plan' => 'license_solo', 'price_paid' => 14900,
            'contract_months' => 12, 'credits' => 200, 'notes' => 'Signé au salon de Tanger'], $admin);

        config(['mail.default' => $mailer]);
        app(CurrentCabinet::class)->set(Cabinet::where('slug', 'dr-bennani')->first());
    }
}
