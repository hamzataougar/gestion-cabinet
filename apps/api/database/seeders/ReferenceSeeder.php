<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Référentiels communs : régions, villes principales, spécialités, assureurs, modèles de site, offres. */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->templates();
        $regions = [
            1 => ['Tanger-Tétouan-Al Hoceïma', 'طنجة تطوان الحسيمة'],
            2 => ['L’Oriental', 'الشرق'],
            3 => ['Fès-Meknès', 'فاس مكناس'],
            4 => ['Rabat-Salé-Kénitra', 'الرباط سلا القنيطرة'],
            5 => ['Béni Mellal-Khénifra', 'بني ملال خنيفرة'],
            6 => ['Casablanca-Settat', 'الدار البيضاء سطات'],
            7 => ['Marrakech-Safi', 'مراكش آسفي'],
            8 => ['Drâa-Tafilalet', 'درعة تافيلالت'],
            9 => ['Souss-Massa', 'سوس ماسة'],
            10 => ['Guelmim-Oued Noun', 'كلميم واد نون'],
            11 => ['Laâyoune-Sakia El Hamra', 'العيون الساقية الحمراء'],
            12 => ['Dakhla-Oued Ed-Dahab', 'الداخلة وادي الذهب'],
        ];
        foreach ($regions as $id => [$fr, $ar]) {
            DB::table('regions')->updateOrInsert(['id' => $id], ['name_fr' => $fr, 'name_ar' => $ar]);
        }

        // Villes principales. La liste complète (communes) sera importée plus tard depuis une source officielle.
        $cities = [
            ['Tanger', 'طنجة', 1], ['Tétouan', 'تطوان', 1], ['Al Hoceïma', 'الحسيمة', 1], ['Larache', 'العرائش', 1],
            ['Ksar El Kébir', 'القصر الكبير', 1], ['Chefchaouen', 'شفشاون', 1],
            ['Oujda', 'وجدة', 2], ['Nador', 'الناظور', 2], ['Berkane', 'بركان', 2], ['Taourirt', 'تاوريرت', 2],
            ['Fès', 'فاس', 3], ['Meknès', 'مكناس', 3], ['Taza', 'تازة', 3], ['Ifrane', 'إفران', 3], ['Sefrou', 'صفرو', 3],
            ['Rabat', 'الرباط', 4], ['Salé', 'سلا', 4], ['Kénitra', 'القنيطرة', 4], ['Témara', 'تمارة', 4],
            ['Khémisset', 'الخميسات', 4], ['Sidi Kacem', 'سيدي قاسم', 4],
            ['Béni Mellal', 'بني ملال', 5], ['Khouribga', 'خريبكة', 5], ['Khénifra', 'خنيفرة', 5], ['Fquih Ben Salah', 'الفقيه بن صالح', 5],
            ['Casablanca', 'الدار البيضاء', 6], ['Mohammédia', 'المحمدية', 6], ['El Jadida', 'الجديدة', 6], ['Settat', 'سطات', 6],
            ['Berrechid', 'برشيد', 6], ['Benslimane', 'بنسليمان', 6],
            ['Marrakech', 'مراكش', 7], ['Safi', 'آسفي', 7], ['Essaouira', 'الصويرة', 7], ['El Kelâa des Sraghna', 'قلعة السراغنة', 7],
            ['Errachidia', 'الرشيدية', 8], ['Ouarzazate', 'ورزازات', 8], ['Midelt', 'ميدلت', 8], ['Tinghir', 'تنغير', 8],
            ['Agadir', 'أكادير', 9], ['Inezgane', 'إنزكان', 9], ['Taroudant', 'تارودانت', 9], ['Tiznit', 'تزنيت', 9],
            ['Guelmim', 'كلميم', 10], ['Tan-Tan', 'طانطان', 10],
            ['Laâyoune', 'العيون', 11], ['Boujdour', 'بوجدور', 11],
            ['Dakhla', 'الداخلة', 12],
        ];
        foreach ($cities as [$fr, $ar, $region]) {
            DB::table('cities')->updateOrInsert(['name_fr' => $fr], ['name_ar' => $ar, 'region_id' => $region]);
        }

        $specialties = [
            ['general_medicine', 'Médecine générale', 'الطب العام'],
            ['pediatrics', 'Pédiatrie', 'طب الأطفال'],
            ['gynecology', 'Gynécologie-obstétrique', 'أمراض النساء والتوليد'],
            ['cardiology', 'Cardiologie', 'أمراض القلب'],
            ['dermatology', 'Dermatologie', 'الأمراض الجلدية'],
            ['dentistry', 'Médecine dentaire', 'طب الأسنان'],
            ['orthodontics', 'Orthodontie', 'تقويم الأسنان'],
            ['ophthalmology', 'Ophtalmologie', 'طب العيون'],
            ['ent', 'ORL', 'أمراض الأنف والأذن والحنجرة'],
            ['endocrinology', 'Endocrinologie', 'الغدد الصماء'],
            ['gastroenterology', 'Gastro-entérologie', 'أمراض الجهاز الهضمي'],
            ['rheumatology', 'Rhumatologie', 'أمراض الروماتيزم'],
            ['psychiatry', 'Psychiatrie', 'الطب النفسي'],
            ['physiotherapy', 'Kinésithérapie', 'الترويض الطبي'],
            ['radiology', 'Radiologie', 'الأشعة'],
            ['urology', 'Urologie', 'المسالك البولية'],
            ['pulmonology', 'Pneumologie', 'أمراض الرئة'],
            ['neurology', 'Neurologie', 'طب الأعصاب'],
        ];
        foreach ($specialties as [$code, $fr, $ar]) {
            DB::table('specialties')->updateOrInsert(['code' => $code], ['name_fr' => $fr, 'name_ar' => $ar]);
        }

        $insurers = [
            ['CNSS', 'CNSS', 'amo_public'],
            ['CNOPS', 'CNOPS', 'amo_public'],
            ['FAR', 'Mutuelle des Forces Armées Royales', 'mutuelle'],
            ['PRIVATE', 'Assurance privée', 'assurance_privee'],
        ];
        foreach ($insurers as [$code, $name, $kind]) {
            DB::table('insurers')->updateOrInsert(['code' => $code], ['name' => $name, 'kind' => $kind, 'is_active' => true]);
        }

        $templates = [
            ['serenite', 'Sérénité', true, ['primary' => '#1E6F65', 'background' => '#F5F9F7', 'ink' => '#12302C', 'heading_font' => 'Fraunces', 'body_font' => 'Inter']],
            ['sourire', 'Sourire', false, ['primary' => '#2F7FB8', 'background' => '#F6FAFD', 'ink' => '#13283A']],
            ['famille', 'Famille', false, ['primary' => '#C2683A', 'background' => '#FBF6F1', 'ink' => '#3A2418']],
            ['prestige', 'Prestige', false, ['primary' => '#C9A45C', 'background' => '#14181F', 'ink' => '#F4F1EA']],
        ];
        foreach ($templates as [$code, $name, $active, $theme]) {
            DB::table('site_templates')->updateOrInsert(['code' => $code], [
                'name' => $name, 'is_active' => $active,
                'default_theme' => json_encode($theme), 'default_pages' => json_encode(['home', 'about', 'services', 'blog_index', 'contact']),
            ]);
        }

        // Offres commerciales : les prix réels restent à fixer (0 = à définir).
        $plans = [
            ['license_solo', 'Licence Solo', 'license', null, null, ['max_practitioners' => 1]],
            ['license_cabinet', 'Licence Cabinet', 'license', null, null, ['max_practitioners' => 5]],
            ['annual_service', 'Forfait annuel', 'annual_service', 12, null, null],
            ['monthly_subscription', 'Abonnement mensuel', 'monthly_subscription', 1, null, null],
            ['credits_500', 'Pack 500 messages', 'credit_pack', null, 500, null],
            ['credits_2000', 'Pack 2000 messages', 'credit_pack', null, 2000, null],
            ['custom_domain', 'Option domaine personnel', 'option', 12, null, null],
        ];
        foreach ($plans as [$code, $name, $type, $months, $credits, $limits]) {
            DB::table('plans')->updateOrInsert(['code' => $code], [
                'name' => $name, 'type' => $type, 'price' => 0, 'period_months' => $months,
                'credits' => $credits, 'limits' => $limits ? json_encode($limits) : null, 'is_active' => true,
            ]);
        }
    }

    /**
     * Modèles communs à tous les cabinets (cabinet_id null). Messages : aucun contenu médical,
     * seulement {{1}} prénom, {{2}} date ou cabinet, {{3}} cabinet ou lien. Doivent être approuvés par Meta sous le même nom.
     */
    private function templates(): void
    {
        $messages = [
            ['appointment_reminder', 'fr', 'appointment_reminder_fr', 'Bonjour {{1}}, rappel de votre rendez-vous le {{2}} au {{3}}. Répondez 1 pour confirmer, 2 pour annuler.'],
            ['appointment_reminder', 'ar', 'appointment_reminder_ar', 'مرحبا {{1}}، نذكركم بموعدكم يوم {{2}} في {{3}}. أرسلوا 1 للتأكيد أو 2 للإلغاء.'],
            ['prescription_ready', 'fr', 'prescription_ready_fr', 'Bonjour {{1}}, votre ordonnance du {{2}} est disponible ici : {{3}} (lien personnel, valable 7 jours).'],
            ['prescription_ready', 'ar', 'prescription_ready_ar', 'مرحبا {{1}}، وصفتكم من {{2}} متاحة هنا: {{3}} (رابط شخصي صالح لمدة 7 أيام).'],
            ['phone_verification', 'fr', 'phone_verification', '{{1}} est votre code de confirmation. Ne le communiquez à personne.'],
            ['phone_verification', 'ar', 'phone_verification', '{{1}} هو رمز التأكيد الخاص بكم. لا تشاركوه مع أحد.'],
        ];
        foreach ($messages as [$key, $locale, $provider, $body]) {
            DB::table('message_templates')->updateOrInsert(['cabinet_id' => null, 'template_key' => $key, 'channel' => 'whatsapp', 'locale' => $locale],
                ['body' => $body, 'provider_template_name' => $provider]);
        }
        foreach ([['certificate', 'Certificat médical', 'Je soussigné(e), {{praticien.nom}}, certifie avoir examiné ce jour {{patient.nom}}, né(e) le {{patient.date_naissance}}, et que son état de santé {{texte}}.'],
            ['sick_leave', 'Arrêt de travail', 'Je soussigné(e), {{praticien.nom}}, prescris un arrêt de travail de {{jours}} jours à {{patient.nom}}, du {{date_debut}} au {{date_fin}} inclus.'],
            ['referral_letter', 'Lettre d’orientation', 'Cher confrère, je vous adresse {{patient.nom}} pour {{motif}}. {{texte}} Confraternellement.'],
            ['imaging_request', 'Radio, écho, scanner', "Merci de réaliser pour {{patient.nom}}, né(e) le {{patient.date_naissance}} :\n\n{{examens}}\n\nRenseignements cliniques : {{motif}}"],
            ['lab_request', 'Analyses', "Merci de réaliser pour {{patient.nom}}, né(e) le {{patient.date_naissance}} :\n\n{{examens}}\n\nRenseignements cliniques : {{motif}}"]] as [$type, $name, $body]) {
            DB::table('document_templates')->updateOrInsert(['cabinet_id' => null, 'type' => $type, 'locale' => 'fr'], ['name' => $name, 'body' => $body]);
        }
    }
}
