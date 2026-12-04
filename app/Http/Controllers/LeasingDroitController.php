<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Support\LeasingDroits;
use Illuminate\Http\Request;

class LeasingDroitController extends Controller
{
    public function index()
    {
        $managers = Utilisateur::query()
            ->managers()
            ->orderByDesc('id')
            ->get()
            ->map(function (Utilisateur $manager) {
                $droits = $manager->leasingDroitsEffectifs();

                return [
                    'manager' => $manager,
                    'droits' => $droits,
                    'actifs' => LeasingDroits::compterActifs($droits),
                    'total' => count(LeasingDroits::LABELS),
                ];
            });

        return view('leasing.droits.index', [
            'managers' => $managers,
            'labels' => LeasingDroits::LABELS,
        ]);
    }

    public function edit(Utilisateur $manager)
    {
        if (! $manager->estManager()) {
            abort(404);
        }

        return view('leasing.droits.edit', [
            'manager' => $manager,
            'droits' => $manager->leasingDroitsEffectifs(),
            'groupes' => LeasingDroits::GROUPES,
            'labels' => LeasingDroits::LABELS,
            'lectureSeule' => $manager->estManagerAdmin(),
        ]);
    }

    public function update(Request $request, Utilisateur $manager)
    {
        if (! $manager->estManager()) {
            abort(404);
        }

        if ($manager->estManagerAdmin()) {
            return redirect()
                ->route('leasing.droits.edit', $manager)
                ->with('warning', 'Le manager admin a automatiquement tous les droits Leasing.');
        }

        $manager->update([
            'leasing_droits' => LeasingDroits::depuisFormulaire($request->input('droits', [])),
        ]);

        return redirect()
            ->route('leasing.droits.index')
            ->with('success', 'Droits Leasing mis à jour pour '.$manager->prenoms.' '.$manager->nom.'.');
    }
}
