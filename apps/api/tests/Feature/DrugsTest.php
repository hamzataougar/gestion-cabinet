<?php

use Database\Seeders\ReferenceSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([ReferenceSeeder::class, RolesSeeder::class]);
    $this->a = makeCabinet('alpha');
    app()->forgetScopedInstances();
});

function drugsCsv(array $rows): string
{
    $f = tempnam(sys_get_temp_dir(), 'drugs');
    $h = fopen($f, 'w');
    fputcsv($h, ['CODE', 'NOM', 'DCI1', 'DOSAGE1', 'UNITE_DOSAGE1', 'FORME', 'PRESENTATION', 'PPV', 'PH', 'PRIX_BR', 'PRINCEPS_GENERIQUE', 'TAUX_REMBOURSEMENT'], escape: '\\');
    foreach ($rows as $r) {
        fputcsv($h, $r, escape: '\\');
    }
    fclose($h);

    return $f;
}

it('importe le référentiel sans doublon et désactive les retraits', function () {
    $file = drugsCsv([
        ['611800001', 'DOLIPRANE', 'PARACETAMOL', '500', 'MG', 'COMPRIME', '1 BOITE 16 COMPRIME', '15.6', '', '', 'P', '70%'],
        ['611800002', 'AUGMENTIN', 'AMOXICILLINE / ACIDE CLAVULANIQUE', '1 / 125', 'G / MG', 'COMPRIME', '1 BOITE 12', '98', '', '', 'P', '0%'],
        ['611800002', 'AUGMENTIN DOUBLON', 'X', '', '', '', '', '', '', '', '', ''],
    ]);
    $this->artisan('drugs:import', ['file' => $file, '--source' => 'test'])->assertSuccessful();
    $this->artisan('drugs:import', ['file' => $file, '--source' => 'test'])->assertSuccessful();
    expect(DB::table('drugs')->where('source_version', 'test')->count())->toBe(2);
    $aug = DB::table('drugs')->where('official_code', '611800002')->first();
    expect($aug->dosage)->toBe('1 G / 125 MG')->and((bool) $aug->is_reimbursable)->toBeFalse();

    $this->artisan('drugs:import', ['file' => drugsCsv([['611800001', 'DOLIPRANE', 'PARACETAMOL', '500', 'MG', 'COMPRIME', '', '15.6', '', '', 'P', '70%']]),
        '--source' => 'test', '--deactivate-missing' => true])->assertSuccessful();
    expect((bool) DB::table('drugs')->where('official_code', '611800002')->value('is_active'))->toBeFalse();
});

it('trouve un médicament par nom ou DCI, noms commerciaux en premier', function () {
    $this->artisan('drugs:import', ['file' => drugsCsv([
        ['1', 'DOLIPRANE', 'PARACETAMOL', '1', 'G', 'COMPRIME', '', '', '', '', 'P', '70%'],
        ['2', 'EFFERALGAN', 'PARACETAMOL', '500', 'MG', 'COMPRIME', '', '', '', '', 'P', '70%'],
        ['3', 'PARACETAMOL ZENITH', 'PARACETAMOL', '500', 'MG', 'COMPRIME', '', '', '', '', 'G', '70%'],
    ]), '--source' => 'test'])->assertSuccessful();

    $names = collect($this->actingAs($this->a->doctor)->getJson('/api/drugs?q=parac')->assertOk()->json())->pluck('name')->all();
    expect($names[0])->toBe('PARACETAMOL ZENITH')->and($names)->toContain('DOLIPRANE', 'EFFERALGAN');
    expect($this->getJson('/api/drugs?q=%25')->assertOk()->json())->toBeArray(); // « % » n'est pas un joker
});
