<?php

namespace Database\Seeders;

use App\Models\Act;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Cabinet;
use App\Models\CabinetSetting;
use App\Models\CabinetUser;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\OnlineBookingSetting;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Practitioner;
use App\Models\PractitionerProfile;
use App\Models\PrescriptionTemplate;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\User;
use App\Support\CurrentCabinet;
use App\Support\EncryptedFile;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Suite de DemoSeeder : pièces jointes, signature, cachet, modèles, cabinet à deux médecins, comptable de deux cabinets. Tout est fictif. */
class DemoExtrasSeeder extends Seeder
{
    private const TZ = 'Africa/Casablanca';

    public function run(): void
    {
        $today = CarbonImmutable::now(self::TZ)->startOfDay();
        $this->bennani($today);
        $this->tahiri($today);
        $this->accountant($today);
        app(CurrentCabinet::class)->set(Cabinet::where('slug', 'dr-bennani')->first());
    }

    private function bennani(CarbonImmutable $today): void
    {
        $cabinet = Cabinet::where('slug', 'dr-bennani')->firstOrFail();
        app(CurrentCabinet::class)->set($cabinet);
        $doctor = Practitioner::firstOrFail();
        $secretary = User::where('email', 'secretariat@demo.tabibpro.ma')->value('id');

        $cabinet->update(['logo_path' => $this->store($cabinet, 'logo', $this->logo())]);
        $doctor->update(['signature_path' => $this->store($cabinet, $doctor->ulid.'-signature', $this->signature()),
            'stamp_path' => $this->store($cabinet, $doctor->ulid.'-stamp', $this->stamp(['Dr Salma BENNANI', 'Médecin généraliste', '12 rue Ibnou Mounir, Maârif', 'Tél. 05 22 25 47 18']))]);
        $settings = CabinetSetting::find($cabinet->id);
        $settings->update(['prescription_layout' => ['header' => 'Médecine générale · Diabétologie pratique', 'footer' => '12 rue Ibnou Mounir, Maârif, Casablanca · 05 22 25 47 18 · dr-bennani.tabibpro.ma'],
            'settings' => ['cndp_number' => 'A-GC-000/2026 (exemple)'] + ($settings->settings ?? [])]);

        $youssef = Patient::where('last_name', 'El Amrani')->firstOrFail();
        $nadia = Patient::where('last_name', 'Chraibi')->firstOrFail();
        $youssef->update(['profession' => 'Enseignant', 'address' => '8 rue Abou Ishaq Al Marouni, Maârif', 'cin' => 'BK314207', 'cin_hash' => Patient::hashCin('BK314207'),
            'emergency_contact_name' => 'Samira El Amrani (épouse)', 'emergency_contact_phone' => '0661309274']);
        $this->file($youssef, 'lab_result', 'Bilan sanguin — HbA1c et fonction rénale', $today->subDays(24), $this->lab($youssef, $today->subDays(24), [
            ['Glycémie à jeun', '1,32 g/L', '0,70 – 1,10', true], ['HbA1c', '7,2 %', '4,0 – 6,0', true], ['Créatinine', '9,1 mg/L', '7,0 – 12,0', false],
            ['Cholestérol total', '1,94 g/L', '< 2,00', false], ['LDL-cholestérol', '1,12 g/L', '< 1,30', false]]), 'application/pdf', $secretary);
        $this->file($youssef, 'letter', 'Compte rendu du fond d’œil', $today->subMonths(3), Pdf::setOption(['isFontSubsettingEnabled' => true])->loadHTML($this->html('Centre d’ophtalmologie Anfa (exemple)',
            '<p>Casablanca, le '.$today->subMonths(3)->format('d/m/Y').'</p><p>Chère consœur,</p><p>J’ai examiné votre patient M. Youssef El Amrani pour un fond d’œil de surveillance de son diabète.</p><p>Acuité visuelle 10/10 aux deux yeux après correction. Fond d’œil : pas de rétinopathie diabétique. Tonus oculaire normal.</p><p>Je propose un contrôle dans un an.</p><p>Confraternellement.</p>'))->output(), 'application/pdf', $secretary);
        $this->file($nadia, 'imaging', 'ECG de repos', $today->subDays(40), $this->ecg(), 'image/png', $doctor->user_id);
        $this->file($nadia, 'lab_result', 'Ionogramme sanguin', $today->subDays(41), $this->lab($nadia, $today->subDays(41), [
            ['Sodium', '140 mmol/L', '136 – 145', false], ['Potassium', '4,2 mmol/L', '3,5 – 5,1', false], ['Créatinine', '8,0 mg/L', '6,0 – 11,0', false]]), 'application/pdf', $secretary);

        PrescriptionTemplate::create(['practitioner_id' => $doctor->id, 'name' => 'Gastro-entérite', 'items' => [
            ['drug_label' => 'Smecta 3 g', 'dosage' => '1 sachet 3 fois par jour', 'duration_days' => 3, 'quantity' => '1 boîte'],
            ['drug_label' => 'Spasfon 80 mg', 'dosage' => '2 comprimés en cas de douleur, jusqu’à 3 fois par jour', 'duration_days' => 3, 'quantity' => '1 boîte']]]);
        PrescriptionTemplate::create(['practitioner_id' => $doctor->id, 'name' => 'HTA — renouvellement', 'items' => [
            ['drug_label' => 'Amlor 5 mg', 'dosage' => '1 comprimé le matin', 'duration_days' => 90, 'quantity' => '3 boîtes', 'instructions' => 'Tension à domicile 3 jours avant le contrôle']]]);

        // Demandes en ligne : numéro vérifié par code, sauf une (patient sans WhatsApp, à rappeler).
        DB::table('appointments')->where('cabinet_id', $cabinet->id)->where('source', 'online')->update(['phone_verified' => \App\Messaging\Messenger::automatic() ? true : null]);
        $first = Appointment::where('source', 'online')->where('status', 'pending')->where('starts_at', '>', now())->orderBy('starts_at')->skip(1)->first();
        $first?->update(['phone_verified' => \App\Messaging\Messenger::automatic() ? false : null, 'patient_message' => 'Je n’ai pas WhatsApp, merci de m’appeler.']);

        foreach ([['view', 'Patient', $youssef->id, $doctor->user_id, 35], ['update', 'Patient', $youssef->id, $secretary, 90], ['view', 'Patient', $nadia->id, $doctor->user_id, 20]] as [$action, $subject, $id, $user, $ago]) {
            DB::table('audit_logs')->insert(['cabinet_id' => $cabinet->id, 'user_id' => $user, 'action' => $action, 'subject_type' => $subject, 'subject_id' => $id, 'patient_id' => $id,
                'ip_address' => '196.12.224.18', 'created_at' => now()->subMinutes($ago)]);
        }
    }

