<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Import du référentiel des médicaments (format CNOPS : CODE, NOM, DCI1, DOSAGE1, UNITE_DOSAGE1, FORME, PRESENTATION, PPV, …, TAUX_REMBOURSEMENT).
 * Relançable : mise à jour par code officiel, sans doublon. Les médicaments ajoutés à la main par les cabinets ne sont pas touchés.
 * Source par défaut : « Référentiel des médicaments » CNOPS publié sur data.gov.ma (prix de 2014, indicatifs).
 */
class ImportDrugs extends Command
{
    protected $signature = 'drugs:import {file? : Fichier CSV (défaut : database/data/medicaments-cnops-2014.csv)}
        {--source=cnops-2014 : Version de la source, enregistrée sur chaque ligne}
        {--deactivate-missing : Désactive les médicaments de la même source absents du fichier}';

    protected $description = 'Importe ou met à jour le référentiel des médicaments';

    public function handle(): int
    {
        $file = $this->argument('file') ?? database_path('data/medicaments-cnops-2014.csv');
        if (! is_readable($file) || ! ($fh = fopen($file, 'r'))) {
            $this->error("Fichier introuvable : $file");

            return self::FAILURE;
        }
        $head = array_map(fn ($h) => strtoupper(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h))), fgetcsv($fh, escape: '\\'));
        foreach (['CODE', 'NOM'] as $required) {
            if (! in_array($required, $head, true)) {
                $this->error("Colonne manquante : $required");

                return self::FAILURE;
            }
        }

        $source = (string) $this->option('source');
        $seen = [];
        $batch = [];
        $count = 0;
        while (($row = fgetcsv($fh, escape: '\\')) !== false) {
            $r = array_combine($head, array_pad(array_slice($row, 0, count($head)), count($head), ''));
            $code = trim($r['CODE']);
            $name = $this->clean($r['NOM']);
            if ($code === '' || $name === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            // « 500 / 150 » + « MG / MG » → « 500 MG / 150 MG »
            $values = array_map('trim', explode('/', $r['DOSAGE1'] ?? ''));
            $units = array_map('trim', explode('/', $r['UNITE_DOSAGE1'] ?? ''));
            $dosage = implode(' / ', array_filter(array_map(fn ($v, $i) => trim($this->num($v).' '.$this->clean($units[$i] ?? ($units[0] ?? ''))),
                $values, array_keys($values)), fn ($x) => $x !== ''));
            $rate = (int) rtrim(trim($r['TAUX_REMBOURSEMENT'] ?? ''), '%');
            $batch[] = [
                'official_code' => mb_substr($code, 0, 40), 'name' => mb_substr($name, 0, 200),
                'dci' => mb_substr($this->clean($r['DCI1'] ?? ''), 0, 200) ?: null,
                'dosage' => mb_substr($dosage, 0, 100) ?: null,
                'form' => mb_substr($this->clean($r['FORME'] ?? ''), 0, 100) ?: null,
                'presentation' => mb_substr($this->clean($r['PRESENTATION'] ?? ''), 0, 150) ?: null,
                'public_price' => is_numeric($r['PPV'] ?? null) ? round((float) $r['PPV'], 2) : null,
                'is_reimbursable' => isset($r['TAUX_REMBOURSEMENT']) ? $rate > 0 : null,
                'is_active' => true, 'source_version' => $source,
            ];
            if (count($batch) === 500) {
                $count += $this->flush($batch);
            }
        }
        fclose($fh);
        $count += $this->flush($batch);

        $off = 0;
        if ($this->option('deactivate-missing')) {
            $off = DB::table('drugs')->where('source_version', $source)->whereNotIn('official_code', array_keys($seen))->update(['is_active' => false]);
        }
        $this->info("$count médicaments importés ou mis à jour".($off ? ", $off désactivés" : '').'.');

        return self::SUCCESS;
    }

    private function flush(array &$batch): int
    {
        if (! $batch) {
            return 0;
        }
        DB::table('drugs')->upsert($batch, ['official_code'],
            ['name', 'dci', 'dosage', 'form', 'presentation', 'public_price', 'is_reimbursable', 'is_active', 'source_version']);
        $n = count($batch);
        $batch = [];

        return $n;
    }

    private function clean(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** « 19.899999999999999 » → « 19.9 », « 250 / 250 » inchangé. */
    private function num(string $s): string
    {
        $s = trim($s);

        return is_numeric($s) ? rtrim(rtrim(number_format((float) $s, 4, '.', ''), '0'), '.') : $this->clean($s);
    }
}
