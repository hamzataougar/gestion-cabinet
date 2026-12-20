<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CabinetSetting;
use App\Models\Practitioner;
use App\Support\Audit;
use App\Support\CurrentCabinet;
use App\Support\EncryptedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logo du cabinet, signature et cachet des médecins : imprimés sur les PDF.
 * Stockés chiffrés et hors du dossier public : une signature ne doit jamais être téléchargeable.
 */
class BrandingController extends Controller
{
    private const COLUMN = ['signature' => 'signature_path', 'stamp' => 'stamp_path'];

    /** Réduit et réencode en PNG (transparence gardée) : supprime aussi les métadonnées du fichier d'origine. */
    private function png(Request $request): string
    {
        $request->validate(['image' => 'required|image|mimes:jpeg,png,webp|max:4096|dimensions:min_width=80,min_height=40,max_width=8000,max_height=8000']);
        $src = @imagecreatefromstring(file_get_contents($request->file('image')->getRealPath()));
        abort_unless($src, 422, 'Image illisible.');
        $ratio = min(1, 700 / imagesx($src), 500 / imagesy($src));
        [$w, $h] = [max(1, (int) round(imagesx($src) * $ratio)), max(1, (int) round(imagesy($src) * $ratio))];
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        ob_start();
        imagepng($out, null, 7);

        return ob_get_clean();
    }

    private function replace(?string $old, string $name, ?string $png): ?string
    {
        $path = null;
        if ($png !== null) {
            $path = 'cabinets/'.app(CurrentCabinet::class)->id().'/marque/'.$name.'-'.Str::lower(Str::random(8)).'.bin';
            EncryptedFile::put('local', $path, $png);
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return $path;
    }

    public function storeLogo(Request $request)
    {
        return $this->saveLogo($this->png($request));
    }

    public function destroyLogo()
    {
        return $this->saveLogo(null);
    }

    private function saveLogo(?string $png)
    {
        $cabinet = app(CurrentCabinet::class)->get();
        $cabinet->update(['logo_path' => $this->replace($cabinet->logo_path, 'logo', $png)]);
        Audit::log('update', $cabinet, null, ['logo' => $png !== null]);

        return app(SettingsController::class)->show();
    }

    public function storeImage(Request $request, Practitioner $practitioner, string $kind)
    {
        return $this->saveImage($practitioner, $kind, $this->png($request));
    }

    public function destroyImage(Practitioner $practitioner, string $kind)
    {
        return $this->saveImage($practitioner, $kind, null);
    }

    private function saveImage(Practitioner $practitioner, string $kind, ?string $png)
    {
        $col = self::COLUMN[$kind];
        $practitioner->update([$col => $this->replace($practitioner->$col, $practitioner->ulid.'-'.$kind, $png)]);
        Audit::log('update', $practitioner, null, [$kind => $png !== null]);

        return app(SettingsController::class)->show();
    }

    /** Textes libres de l'en-tête et du pied de page des documents. */
    public function updateLayout(Request $request)
    {
        $data = $request->validate(['header' => 'nullable|string|max:150', 'footer' => 'nullable|string|max:200']);
        $settings = CabinetSetting::firstOrNew(['cabinet_id' => app(CurrentCabinet::class)->id()]);
        $settings->prescription_layout = array_filter($data);
        $settings->save();

        return app(SettingsController::class)->show();
    }

    public static function dataUri(?string $path): ?string
    {
        $png = $path ? EncryptedFile::get('local', $path) : null;

        return $png ? 'data:image/png;base64,'.base64_encode($png) : null;
    }
}
