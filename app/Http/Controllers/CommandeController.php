<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\CoutLivraison;
use App\Models\Boutique;
use App\Models\PointsLivreur;
use App\Models\Reclamation;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class CommandeController extends Controller
{
    private function syncRecettePointLivreur(?int $livreurId, $date): void
    {
        if (!$livreurId || !$date) {
            return;
        }

        $date = Carbon::parse($date)->toDateString();

        $recette = (int) Commande::query()
            ->where('livreur_id', $livreurId)
            ->where('statut', 'Livré')
            ->whereNotNull('date_livraison')
            ->whereDate('date_livraison', $date)
            ->sum('cout_livraison');

        PointsLivreur::consolidateDuplicatesForLivreurDay($livreurId, $date);

        $pointLivreur = PointsLivreur::forLivreurAndDate($livreurId, $date);

        if ($pointLivreur) {
            $pointLivreur->recette = $recette;
            $pointLivreur->gain_jour = $recette - ((int) ($pointLivreur->depense ?? 0));
            $pointLivreur->save();
            return;
        }

        if ($recette > 0) {
            PointsLivreur::create([
                'utilisateur_id' => $livreurId,
                'recette' => $recette,
                'depense' => 0,
                'gain_jour' => $recette,
                'date_commande' => $date,
            ]);
        }
    }

    private function applyStatutDateRules(array &$validated, Commande $commande): void
    {
        $statut = $validated['statut'] ?? $commande->statut;

        if ($statut === 'Non Livré') {
            $validated['date_livraison'] = null;
            $validated['date_retour'] = null;

            return;
        }

        if ($statut === 'Retour') {
            $validated['date_livraison'] = null;

            if (isset($validated['statut']) && (!array_key_exists('date_retour', $validated) || $validated['date_retour'] === null)) {
                $validated['date_retour'] = $commande->date_retour
                    ? $commande->date_retour->toDateString()
                    : now()->toDateString();
            }

            return;
        }

        if (isset($validated['statut']) && $validated['statut'] === 'Livré') {
            if (!array_key_exists('date_livraison', $validated) || $validated['date_livraison'] === null) {
                $validated['date_livraison'] = $commande->date_livraison
                    ? $commande->date_livraison->toDateString()
                    : now()->toDateString();
            }
        }

        if (array_key_exists('date_livraison', $validated) && $validated['date_livraison'] === null && $commande->date_livraison) {
            unset($validated['date_livraison']);
        }

        if (array_key_exists('date_retour', $validated) && $validated['date_retour'] === null && $commande->date_retour) {
            unset($validated['date_retour']);
        }
    }

    public function index()
    {
        $perPage = request('per_page', 20);

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();
        
        $query = Commande::with(['client.boutique', 'livreur']);
        
        // Filtres de recherche
        if (request('communes')) {
            $query->where('communes', 'like', '%' . request('communes') . '%');
        }
        if (request('statut')) {
            $query->where('statut', request('statut'));
        }
        if (request('statut') === 'Livré' && !request()->filled('date_livraison')) {
            $query->whereNotNull('date_livraison')->whereDate('date_livraison', Carbon::now()->toDateString());
        }
        if (request('livreur_id')) {
            $query->where('livreur_id', request('livreur_id'));
        }
        if (request('boutique_id')) {
            $query->whereHas('client.boutique', function($q) {
                $q->where('id', request('boutique_id'));
            });
        }
        if (request('date_reception')) {
            $query->whereDate('date_reception', request('date_reception'));
        }
        if (request('date_livraison')) {
            $query->whereDate('date_livraison', request('date_livraison'));
        }
        if (request('date_retour')) {
            $query->whereDate('date_retour', request('date_retour'));
        }
        
        $commandes = $query->orderBy('date_reception', 'desc')->paginate($perPage)->withQueryString();

        // Optimisation: une seule requête pour les stats
        $statsRaw = Commande::selectRaw("
            SUM(CASE WHEN date_reception BETWEEN ? AND ? THEN 1 ELSE 0 END) as recus,
            SUM(CASE WHEN statut = 'Livré' AND date_livraison BETWEEN ? AND ? THEN 1 ELSE 0 END) as livrees,
            SUM(CASE WHEN statut = 'Non Livré' AND date_reception BETWEEN ? AND ? THEN 1 ELSE 0 END) as non_livrees,
            SUM(CASE WHEN statut = 'Retour' AND date_retour BETWEEN ? AND ? THEN 1 ELSE 0 END) as retours
        ", [$startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth])
        ->first();

        $statsMois = [
            'recus' => (int) ($statsRaw->recus ?? 0),
            'livrees' => (int) ($statsRaw->livrees ?? 0),
            'non_livrees' => (int) ($statsRaw->non_livrees ?? 0),
            'retours' => (int) ($statsRaw->retours ?? 0),
        ];

        $coutsLivraison = CoutLivraison::all();
        $boutiques = Boutique::query()
            ->where('statut', 1)
            ->with(['utilisateurs' => function ($q) {
                $q->where('role', 'clients');
            }])
            ->orderBy('nom')
            ->get();
        $livreurs = Utilisateur::livreurs()->get();
        return view('commandes.index', compact('commandes', 'coutsLivraison', 'boutiques', 'livreurs', 'statsMois'));
    }

    public function livrees()
    {
        $perPage = request('per_page', 20);

        $dateLivraison = request('date_livraison', Carbon::now()->toDateString());

        $commandes = Commande::with(['client.boutique', 'livreur'])
            ->where('statut', 'Livré')
            ->whereNotNull('date_livraison')
            ->whereDate('date_livraison', $dateLivraison)
            ->orderBy('date_livraison', 'desc')
            ->paginate($perPage)
            ->withQueryString();
        $coutsLivraison = CoutLivraison::all();
        $boutiques = Boutique::query()
            ->where('statut', 1)
            ->with(['utilisateurs' => function ($q) {
                $q->where('role', 'clients');
            }])
            ->orderBy('nom')
            ->get();
        $livreurs = Utilisateur::livreurs()->get();
        return view('commandes.livrees', compact('commandes', 'coutsLivraison', 'boutiques', 'livreurs'));
    }

    public function nonLivrees(Request $request)
    {
        if ($redirect = $this->datesInvalides($request)) {
            return $redirect;
        }

        $perPage = $request->get('per_page', 20);
        $commandes = $this->commandesNonLivrees($request)
            ->paginate($perPage)
            ->withQueryString();
        $coutsLivraison = CoutLivraison::all();
        $boutiques = Boutique::query()->orderBy('nom')->get();
        $livreurs = Utilisateur::livreurs()->orderBy('nom')->orderBy('prenoms')->get();
        $communes = Commande::query()
            ->where('statut', 'Non Livré')
            ->whereNotNull('communes')
            ->where('communes', '!=', '')
            ->distinct()
            ->orderBy('communes')
            ->pluck('communes');
        $filtres = $this->filtresNonLivrees($request);

        return view('commandes.non-livrees', compact('commandes', 'coutsLivraison', 'boutiques', 'livreurs', 'communes', 'filtres'));
    }

    public function printNonLivrees(Request $request)
    {
        if ($redirect = $this->datesInvalides($request)) {
            return $redirect;
        }

        $commandes = $this->commandesNonLivrees($request)->get();
        $filtres = $this->filtresNonLivrees($request);

        $boutique = $filtres['boutique_id'] ? Boutique::find($filtres['boutique_id']) : null;
        $livreur = is_numeric($filtres['livreur_id']) ? Utilisateur::find($filtres['livreur_id']) : null;

        $totaux = [
            'colis' => $commandes->count(),
            'cout_global' => (int) $commandes->sum('cout_global'),
            'cout_livraison' => (int) $commandes->sum('cout_livraison'),
            'cout_reel' => (int) $commandes->sum('cout_reel'),
        ];

        $pdf = Pdf::loadView('commandes.print_non_livrees', compact(
            'commandes',
            'filtres',
            'boutique',
            'livreur',
            'totaux'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream('Colis_non_livres_' . now()->format('d-m-Y') . '.pdf');
    }

    /**
     * @return array{boutique_id: ?int, livreur_id: ?string, commune: ?string, date_debut: ?string, date_fin: ?string}
     */
    private function filtresNonLivrees(Request $request): array
    {
        return [
            'boutique_id' => $request->filled('boutique_id') ? (int) $request->get('boutique_id') : null,
            'livreur_id' => $request->filled('livreur_id') ? (string) $request->get('livreur_id') : null,
            'commune' => $request->filled('commune') ? trim((string) $request->get('commune')) : null,
            'date_debut' => $request->filled('date_debut') ? $request->get('date_debut') : null,
            'date_fin' => $request->filled('date_fin') ? $request->get('date_fin') : null,
        ];
    }

    private function datesInvalides(Request $request)
    {
        $debut = $request->get('date_debut');
        $fin = $request->get('date_fin');

        if ($debut && $fin && Carbon::parse($fin)->lt(Carbon::parse($debut))) {
            return redirect()->back()->with('error', 'La date de fin doit être supérieure ou égale à la date de début.');
        }

        return null;
    }

    private function commandesNonLivrees(Request $request)
    {
        $filtres = $this->filtresNonLivrees($request);

        return Commande::with(['client.boutique', 'livreur'])
            ->where('statut', 'Non Livré')
            ->when($filtres['boutique_id'], function ($query, $boutiqueId) {
                $query->whereHas('client', fn ($q) => $q->where('boutique_id', $boutiqueId));
            })
            ->when($filtres['livreur_id'] === 'sans', fn ($query) => $query->whereNull('livreur_id'))
            ->when(is_numeric($filtres['livreur_id']), function ($query) use ($filtres) {
                $query->where('livreur_id', (int) $filtres['livreur_id']);
            })
            ->when($filtres['commune'], fn ($query, $commune) => $query->where('communes', 'like', '%'.$commune.'%'))
            ->when($filtres['date_debut'], fn ($query, $date) => $query->whereDate('date_reception', '>=', $date))
            ->when($filtres['date_fin'], fn ($query, $date) => $query->whereDate('date_reception', '<=', $date))
            ->orderBy('date_reception', 'desc')
            ->orderByDesc('id');
    }

    public function edit(Request $request, Commande $commande)
    {
        $clients = Utilisateur::clients()->get();
        $livreurs = Utilisateur::livreurs()->get();

        return view('commandes.edit', compact('commande', 'clients', 'livreurs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'utilisateur_id' => 'nullable|exists:utilisateurs,id',
            'livreur_id' => 'nullable|exists:utilisateurs,id',
            'communes' => 'required|string|max:255',
            'cout_global' => 'required|integer',
            'cout_livraison' => 'required|integer',
            'cout_reel' => 'sometimes|nullable|integer',
            'statut' => 'nullable|string|max:255',
            'date_reception' => 'required|date',
            'date_livraison' => 'nullable|date',
            'date_retour' => 'nullable|date',
            'redirect_to' => 'sometimes|nullable|string',
        ]);

        if (!array_key_exists('cout_reel', $validated) || $validated['cout_reel'] === null || (int) $validated['cout_reel'] === 0) {
            $validated['cout_reel'] = (int) $validated['cout_global'] - (int) $validated['cout_livraison'];
        }

        if (($validated['statut'] ?? 'Non Livré') === 'Non Livré') {
            $validated['date_livraison'] = null;
            $validated['date_retour'] = null;
        } elseif (($validated['statut'] ?? null) === 'Retour') {
            $validated['date_livraison'] = null;
        }

        $commande = Commande::create($validated);

        if (($commande->statut ?? null) === 'Livré') {
            $this->syncRecettePointLivreur($commande->livreur_id, $commande->date_livraison);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            return redirect()->to($redirectTo)->with('success', 'Commande enregistrée avec succès');
        }

        return redirect()->route('commandes.index')->with('success', 'Commande enregistrée avec succès');
    }

    public function show(Commande $commande)
    {
        return response()->json($commande->load(['client', 'livreur']));
    }

    public function update(Request $request, Commande $commande)
    {
        $oldLivreurId = $commande->livreur_id;
        $oldStatut = $commande->statut;
        $oldDateLivraison = $commande->date_livraison;

        $validated = $request->validate([
            'utilisateur_id' => 'nullable|exists:utilisateurs,id',
            'livreur_id' => 'nullable|exists:utilisateurs,id',
            'communes' => 'sometimes|required|string|max:255',
            'cout_global' => 'sometimes|required|integer',
            'cout_livraison' => 'sometimes|required|integer',
            'cout_reel' => 'sometimes|nullable|integer',
            'statut' => 'nullable|string|max:255',
            'date_reception' => 'sometimes|required|date',
            'date_livraison' => 'nullable|date',
            'date_retour' => 'nullable|date',
            'redirect_to' => 'sometimes|nullable|string',
        ]);

        if (array_key_exists('cout_global', $validated) && array_key_exists('cout_livraison', $validated)) {
            if (!array_key_exists('cout_reel', $validated) || $validated['cout_reel'] === null || (int) $validated['cout_reel'] === 0) {
                $validated['cout_reel'] = (int) $validated['cout_global'] - (int) $validated['cout_livraison'];
            }
        } elseif (array_key_exists('cout_global', $validated) || array_key_exists('cout_livraison', $validated)) {
            $global = array_key_exists('cout_global', $validated)
                ? (int) $validated['cout_global']
                : (int) $commande->cout_global;
            $livraison = array_key_exists('cout_livraison', $validated)
                ? (int) $validated['cout_livraison']
                : (int) $commande->cout_livraison;
            $validated['cout_reel'] = $global - $livraison;
        }

        $this->applyStatutDateRules($validated, $commande);

        $commande->update($validated);

        if ($oldStatut === 'Livré') {
            $this->syncRecettePointLivreur($oldLivreurId, $oldDateLivraison);
        }

        if (($commande->statut ?? null) === 'Livré') {
            $this->syncRecettePointLivreur($commande->livreur_id, $commande->date_livraison);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'commande' => $this->commandeInlinePayload(
                    $commande->fresh()->load(['client.boutique', 'livreur'])
                ),
            ]);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '' && $this->redirectionInterne($redirectTo)) {
            $message = ($validated['statut'] ?? null) === 'Retour'
                ? 'Colis marqué comme retourné.'
                : 'Commande mise à jour avec succès';

            return redirect()->to($redirectTo)->with('success', $message);
        }

        return redirect()->route('commandes.index')->with('success', 'Commande mise à jour avec succès');
    }

    private function redirectionInterne(string $url): bool
    {
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        $cible = parse_url($url);

        return isset($cible['host'])
            && strcasecmp($cible['host'], request()->getHost()) === 0;
    }

    private function commandeInlinePayload(Commande $commande): array
    {
        return [
            'id' => $commande->id,
            'communes' => $commande->communes,
            'cout_global' => (int) $commande->cout_global,
            'cout_livraison' => (int) $commande->cout_livraison,
            'cout_reel' => (int) $commande->cout_reel,
            'utilisateur_id' => $commande->utilisateur_id,
            'livreur_id' => $commande->livreur_id,
            'statut' => $commande->statut,
            'date_reception' => $commande->date_reception?->format('Y-m-d'),
            'date_livraison' => $commande->date_livraison?->format('Y-m-d'),
            'date_retour' => $commande->date_retour?->format('Y-m-d'),
            'boutique_nom' => $commande->client->boutique->nom ?? 'N/A',
            'livreur_nom' => $commande->livreur
                ? trim(($commande->livreur->nom ?? '') . ' ' . ($commande->livreur->prenoms ?? ''))
                : null,
        ];
    }

    public function destroy(Commande $commande)
    {
        $commande->delete();

        if (request()->wantsJson()) {
            return response()->json(null, 204);
        }

        $redirectTo = request()->input('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            return redirect()->to($redirectTo)->with('success', 'Commande supprimée avec succès');
        }

        return redirect()->back()->with('success', 'Commande supprimée avec succès');
    }

    public function getLivrees()
    {
        $commandes = Commande::livre()->with(['client', 'livreur'])->get();
        return response()->json($commandes);
    }

    public function getNonLivrees()
    {
        $commandes = Commande::nonLivre()->with(['client', 'livreur'])->get();
        return response()->json($commandes);
    }

    public function getRetours()
    {
        $commandes = Commande::retour()->with(['client', 'livreur'])->get();
        return response()->json($commandes);
    }

    public function getByDate($date)
    {
        $commandes = Commande::parDate($date)->with(['client', 'livreur'])->get();
        return response()->json($commandes);
    }

    public function getByPeriode(Request $request)
    {
        $validated = $request->validate([
            'date_debut' => 'required|date',
            'date_fin' => 'required|date',
        ]);

        $commandes = Commande::parPeriode($validated['date_debut'], $validated['date_fin'])
            ->with(['client', 'livreur'])
            ->get();
        return response()->json($commandes);
    }

    public function getByClient($clientId)
    {
        $commandes = Commande::where('utilisateur_id', $clientId)
            ->with(['client', 'livreur'])
            ->get();
        return response()->json($commandes);
    }

    public function getByLivreur($livreurId)
    {
        $commandes = Commande::where('livreur_id', $livreurId)
            ->with(['client', 'livreur'])
            ->get();
        return response()->json($commandes);
    }

    public function marquerLivre(Commande $commande)
    {
        $oldLivreurId = $commande->livreur_id;
        $oldStatut = $commande->statut;
        $oldDateLivraison = $commande->date_livraison;

        $commande->update([
            'statut' => 'Livré',
            'date_livraison' => now()->toDateString(),
        ]);

        if ($oldStatut === 'Livré') {
            $this->syncRecettePointLivreur($oldLivreurId, $oldDateLivraison);
        }

        $this->syncRecettePointLivreur($commande->livreur_id, $commande->date_livraison);
        return response()->json($commande);
    }

    public function marquerRetour(Commande $commande)
    {
        $oldLivreurId = $commande->livreur_id;
        $oldStatut = $commande->statut;
        $oldDateLivraison = $commande->date_livraison;

        $commande->update([
            'statut' => 'Retour',
            'date_livraison' => null,
            'date_retour' => now()->toDateString(),
        ]);

        if ($oldStatut === 'Livré') {
            $this->syncRecettePointLivreur($oldLivreurId, $oldDateLivraison);
        }
        return response()->json($commande);
    }

    public function getStatistiques()
    {
        $stats = [
            'total' => Commande::count(),
            'livrees' => Commande::livre()->count(),
            'non_livrees' => Commande::nonLivre()->count(),
            'retours' => Commande::retour()->count(),
            'cout_total' => Commande::sum('cout_global'),
            'cout_livraison_total' => Commande::sum('cout_livraison'),
            'cout_reel_total' => Commande::sum('cout_reel'),
        ];
        return response()->json($stats);
    }
    
    public function print(Request $request)
    {
        $boutiqueId = $request->get('boutique_id');
        $livreurId = $request->get('livreur_id');
        $date = $request->get('date');

        $boutique = null;
        $livreur = null;
        $total = 0;

        $commandesQuery = Commande::query()->with(['client.boutique', 'livreur']);

        if ($livreurId) {
            $livreur = Utilisateur::find($livreurId);
            $commandesQuery->where('livreur_id', $livreurId);
        } else {
            $boutique = Boutique::find($boutiqueId);
            $commandesQuery->whereHas('client.boutique', function($q) use ($boutiqueId) {
                $q->where('id', $boutiqueId);
            });
        }

        if ($livreurId) {
            $commandes = $commandesQuery
                ->where(function($q) use ($date) {
                    $q->whereDate('date_livraison', $date)
                      ->orWhere(function($q2) use ($date) {
                          $q2->whereDate('date_reception', $date)
                             ->where('statut', 'Non Livré');
                      });
                })
                ->get();

            // Total uniquement pour les commandes livrées
            $total = $commandes->where('statut', 'Livré')->sum('cout_global');
        } else {
            $commandes = $commandesQuery
                ->where(function($q) use ($date) {
                    $q->whereDate('date_livraison', $date)
                      ->where('statut', 'Livré')
                      ->orWhere(function($q2) use ($date) {
                          $q2->whereDate('date_reception', $date)
                             ->where('statut', 'Non Livré');
                      });
                })
                ->get();

            // Total uniquement pour les commandes livrées
            $total = $commandes->where('statut', 'Livré')->sum('cout_reel');
        }
        
        // Générer le PDF
        $view = $livreurId ? 'commandes.print_livreur' : 'commandes.print';
        $pdf = Pdf::loadView($view, compact('commandes', 'boutique', 'livreur', 'date', 'total'));
        
        // Nom du fichier
        $ownerName = $livreur ? trim(($livreur->nom ?? '') . ' ' . ($livreur->prenoms ?? '')) : ($boutique->nom ?? 'Client');
        $fileName = 'Point_du_' . \Carbon\Carbon::parse($date)->format('d-m-Y') . '_de_' . str_replace(' ', '_', $ownerName ?: 'Client') . '.pdf';

        return $pdf->stream($fileName);
    }

    public function pointsValides()
    {
        $perPage = request('per_page', 20);

        // Grouper les commandes validées par date de livraison et boutique
        $pointsValides = Commande::with(['client.boutique'])
            ->where('point_valide', true)
            ->whereNotNull('date_validation_point')
            ->select('date_livraison', 'utilisateur_id', 'date_validation_point')
            ->selectRaw('SUM(cout_reel) as montant_total')
            ->selectRaw('COUNT(*) as nombre_colis')
            ->selectRaw('MAX(paiement_effectue) as paiement_effectue')
            ->selectRaw('MAX(operateur_paiement) as operateur_paiement')
            ->selectRaw('MAX(date_paiement) as date_paiement')
            ->groupBy('date_livraison', 'utilisateur_id', 'date_validation_point')
            ->orderByDesc('date_validation_point')
            ->paginate($perPage);

        // Récupérer les infos des boutiques pour chaque point
        foreach ($pointsValides as $point) {
            $utilisateur = Utilisateur::with('boutique')->find($point->utilisateur_id);
            $point->boutique_nom = $utilisateur->boutique->nom ?? ($utilisateur->nom . ' ' . $utilisateur->prenoms);
        }

        return view('commandes.points-valides', compact('pointsValides'));
    }

    public function effectuerPaiement(Request $request)
    {
        $request->validate([
            'date_livraison' => 'nullable|date',
            'date_validation_point' => 'nullable|date',
            'utilisateur_id' => 'required|integer',
            'operateur' => 'required|string',
        ]);

        // Mettre à jour toutes les commandes de cette date et ce client
        $this->commandesDuPointValide($request)
            ->update([
                'paiement_effectue' => true,
                'operateur_paiement' => $request->operateur,
                'date_paiement' => now(),
            ]);

        return redirect()->route('commandes.points-valides')->with('success', 'Paiement effectué avec succès!');
    }

    public function supprimerPointValide(Request $request)
    {
        $request->validate([
            'date_livraison' => 'nullable|date',
            'date_validation_point' => 'nullable|date',
            'utilisateur_id' => 'required|integer',
        ]);

        // Annuler la validation du point (et le paiement associé le cas échéant)
        $count = $this->commandesDuPointValide($request)
            ->update([
                'point_valide' => false,
                'date_validation_point' => null,
                'paiement_effectue' => false,
                'operateur_paiement' => null,
                'date_paiement' => null,
            ]);

        if ($count === 0) {
            return redirect()->route('commandes.points-valides')->with('error', 'Aucun point validé trouvé à supprimer.');
        }

        return redirect()->route('commandes.points-valides')->with('success', 'Point validé supprimé avec succès!');
    }

    private function commandesDuPointValide(Request $request)
    {
        return Commande::where('utilisateur_id', $request->utilisateur_id)
            ->where('point_valide', true)
            ->when(
                $request->filled('date_livraison'),
                fn ($query) => $query->whereDate('date_livraison', $request->date_livraison),
                fn ($query) => $query->whereNull('date_livraison')
            )
            ->when(
                $request->filled('date_validation_point'),
                fn ($query) => $query->where('date_validation_point', $request->date_validation_point)
            );
    }

    public function reclamations(Request $request)
    {
        $query = Reclamation::with(['commande.livreur', 'client.boutique'])
            ->orderByDesc('created_at');

        // Filtre par statut - par défaut "en_attente"
        $statut = $request->input('statut', 'en_attente');
        if ($statut !== 'toutes') {
            $query->where('statut', $statut);
        }

        $reclamations = $query->paginate(20);

        return view('reclamations.index', compact('reclamations', 'statut'));
    }

    public function traiterReclamation(Request $request, Reclamation $reclamation)
    {
        // Mettre à jour la commande avec les nouvelles valeurs
        $updateData = [];
        
        if ($request->filled('communes')) {
            $updateData['communes'] = $request->communes;
        }
        
        if ($request->filled('cout_global')) {
            $updateData['cout_global'] = $request->cout_global;
        }
        
        if ($request->filled('cout_livraison')) {
            $updateData['cout_livraison'] = $request->cout_livraison;
        }
        
        if ($request->filled('cout_reel')) {
            $updateData['cout_reel'] = $request->cout_reel;
        }
        
        if (!empty($updateData)) {
            $reclamation->commande->update($updateData);
        }

        // Vérifier si le nouveau cout_reel correspond au montant réclamé par le client
        $nouveauCoutReel = $request->cout_reel ?? $reclamation->commande->cout_reel;
        $montantReclame = $reclamation->montant_reclame;

        if ($nouveauCoutReel == $montantReclame) {
            // Le montant correspond à ce que le client a réclamé -> acceptée
            $reclamation->update([
                'statut' => 'acceptee',
                'date_traitement' => now(),
            ]);
            $message = 'Réclamation acceptée - Le montant correspond à la demande du client.';
        } else {
            // Le montant ne correspond pas -> refusée
            $reclamation->update([
                'statut' => 'refusee',
                'date_traitement' => now(),
            ]);
            $message = 'Réclamation refusée - Le montant ne correspond pas à la demande du client.';
        }

        return redirect()->route('reclamations.index')->with('success', $message);
    }

    public function supprimerReclamation(Reclamation $reclamation)
    {
        $reclamation->delete();
        return redirect()->route('reclamations.index')->with('success', 'Réclamation supprimée avec succès!');
    }

    public function attribution()
    {
        $perPage = request('per_page', 20);

        $query = Commande::with(['client.boutique', 'livreur']);

        // Filtres
        if (request('statut') && request('statut') !== 'tous') {
            $query->where('statut', request('statut'));
        }

        if (request('boutique_id')) {
            $query->whereHas('client.boutique', function($q) {
                $q->where('id', request('boutique_id'));
            });
        }

        if (request('livreur_id')) {
            if (request('livreur_id') === 'non_attribue') {
                $query->whereNull('livreur_id');
            } else {
                $query->where('livreur_id', request('livreur_id'));
            }
        }

        if (request('date_reception')) {
            $query->whereDate('date_reception', request('date_reception'));
        }

        $commandes = $query->orderBy('date_reception', 'desc')->paginate($perPage)->withQueryString();

        $livreurs = Utilisateur::livreurs()->actifs()->orderBy('nom')->get();
        $boutiques = Boutique::where('statut', 1)->orderBy('nom')->get();

        return view('commandes.attribution', compact('commandes', 'livreurs', 'boutiques'));
    }

    public function attribuerMasse(Request $request)
    {
        $validated = $request->validate([
            'commande_ids' => 'required|array|min:1',
            'commande_ids.*' => 'exists:commandes,id',
            'livreur_id' => 'required|exists:utilisateurs,id',
        ]);

        $count = Commande::whereIn('id', $validated['commande_ids'])
            ->update(['livreur_id' => $validated['livreur_id']]);

        return redirect()->route('commandes.attribution')
            ->with('success', "{$count} commande(s) attribuée(s) avec succès.");
    }

    public function supprimerMasse(Request $request)
    {
        $validated = $request->validate([
            'commande_ids' => 'required|array|min:1',
            'commande_ids.*' => 'exists:commandes,id',
        ]);

        $count = Commande::whereIn('id', $validated['commande_ids'])->delete();

        return redirect()->route('commandes.attribution')
            ->with('success', "{$count} commande(s) supprimée(s) avec succès.");
    }

    public function changerStatutMasse(Request $request)
    {
        $validated = $request->validate([
            'commande_ids' => 'required|array|min:1',
            'commande_ids.*' => 'exists:commandes,id',
            'statut' => 'required|in:Non Livré,Livré,Retour',
        ]);

        $updateData = ['statut' => $validated['statut']];

        if ($validated['statut'] === 'Livré') {
            $updateData['date_livraison'] = now();
        } elseif ($validated['statut'] === 'Retour') {
            $updateData['date_livraison'] = null;
            $updateData['date_retour'] = now();
        } elseif ($validated['statut'] === 'Non Livré') {
            $updateData['date_livraison'] = null;
            $updateData['date_retour'] = null;
        }

        $count = Commande::whereIn('id', $validated['commande_ids'])
            ->update($updateData);

        return redirect()->route('commandes.attribution')
            ->with('success', "{$count} commande(s) mise(s) à jour avec le statut '{$validated['statut']}'.");
    }
}
