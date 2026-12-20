<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Document;
use App\Models\Patient;
use App\Support\Audit;
use App\Support\EncryptedFile;
use App\Support\Tz;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Pièces jointes du dossier : analyses, radios, courriers. Le secrétariat peut les déposer (scan à l'accueil)
 * mais pas les ouvrir : la lecture exige medical.view.
 */
class PatientFileController extends Controller
{
    private const TYPES = ['lab_result', 'imaging', 'letter', 'report', 'other'];

    private const MIMES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function present(Document $d): array
    {
        return ['ulid' => $d->ulid, 'title' => $d->title, 'type' => $d->type->value, 'document_date' => $d->document_date?->toDateString(),
            'mime_type' => $d->mime_type, 'size_bytes' => $d->size_bytes, 'created_at' => Tz::local($d->created_at)];
    }

    public function store(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:15360', 'type' => 'required|in:'.implode(',', self::TYPES),
            'title' => 'nullable|string|max:200', 'document_date' => 'nullable|date|before_or_equal:'.Tz::now()->toDateString(), 'consultation' => 'nullable|string',
        ], ['file.mimes' => 'Formats acceptés : PDF, JPG, PNG ou WebP.', 'file.max' => 'Le fichier dépasse 15 Mo.', 'file.uploaded' => 'Le fichier dépasse 15 Mo.']);
        $file = $request->file('file');
        $mime = $file->getMimeType(); // lu dans le contenu, pas dans le nom du fichier
        abort_unless(isset(self::MIMES[$mime]), 422, 'Formats acceptés : PDF, JPG, PNG ou WebP.');
        $contents = file_get_contents($file->getRealPath());
        $path = "cabinets/{$patient->cabinet_id}/patients/{$patient->ulid}/".Str::ulid().'.bin';
        EncryptedFile::put('local', $path, $contents);

        $document = Document::create([
            'patient_id' => $patient->id, 'type' => $data['type'],
            'consultation_id' => isset($data['consultation']) ? Consultation::where('ulid', $data['consultation'])->where('patient_id', $patient->id)->value('id') : null,
            'title' => trim((string) ($data['title'] ?? '')) ?: mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 200),
            'document_date' => $data['document_date'] ?? Tz::now()->toDateString(), 'disk' => 'local', 'path' => $path, 'mime_type' => $mime,
            'size_bytes' => strlen($contents), 'checksum' => hash('sha256', $contents), 'uploaded_by' => $request->user()->id,
        ]);
        Audit::log('create', $document, $patient->id);

        return response()->json(self::present($document), 201);
    }

    public function show(Document $document)
    {
        $contents = EncryptedFile::get($document->disk, $document->path);
        abort_if($contents === null, 404, 'Fichier introuvable.');
        Audit::log('view', $document, $document->patient_id);
        $name = Str::slug($document->title ?: 'document').'.'.(self::MIMES[$document->mime_type] ?? 'bin');

        return response($contents, 200, [
            'Content-Type' => $document->mime_type, 'Content-Disposition' => "inline; filename=\"$name\"",
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Document $document)
    {
        $document->delete();
        Audit::log('delete', $document, $document->patient_id);

        return response()->noContent();
    }
}
