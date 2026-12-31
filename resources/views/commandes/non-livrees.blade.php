@extends('layout.main')

@section('title', 'Commandes Non Livrées')
@section('page_title', 'Commandes Non Livrées')

@section('content')
<div class="container-fluid">
        <div class="card mb-3">
          <div class="card-body">
            <form method="GET" action="{{ route('commandes.non-livrees') }}" class="row align-items-end">
              <div class="col-md-3 mb-2">
                <label class="font-weight-bold">Boutique</label>
                <select name="boutique_id" class="form-control">
                  <option value="">Toutes les boutiques</option>
                  @foreach($boutiques as $boutique)
                    <option value="{{ $boutique->id }}" {{ (string) ($filtres['boutique_id'] ?? '') === (string) $boutique->id ? 'selected' : '' }}>{{ $boutique->nom }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label class="font-weight-bold">Livreur</label>
                <select name="livreur_id" class="form-control">
                  <option value="">Tous les livreurs</option>
                  <option value="sans" {{ ($filtres['livreur_id'] ?? '') === 'sans' ? 'selected' : '' }}>Sans livreur attribué</option>
                  @foreach($livreurs as $livreur)
                    <option value="{{ $livreur->id }}" {{ (string) ($filtres['livreur_id'] ?? '') === (string) $livreur->id ? 'selected' : '' }}>{{ trim($livreur->nom . ' ' . $livreur->prenoms) }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-2 mb-2">
                <label class="font-weight-bold">Commune</label>
                <input type="text" name="commune" class="form-control" list="listeCommunes" placeholder="Toutes" value="{{ $filtres['commune'] ?? '' }}">
                <datalist id="listeCommunes">
                  @foreach($communes as $commune)
                    <option value="{{ $commune }}"></option>
                  @endforeach
                </datalist>
              </div>
              <div class="col-md-2 mb-2">
                <label class="font-weight-bold">Réception du</label>
                <input type="date" name="date_debut" class="form-control" value="{{ $filtres['date_debut'] ?? '' }}">
              </div>
              <div class="col-md-2 mb-2">
                <label class="font-weight-bold">Réception au</label>
                <input type="date" name="date_fin" class="form-control" value="{{ $filtres['date_fin'] ?? '' }}">
              </div>
              <div class="col-12 mb-2 d-flex" style="gap: 8px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i> Filtrer</button>
                <a href="{{ route('commandes.non-livrees') }}" class="btn btn-light border">Réinitialiser</a>
              </div>
            </form>
            <form method="GET" action="{{ route('commandes.non-livrees.print') }}" target="_blank" class="mt-2">
              <input type="hidden" name="boutique_id" value="{{ $filtres['boutique_id'] ?? '' }}">
              <input type="hidden" name="livreur_id" value="{{ $filtres['livreur_id'] ?? '' }}">
              <input type="hidden" name="commune" value="{{ $filtres['commune'] ?? '' }}">
              <input type="hidden" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}">
              <input type="hidden" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}">
              <button type="submit" class="btn btn-danger">
                <i class="fas fa-file-pdf mr-1"></i> Imprimer en PDF
              </button>
              <small class="text-muted ml-2">Le PDF reprend les filtres actuellement appliqués.</small>
            </form>
          </div>
        </div>

        <!-- Main row -->
          <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header bg-warning">
                <h3 class="card-title"><i class="fas fa-clock"></i> Commandes Non Livrées</h3>
                <div class="card-tools">
                  <div class="input-group input-group-sm" style="width: 150px;">
                    <input type="text" name="table_search" class="form-control float-right" placeholder="Search">
                    <div class="input-group-append">
                      <button type="submit" class="btn btn-default">
                        <i class="fas fa-search"></i>
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card-body table-responsive p-0">
                <table class="table table-striped">
                  <thead>
                    <tr>
                      <th style="width: 350px;">Communes</th>
                      <th>Coût Global</th>
                      <th>Livraison</th>
                      <th>Côut réel</th>
                      <th>Boutique</th>
                      <th>Livreur</th>
                      <th>Statut</th>
                      <th>Date réception</th>
                      <th>Date Retour</th>
                      <th>Actions</th>
                    </tr>
                  </thead>

                  <tbody>
                    @forelse($commandes as $commande)
                    <tr>
                      <td>{{ $commande->communes }}</td>
                      <td>{{ number_format($commande->cout_global, 0, ',', ' ') }} </td>
                      <td>{{ number_format($commande->cout_livraison, 0, ',', ' ') }} </td>
                      <td>{{ number_format($commande->cout_reel, 0, ',', ' ') }}</td>
                      <td>{{ $commande->client->boutique->nom ?? 'N/A' }}</td>
                      <td>
                        @if($commande->livreur)
                          {{ $commande->livreur->nom }} {{ $commande->livreur->prenoms }}
                        @else
                          <span class="badge badge-warning">Pas de livreur attribué</span>
                        @endif
                      </td>
                      <td><span class="badge badge-danger">{{ $commande->statut }}</span></td>
                      <td>{{ $commande->date_reception ? $commande->date_reception->format('d-m-Y') : 'N/A' }}</td>
                      <td>
                        @if($commande->date_retour)
                          {{ $commande->date_retour->format('d-m-Y') }}
                        @else
                          <span class="badge badge-secondary">Colis pas encore retourné</span>
                        @endif
                      </td>
                      <td>
                        @if($commande->date_retour)
                          <button class="btn btn-sm btn-secondary" disabled><i class="fas fa-undo"></i> Retourné le colis</button>
                        @else
                          <button
                            type="button"
                            class="btn btn-sm btn-warning js-retour-colis"
                            data-toggle="modal"
                            data-target="#modalRetourColis"
                            data-action="{{ route('commandes.update', $commande) }}"
                            data-commune="{{ $commande->communes }}"
                            data-boutique="{{ $commande->client->boutique->nom ?? 'N/A' }}"
                            data-livreur="{{ $commande->livreur ? trim($commande->livreur->nom.' '.$commande->livreur->prenoms) : 'Pas de livreur attribué' }}"
                            data-montant="{{ number_format((int) $commande->cout_global, 0, ',', ' ') }}"
                            data-reception="{{ $commande->date_reception ? $commande->date_reception->format('d/m/Y') : 'N/A' }}">
                            <i class="fas fa-undo"></i> Retourné le colis
                          </button>
                        @endif
                      </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="10" class="text-center">Aucune commande non livrée trouvée</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              <div class="card-footer bg-secondary">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="text-white small">
                    Affichage de {{ $commandes->firstItem() ?? 0 }} à {{ $commandes->lastItem() ?? 0 }} sur {{ $commandes->total() }} entrées
                  </div>
                  <div class="d-flex align-items-center">
                    @if ($commandes->onFirstPage())
                      <button class="btn btn-primary btn-sm mr-1" disabled><i class="fas fa-chevron-left"></i></button>
                    @else
                      <a href="{{ $commandes->previousPageUrl() }}" class="btn btn-primary btn-sm mr-1"><i class="fas fa-chevron-left"></i></a>
                    @endif
                    <span class="text-white mx-2">{{ $commandes->currentPage() }}/{{ $commandes->lastPage() }}</span>
                    @if ($commandes->hasMorePages())
                      <a href="{{ $commandes->nextPageUrl() }}" class="btn btn-primary btn-sm mr-3"><i class="fas fa-chevron-right"></i></a>
                    @else
                      <button class="btn btn-primary btn-sm mr-3" disabled><i class="fas fa-chevron-right"></i></button>
                    @endif
                    <form action="{{ route('commandes.non-livrees') }}" method="GET" class="d-flex align-items-center">
                      <input type="hidden" name="boutique_id" value="{{ $filtres['boutique_id'] ?? '' }}">
                      <input type="hidden" name="livreur_id" value="{{ $filtres['livreur_id'] ?? '' }}">
                      <input type="hidden" name="commune" value="{{ $filtres['commune'] ?? '' }}">
                      <input type="hidden" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}">
                      <input type="hidden" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}">
                      <span class="text-white mr-2">Afficher :</span>
                      <select name="per_page" class="form-control form-control-sm" style="width: 70px;">
                        <option value="15" {{ request('per_page', 20) == 15 ? 'selected' : '' }}>15</option>
                        <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                        <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100</option>
                      </select>
                      <button type="submit" class="btn btn-primary btn-sm ml-2">Valider</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

