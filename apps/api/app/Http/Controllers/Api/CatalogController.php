<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Act;
use App\Models\PrescriptionTemplate;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Catalogues du cabinet : actes et tarifs, modèles d'ordonnance. */
class CatalogController extends Controller
{
    // ---------- Actes et tarifs (jamais supprimés : ils figurent sur d'anciennes factures)

    private function act(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:200', 'code' => 'nullable|string|max:30', 'nomenclature_code' => 'nullable|string|max:30',
            'price' => 'required|numeric|min:0|max:1000000', 'is_active' => 'required|boolean']);
    }

    public function storeAct(Request $request)
    {
        $act = Act::create($this->act($request));
        Audit::log('create', $act);

        return app(SettingsController::class)->show();
    }

    public function updateAct(Request $request, Act $act)
    {
        $old = (float) $act->price;
        $act->update($this->act($request));
        Audit::log('update', $act, null, ['price' => [$old, (float) $act->price]]);

        return app(SettingsController::class)->show();
    }

    // ---------- Modèles d'ordonnance

    private function template(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150', 'items' => 'required|array|min:1|max:20',
            'items.*.drug_id' => 'nullable|integer|exists:drugs,id', 'items.*.drug_label' => 'required|string|max:255',
            'items.*.dosage' => 'nullable|string|max:255', 'items.*.duration_days' => 'nullable|integer|min:1|max:365',
            'items.*.quantity' => 'nullable|string|max:60', 'items.*.instructions' => 'nullable|string|max:255',
            'items.*.is_substitutable' => 'nullable|boolean',
        ]);
    }

    public function templates()
    {
        return PrescriptionTemplate::orderBy('name')->get(['id', 'name', 'items']);
    }

    public function storeTemplate(Request $request)
    {
        PrescriptionTemplate::create($this->template($request));

        return response()->json($this->templates(), 201);
    }

    public function updateTemplate(Request $request, PrescriptionTemplate $template)
    {
        $template->update($this->template($request));

        return $this->templates();
    }

    public function destroyTemplate(PrescriptionTemplate $template)
    {
        $template->delete();

        return $this->templates();
    }
}