    /** Deux pédiatres dans le même cabinet : agenda par praticien. */
    private function tahiri(CarbonImmutable $today): void
    {
        $cabinet = Cabinet::where('slug', 'dr-tahiri')->firstOrFail();
        app(CurrentCabinet::class)->set($cabinet);
        $user = User::create(['first_name' => 'Kenza', 'last_name' => 'Alami', 'email' => 'dr-alami@demo.tabibpro.ma', 'password' => 'password', 'email_verified_at' => now(), 'last_login_at' => $today->setTime(8, 47)->utc()]);
        CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $user->id, 'job_title' => 'Pédiatre associée', 'status' => 'active', 'joined_at' => now()]);
        $user->assignRole('practitioner');
        $doc = Practitioner::create(['user_id' => $user->id, 'specialty_id' => Specialty::where('code', 'pediatrics')->value('id'), 'title' => 'Dr', 'first_name' => 'Kenza', 'last_name' => 'Alami', 'agenda_color' => '#E9925E', 'default_fee' => 250]);
        PractitionerProfile::create(['practitioner_id' => $doc->id, 'languages' => ['Arabe', 'Darija', 'Français'],
            'bio_fr' => 'Pédiatre, je reçois les nourrissons et les enfants, avec une attention particulière à l’allaitement, au sommeil et au développement des premières années.']);
        OnlineBookingSetting::create(['practitioner_id' => $doc->id, 'is_enabled' => true, 'requires_confirmation' => true]);
        foreach (range(1, 5) as $d) {
            Schedule::create(['practitioner_id' => $doc->id, 'weekday' => $d, 'start_time' => '09:00', 'end_time' => '13:00']);
            Schedule::create(['practitioner_id' => $doc->id, 'weekday' => $d, 'start_time' => '14:30', 'end_time' => '17:30']);
        }
        $type = AppointmentType::firstOrFail();
        $patients = Patient::all();
        for ($d = -14; $d <= 10; $d++) {
            $day = $today->addDays($d);
            if ($day->isWeekend()) {
                continue;
            }
            foreach (['09:00', '09:40', '10:20', '11:00', '15:00', '15:40'] as $k => $hm) {
                if (($k + $d + 20) % 3 === 0) {
                    continue;
                }
                $start = $day->setTimeFromTimeString($hm);
                Appointment::create(['practitioner_id' => $doc->id, 'patient_id' => $patients[($k * 3 + $d + 20) % $patients->count()]->id, 'appointment_type_id' => $type->id,
                    'starts_at' => $start->utc(), 'ends_at' => $start->addMinutes(20)->utc(), 'source' => 'desk', 'status' => $d < 0 ? 'done' : 'confirmed']);
            }
        }
    }

    /** Comptable externe, membre de deux cabinets : changement de cabinet et rôle « facturation seule ». */
    private function accountant(CarbonImmutable $today): void
    {
        $user = User::create(['first_name' => 'Hicham', 'last_name' => 'Filali', 'email' => 'comptable@demo.tabibpro.ma', 'password' => 'password', 'email_verified_at' => now()]);
        foreach (['dr-tahiri', 'dr-chraibi'] as $slug) {
            $cabinet = Cabinet::where('slug', $slug)->firstOrFail();
            app(CurrentCabinet::class)->set($cabinet);
            CabinetUser::create(['cabinet_id' => $cabinet->id, 'user_id' => $user->id, 'job_title' => 'Comptable', 'status' => 'active', 'joined_at' => now()]);
            $user->unsetRelation('roles')->assignRole('accountant');
            $fee = $slug === 'dr-tahiri' ? 250 : 350;
            foreach ([['C', 'Consultation', $fee], ['CS', 'Consultation de contrôle', 200], $slug === 'dr-tahiri' ? ['VAC', 'Acte de vaccination', 100] : ['ECHO', 'Échographie obstétricale', 400], ['CERT', 'Certificat médical', 150]] as [$code, $label, $price]) {
                Act::firstOrCreate(['code' => $code], ['name' => $label, 'price' => $price]);
            }
            $n = 1;
            foreach (Appointment::with('practitioner')->where('status', 'done')->orderBy('starts_at')->get() as $a) {
                $start = CarbonImmutable::parse($a->starts_at);
                $price = (float) ($a->practitioner->default_fee ?? 250);
                $paid = $n % 9 !== 0;
                $i = Invoice::create(['number' => sprintf('F-%s-%05d', $start->format('Y'), $n++), 'patient_id' => $a->patient_id, 'practitioner_id' => $a->practitioner_id, 'appointment_id' => $a->id,
                    'issued_on' => $start->toDateString(), 'subtotal' => $price, 'discount_amount' => 0, 'total' => $price, 'amount_paid' => $paid ? $price : 0, 'status' => $paid ? 'paid' : 'issued']);
                InvoiceItem::create(['invoice_id' => $i->id, 'label' => 'Consultation', 'quantity' => 1, 'unit_price' => $price, 'total' => $price]);
                if ($paid) {
                    Payment::create(['invoice_id' => $i->id, 'amount' => $price, 'method' => ['cash', 'card', 'cash', 'cheque'][$n % 4], 'paid_at' => $start->addMinutes(25), 'received_by' => CabinetUser::where('cabinet_id', $cabinet->id)->where('is_owner', true)->value('user_id')]);
                }
            }
            CabinetSetting::where('cabinet_id', $cabinet->id)->update(['invoice_next_number' => $n]);
        }
    }

    // ---------- Fichiers fabriqués pour la démonstration ----------

    private function store(Cabinet $cabinet, string $name, string $png): string
    {
        $path = "cabinets/{$cabinet->id}/marque/$name-demo.bin";
        EncryptedFile::put('local', $path, $png);

        return $path;
    }

    private function file(Patient $p, string $type, string $title, CarbonImmutable $date, string $contents, string $mime, ?int $by): void
    {
        $path = "cabinets/{$p->cabinet_id}/patients/{$p->ulid}/".Str::ulid().'.bin';
        EncryptedFile::put('local', $path, $contents);
        Document::create(['patient_id' => $p->id, 'type' => $type, 'title' => $title, 'document_date' => $date->toDateString(), 'disk' => 'local', 'path' => $path, 'mime_type' => $mime,
            'size_bytes' => strlen($contents), 'checksum' => hash('sha256', $contents), 'uploaded_by' => $by, 'created_at' => $date->addDay()->setTime(10, 12)->utc()]);
    }

    private function html(string $title, string $body): string
    {
        return '<style>body{font-family:DejaVu Sans;font-size:11pt;color:#222}h1{font-size:15pt;color:#2F5D8A;border-bottom:2px solid #2F5D8A;padding-bottom:6px}table{width:100%;border-collapse:collapse}td,th{padding:7px;border-bottom:1px solid #ddd;text-align:left}small{color:#777}</style>'
            ."<h1>$title</h1>$body<p style=\"margin-top:40px\"><small>Document fictif, créé pour la démonstration.</small></p>";
    }

    private function lab(Patient $p, CarbonImmutable $date, array $rows): string
    {
        $tr = implode('', array_map(fn ($r) => "<tr><td>$r[0]</td><td style=\"font-weight:bold;".($r[3] ? 'color:#B4442A' : '')."\">$r[1]</td><td><small>$r[2]</small></td></tr>", $rows));

        return Pdf::setOption(['isFontSubsettingEnabled' => true])->loadHTML($this->html('Laboratoire d’analyses Maârif (exemple)', "<p>Patient : <b>{$p->first_name} {$p->last_name}</b><br>Prélèvement du {$date->format('d/m/Y')}, prescrit par Dr Salma Bennani</p><table><tr><th>Analyse</th><th>Résultat</th><th>Valeurs usuelles</th></tr>$tr</table>"))->output();
    }

    /** Image transparente vide. */
    private function canvas(int $w, int $h): \GdImage
    {
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, false);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 255, 255, 255, 127));
        imagesavealpha($im, true);
        imagealphablending($im, true);
        imageantialias($im, true);

        return $im;
    }

    private function png(\GdImage $im): string
    {
        ob_start();
        imagepng($im);

        return ob_get_clean();
    }

    private function font(string $style = 'Bold'): string
    {
        return base_path("vendor/dompdf/dompdf/lib/fonts/DejaVuSans-$style.ttf");
    }

    private function logo(): string
    {
        $im = $this->canvas(400, 400);
        $green = imagecolorallocate($im, 30, 111, 101);
        imagefilledellipse($im, 200, 200, 390, 390, $green);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledrectangle($im, 170, 85, 230, 315, $white);
        imagefilledrectangle($im, 85, 170, 315, 230, $white);
        imagefilledellipse($im, 200, 200, 76, 76, imagecolorallocate($im, 233, 146, 94));

        return $this->png($im);
    }

    private function signature(): string
    {
        $im = $this->canvas(600, 260);
        $ink = imagecolorallocate($im, 24, 44, 110);
        // Paraphe : une boucle d'attaque, une ondulation qui s'aplatit, puis un trait de soulignement.
        $pts = [];
        for ($t = 0; $t <= 1; $t += 0.002) {
            $pts[] = [70 + 430 * $t + 38 * sin($t * 34), 130 - (95 * (1 - $t) ** 1.4) * sin($t * 34 + 1.1) - 8 * $t];
        }
        for ($t = 0; $t <= 1; $t += 0.01) {
            $pts2[] = [500 - 400 * $t, 205 - 45 * $t * (1 - $t) * 2 + 10 * $t];
        }
        foreach ([$pts, $pts2] as $line) {
            for ($i = 1; $i < count($line); $i++) {
                imagefilledellipse($im, (int) $line[$i][0], (int) $line[$i][1], 6, 6, $ink);
            }
        }

        return $this->png($im);
    }

    private function stamp(array $lines): string
    {
        $im = $this->canvas(620, 260);
        $blue = imagecolorallocate($im, 42, 82, 160);
        imagesetthickness($im, 6);
        imagerectangle($im, 8, 8, 611, 251, $blue);
        foreach ($lines as $k => $text) {
            $size = $k === 0 ? 30 : 20;
            $box = imagettfbbox($size, 0, $this->font(), $text);
            imagettftext($im, $size, 0, (int) ((620 - $box[2]) / 2), 68 + $k * 52, $blue, $this->font(), $text);
        }

        return $this->png($im);
    }

    private function ecg(): string
    {
        $im = imagecreatetruecolor(1400, 620);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 248, 246));
        imageantialias($im, true);
        for ($x = 0; $x < 1400; $x += 10) {
            imageline($im, $x, 0, $x, 620, $c = imagecolorallocate($im, 248, $x % 50 ? 226 : 190, $x % 50 ? 220 : 180));
        }
        for ($y = 0; $y < 620; $y += 10) {
            imageline($im, 0, $y, 1400, $y, imagecolorallocate($im, 248, $y % 50 ? 226 : 190, $y % 50 ? 220 : 180));
        }
        $black = imagecolorallocate($im, 25, 25, 35);
        imagettftext($im, 16, 0, 20, 34, $black, $this->font(), 'ECG de repos · 25 mm/s · 10 mm/mV · FC 72/min · Tracé fictif (démonstration)');
        $g = fn ($t, $c, $w, $a) => $a * exp(-(($t - $c) ** 2) / (2 * $w ** 2));
        foreach ([['DI', 140, .7], ['DII', 290, 1], ['V2', 440, .9], ['V5', 570, 1.1]] as [$name, $base, $k]) {
            imagettftext($im, 14, 0, 14, $base - 62, $black, $this->font(), $name);
            $prev = null;
            for ($x = 0; $x < 1400; $x++) {
                $t = fmod($x / 208, 1); // un battement toutes les 0,83 s
                $v = $k * ($g($t, .18, .025, 9) - $g($t, .29, .008, 8) + $g($t, .31, .009, 72) - $g($t, .335, .009, 17) + $g($t, .56, .045, 17));
                $y = (int) round($base - $v);
                if ($prev !== null) {
                    imageline($im, $x - 1, $prev, $x, $y, $black);
                    imageline($im, $x - 1, $prev + 1, $x, $y + 1, $black);
                }
                $prev = $y;
            }
        }

        return $this->png($im);
    }
}
