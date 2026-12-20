<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Support\Audit;
use App\Support\CabinetExporter;
use App\Support\CurrentCabinet;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ExportController extends Controller
{
    /** Toutes les données du cabinet. Le mot de passe est redemandé : c'est l'action la plus sensible de l'application. */
    public function cabinet(Request $request, CabinetExporter $exporter)
    {
        $data = $request->validate(['password' => 'required|string', 'files' => 'boolean']);
        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }
        set_time_limit(300);
        $cabinet = app(CurrentCabinet::class)->get();
        Audit::log('export', $cabinet);

        return $this->send($exporter->build($cabinet, null, $data['files'] ?? true), "tabibpro-{$cabinet->slug}");
    }

    /** Copie du dossier d'un patient, à sa demande (droit d'accès, loi 09-08). */
    public function patient(Patient $patient, CabinetExporter $exporter)
    {
        Audit::log('export', $patient, $patient->id);

        return $this->send($exporter->build(app(CurrentCabinet::class)->get(), $patient), "dossier-{$patient->file_number}");
    }

    private function send(string $path, string $name)
    {
        return response()->download($path, $name.'-'.Tz::now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend();
    }
}