<div class="modal fade" id="modalRetourColis" tabindex="-1" role="dialog" aria-labelledby="modalRetourColisTitre" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-warning border-0">
        <h5 class="modal-title" id="modalRetourColisTitre">
          <i class="fas fa-undo mr-2"></i>Confirmer le retour du colis
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-3">Ce colis passera au statut <strong>Retour</strong> et la date de retour sera celle d'aujourd'hui. Vous resterez sur cette liste.</p>
        <div class="border rounded p-3 bg-light">
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Commune</span><strong id="retourCommune">—</strong></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Boutique</span><strong id="retourBoutique">—</strong></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Livreur</span><strong id="retourLivreur">—</strong></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Coût global</span><strong id="retourMontant">—</strong></div>
          <div class="d-flex justify-content-between"><span class="text-muted">Date de réception</span><strong id="retourReception">—</strong></div>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-light border" data-dismiss="modal">Annuler</button>
        <form id="formRetourColis" method="POST" action="#">
          @csrf
          @method('PUT')
          <input type="hidden" name="statut" value="Retour">
          <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
          <button type="submit" class="btn btn-warning">
            <i class="fas fa-undo mr-1"></i> Confirmer le retour
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

@endsection

@section('scripts')
<script>
$(function () {
  $(document).on('click', '.js-retour-colis', function () {
    var bouton = $(this);
    $('#formRetourColis').attr('action', bouton.data('action'));
    $('#retourCommune').text(bouton.data('commune') || '—');
    $('#retourBoutique').text(bouton.data('boutique') || '—');
    $('#retourLivreur').text(bouton.data('livreur') || '—');
    $('#retourMontant').text((bouton.data('montant') || '0') + ' XOF');
    $('#retourReception').text(bouton.data('reception') || '—');
  });

  $('#formRetourColis').on('submit', function () {
    $(this).find('button[type=submit]')
      .prop('disabled', true)
      .html('<i class="fas fa-spinner fa-spin mr-1"></i> Enregistrement...');
  });
});
</script>
@endsection
