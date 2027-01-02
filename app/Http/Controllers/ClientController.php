<?php

namespace App\Http\Controllers;

use App\Models\Boutique;
use App\Models\Commande;
use App\Models\Utilisateur;
use App\Support\StatistiquesClientPdf;
use App\Services\R2ImageStore;
use App\Services\SmsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index()
    {
        $perPage = request('per_page', 20);

        $clients = Utilisateur::with('boutique')
            ->where('role', 'clients')
            ->paginate($perPage)
            ->withQueryString();

        $clientsActifs = Utilisateur::where('role', 'clients')->where('statut_compte', 1)->count();
        $clientsInactifs = Utilisateur::where('role', 'clients')->where('statut_compte', 0)->count();
        $boutiquesLibres = Boutique::query()
            ->whereDoesntHave('utilisateurs')
            ->orderBy('nom')
            ->get();

        $boutiques = Boutique::query()
            ->withCount('utilisateurs')
            ->orderBy('nom')
            ->get();

        return view('clients.index', compact('clients', 'boutiques', 'boutiquesLibres', 'clientsActifs', 'clientsInactifs'));
    }

    public function statistiques(Request $request)
    {
        $donnees = $this->preparerStatistiques($request);

        if ($donnees instanceof \Illuminate\Http\RedirectResponse) {
            return $donnees;
        }

        return view('clients.statistiques', $donnees);
    }

    public function printStatistiques(Request $request)
    {
        $donnees = $this->preparerStatistiques($request);

        if ($donnees instanceof \Illuminate\Http\RedirectResponse) {
            return $donnees;
        }

        $boutique = ! empty($donnees['filtres']['boutique_id'])
            ? $donnees['boutiques']->firstWhere('id', (int) $donnees['filtres']['boutique_id'])
            : null;

        $annee = $this->anneeBilan($donnees['filtres']);
        $anneePassee = $annee === ((int) now()->year - 1);

        $pdf = Pdf::loadView('clients.print_statistiques', [
            'lignes' => $donnees['lignes'],
            'totaux' => $donnees['totaux'],
            'filtres' => $donnees['filtres'],
            'boutique' => $boutique,
            'annee' => $annee,
            'anneePassee' => $anneePassee,
            'graphiqueRepartition' => $donnees['lignes']->isNotEmpty()
                ? StatistiquesClientPdf::repartition($donnees['totaux'])
                : null,
            'graphiqueVersements' => $donnees['lignes']->isNotEmpty()
                ? StatistiquesClientPdf::versements($donnees['lignes'])
                : null,
            'graphiqueMois' => $donnees['lignes']->isNotEmpty()
                ? StatistiquesClientPdf::meilleursMois($donnees['moisLivres'])
                : null,
        ])->setPaper('a4', 'landscape');

        $nomBoutique = $boutique?->nom ? '_'.preg_replace('/[^A-Za-z0-9]+/', '_', $boutique->nom) : '';

        return $pdf->stream('Bilan_'.$annee.$nomBoutique.'.pdf');
    }

    /**
     * @param  array{date_debut?: string, date_fin?: string}  $filtres
     */
    private function anneeBilan(array $filtres): int
    {
        if (! empty($filtres['date_fin'])) {
            return (int) substr((string) $filtres['date_fin'], 0, 4);
        }

        if (! empty($filtres['date_debut'])) {
            return (int) substr((string) $filtres['date_debut'], 0, 4);
        }

        return (int) now()->year - 1;
    }

    /**
     * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
     */
    private function preparerStatistiques(Request $request)
    {
        $dateDebutDefaut = Commande::query()->min('date_reception');
        $dateDebutDefaut = $dateDebutDefaut ? substr((string) $dateDebutDefaut, 0, 10) : '';

        if (! $request->exists('date_debut') && $dateDebutDefaut !== '') {
            $request->merge(['date_debut' => $dateDebutDefaut]);
        }

        foreach (['date_debut', 'date_fin'] as $champDate) {
            $valeur = trim((string) $request->get($champDate, ''));
            if ($valeur === '') {
                continue;
            }
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $valeur, $parties)) {
                if (! checkdate((int) $parties[2], (int) $parties[1], (int) $parties[3])) {
                    return redirect()
                        ->route('clients.statistiques')
                        ->with('error', 'La date doit être au format jj/mm/aaaa.');
                }
                $request->merge([$champDate => $parties[3].'-'.$parties[2].'-'.$parties[1]]);
            }
        }

        $validated = $request->validate([
            'boutique_id' => 'nullable|integer|exists:boutiques,id',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date',
        ]);

        if (! empty($validated['date_debut']) && ! empty($validated['date_fin']) && $validated['date_fin'] < $validated['date_debut']) {
            return redirect()
                ->route('clients.statistiques', $request->except('date_fin'))
                ->with('error', 'La date de fin doit être supérieure ou égale à la date de début.');
        }

        $clientsActifs = Utilisateur::clients()
            ->where('statut_compte', 1)
            ->whereNotNull('boutique_id');

        $boutiques = Boutique::query()
            ->whereIn('id', (clone $clientsActifs)->pluck('boutique_id'))
            ->orderBy('nom')
            ->get();

        $clientsQuery = Utilisateur::clients()
            ->with('boutique')
            ->where('statut_compte', 1)
            ->orderBy('nom')
            ->orderBy('prenoms');

        if (! empty($validated['boutique_id'])) {
            $clientsQuery->where('boutique_id', $validated['boutique_id']);
        }

        $clients = $clientsQuery->get();
        $clientIds = $clients->pluck('id');

        $statsQuery = Commande::query()->whereIn('utilisateur_id', $clientIds);

        if (! empty($validated['date_debut'])) {
            $statsQuery->whereDate('date_reception', '>=', $validated['date_debut']);
        }

        if (! empty($validated['date_fin'])) {
            $statsQuery->whereDate('date_reception', '<=', $validated['date_fin']);
        }

        $stats = $clientIds->isEmpty()
            ? collect()
            : (clone $statsQuery)
                ->selectRaw("utilisateur_id,
                    COUNT(*) as recus,
                    SUM(CASE WHEN statut = 'Livré' THEN 1 ELSE 0 END) as livres,
                    SUM(CASE WHEN statut IN ('Non Livré', 'Retour', 'Retourné') THEN 1 ELSE 0 END) as non_livres,
                    SUM(CASE WHEN statut IN ('Retour', 'Retourné') THEN 1 ELSE 0 END) as retours,
                    SUM(CASE WHEN statut = 'Livré' THEN cout_global ELSE 0 END) as cout_global,
                    SUM(CASE WHEN statut = 'Livré' THEN cout_livraison ELSE 0 END) as cout_livraison,
                    SUM(CASE WHEN statut = 'Livré' THEN cout_reel ELSE 0 END) as cout_reel")
                ->groupBy('utilisateur_id')
                ->get()
                ->keyBy('utilisateur_id');

        $moisLivres = $clientIds->isEmpty()
            ? collect()
            : (clone $statsQuery)
                ->where('statut', 'Livré')
                ->where(function ($query) {
                    $query->whereNotNull('date_livraison')
                        ->orWhereNotNull('date_reception');
                })
                ->selectRaw("DATE_FORMAT(COALESCE(date_livraison, date_reception), '%Y-%m') as mois, COUNT(*) as total")
                ->groupByRaw("DATE_FORMAT(COALESCE(date_livraison, date_reception), '%Y-%m')")
                ->orderByDesc('total')
                ->orderByDesc('mois')
                ->limit(3)
                ->get()
                ->map(fn ($row) => [
                    'mois' => (string) $row->mois,
                    'total' => (int) $row->total,
                ])
                ->values();

        $lignes = $clients->map(function (Utilisateur $client) use ($stats) {
            $ligne = $stats->get($client->id);
            $recus = (int) ($ligne->recus ?? 0);
            $livres = (int) ($ligne->livres ?? 0);

            return [
                'client' => $client,
                'recus' => $recus,
                'livres' => $livres,
                'non_livres' => (int) ($ligne->non_livres ?? 0),
                'retours' => (int) ($ligne->retours ?? 0),
                'taux' => $recus > 0 ? round(($livres / $recus) * 100, 1) : 0,
                'cout_global' => (int) ($ligne->cout_global ?? 0),
                'cout_livraison' => (int) ($ligne->cout_livraison ?? 0),
                'cout_reel' => (int) ($ligne->cout_reel ?? 0),
            ];
        });

        $totaux = [
            'clients' => $lignes->count(),
            'actifs' => $clients->where('statut_compte', true)->count(),
            'inactifs' => $clients->where('statut_compte', false)->count(),
            'recus' => (int) $lignes->sum('recus'),
            'livres' => (int) $lignes->sum('livres'),
            'non_livres' => (int) $lignes->sum('non_livres'),
            'retours' => (int) $lignes->sum('retours'),
            'cout_global' => (int) $lignes->sum('cout_global'),
            'cout_livraison' => (int) $lignes->sum('cout_livraison'),
            'cout_reel' => (int) $lignes->sum('cout_reel'),
        ];
        $totaux['taux'] = $totaux['recus'] > 0 ? round(($totaux['livres'] / $totaux['recus']) * 100, 1) : 0;

        return [
            'lignes' => $lignes,
            'totaux' => $totaux,
            'moisLivres' => $moisLivres,
            'boutiques' => $boutiques,
            'filtres' => [
                'boutique_id' => $validated['boutique_id'] ?? '',
                'date_debut' => $validated['date_debut'] ?? '',
                'date_fin' => $validated['date_fin'] ?? '',
            ],
        ];
    }

    public function show(Request $request, Utilisateur $client)
    {
        if ($request->expectsJson()) {
            return response()->json($client->load('boutique'));
        }

        $client->load('boutique.gerant');

        $clientsTotal = Utilisateur::where('role', 'clients')->count();
        $clientsActifs = Utilisateur::where('role', 'clients')->where('statut_compte', 1)->count();
        $clientsInactifs = Utilisateur::where('role', 'clients')->where('statut_compte', 0)->count();
        $boutiquesTotal = Boutique::count();

        $avatarKey = $client->avatar ?: null;
        if (! $avatarKey || $avatarKey === 'default.jpg') {
            $avatarKey = 'utilisateurs/utilisateurs.png';
        } elseif (! str_contains($avatarKey, '/')) {
            $avatarKey = 'utilisateurs/'.$avatarKey;
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('r2');
        try {
            $avatarUrl = $disk->temporaryUrl($avatarKey, now()->addMinutes(30));
        } catch (\Exception $e) {
            $avatarUrl = $disk->url($avatarKey);
        }

        $boutiques = Boutique::query()
            ->withCount('utilisateurs')
            ->orderBy('nom')
            ->get();

        return view('clients.profile', compact(
            'client',
            'avatarUrl',
            'boutiques',
            'clientsTotal',
            'clientsActifs',
            'clientsInactifs',
            'boutiquesTotal'
        ));
    }

    public function store(Request $request)
    {
        $pin = (string) random_int(100000, 999999);

        $client = Utilisateur::create([
            'nom' => $request->nom,
            'prenoms' => $request->prenoms,
            'contact' => $request->contact,
            'login' => $request->login,
            'password' => hash('sha256', $request->password),
            'code_pin' => $pin,
            'role' => 'clients',
            'boutique_id' => $request->boutique_id,
            'statut_compte' => $request->statut_compte,
            'avatar' => 'utilisateurs/utilisateurs.png',
        ]);

        try {
            SmsService::sendPin($client->contact, $pin, $client->nom, $client->prenoms);
        } catch (\Throwable $e) {
            // On ne bloque pas la création si l'envoi SMS échoue
        }

        return redirect()->route('clients.index')->with('success', 'Client ajouté avec succès');
    }

    public function update(Request $request, Utilisateur $client)
    {
        $validated = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'prenoms' => 'sometimes|required|string|max:255',
            'contact' => 'sometimes|required|string|max:255',
            'boutique_id' => 'sometimes|nullable|integer|exists:boutiques,id',
            'statut_compte' => 'sometimes|nullable|boolean',
            'password' => 'sometimes|nullable|string|min:4',
            'avatar' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:2048',
            'redirect_to' => 'sometimes|nullable|string',
        ]);

        $data = [];

        if (array_key_exists('nom', $validated)) {
            $data['nom'] = $validated['nom'];
        }
        if (array_key_exists('prenoms', $validated)) {
            $data['prenoms'] = $validated['prenoms'];
        }
        if (array_key_exists('contact', $validated)) {
            $data['contact'] = $validated['contact'];
        }
        if (array_key_exists('boutique_id', $validated)) {
            $data['boutique_id'] = $validated['boutique_id'];
        }
        if (array_key_exists('statut_compte', $validated)) {
            $data['statut_compte'] = $validated['statut_compte'];
        }

        if (! empty($validated['password'] ?? null)) {
            $data['password'] = hash('sha256', $validated['password']);
        }

        if ($request->hasFile('avatar')) {
            $store = app(R2ImageStore::class);
            $data['avatar'] = $store->store($request->file('avatar'), 'utilisateurs');
            $store->deleteCustom($client->avatar);
        }

        if (! empty($data)) {
            $client->update($data);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            return redirect()->to($redirectTo)->with('success', 'Client modifié avec succès');
        }

        return redirect()->route('clients.index')->with('success', 'Client modifié avec succès');
    }

    public function destroy(Utilisateur $client)
    {
        if ($client->role !== 'clients') {
            abort(404);
        }

        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client supprimé avec succès');
    }

    public function resendSms(Utilisateur $client)
    {
        if ($client->role !== 'clients') {
            abort(404);
        }

        $pin = (string) random_int(100000, 999999);
        $client->update(['code_pin' => $pin]);

        try {
            SmsService::sendPin($client->contact, $pin, $client->nom, $client->prenoms);
        } catch (\Throwable $e) {
            return redirect()
                ->route('clients.index')
                ->with('error', "Echec d'envoi du SMS");
        }

        return redirect()
            ->route('clients.index')
            ->with('success', 'SMS renvoyé avec succès');
    }
}
