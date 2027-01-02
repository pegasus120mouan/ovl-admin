@extends('layout.main')

@section('title', 'Statistiques clients')
@section('page_title', 'Statistiques clients')

@section('content')
<div class="container-fluid">
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3>{{ $totaux['clients'] }}</h3>
          <p>Clients actifs</p>
        </div>
        <div class="icon"><i class="fas fa-users"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3>{{ $totaux['livres'] }}</h3>
          <p>Colis livrés</p>
        </div>
        <div class="icon"><i class="fas fa-check"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3>{{ $totaux['non_livres'] }}</h3>
          <p>Colis non livrés</p>
        </div>
        <div class="icon"><i class="fas fa-clock"></i></div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3>{{ number_format($totaux['cout_global'], 0, ',', ' ') }}</h3>
          <p>Montant global livré</p>
        </div>
        <div class="icon"><i class="fas fa-coins"></i></div>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('clients.statistiques') }}" class="row align-items-end">
        <div class="col-md-4 mb-2">
          <label class="font-weight-bold">Boutique</label>
          <select name="boutique_id" class="form-control">
            <option value="">Toutes les boutiques</option>
            @foreach($boutiques as $boutique)
              <option value="{{ $boutique->id }}" {{ (string) $filtres['boutique_id'] === (string) $boutique->id ? 'selected' : '' }}>{{ $boutique->nom }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2 mb-2">
          <label class="font-weight-bold">Réception du</label>
          <input type="text" name="date_debut" class="form-control js-date-fr" inputmode="numeric" placeholder="jj/mm/aaaa" maxlength="10" value="{{ $filtres['date_debut'] ? \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') : '' }}">
        </div>
        <div class="col-md-2 mb-2">
          <label class="font-weight-bold">Réception au</label>
          <input type="text" name="date_fin" class="form-control js-date-fr" inputmode="numeric" placeholder="jj/mm/aaaa" maxlength="10" value="{{ $filtres['date_fin'] ? \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') : '' }}">
        </div>
        <div class="col-md-3 mb-2 d-flex" style="gap: 8px;">
          <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i> Filtrer</button>
          <a href="{{ route('clients.statistiques', ['boutique_id' => '', 'date_debut' => '', 'date_fin' => '']) }}" class="btn btn-light border">Réinitialiser</a>
        </div>
      </form>
      <form method="GET" action="{{ route('clients.statistiques.print') }}" target="_blank" class="mt-2">
        <input type="hidden" name="boutique_id" value="{{ $filtres['boutique_id'] }}">
        <input type="hidden" name="date_debut" value="{{ $filtres['date_debut'] }}">
        <input type="hidden" name="date_fin" value="{{ $filtres['date_fin'] }}">
        <button type="submit" class="btn btn-danger">
          <i class="fas fa-file-pdf mr-1"></i> Exporter en PDF
        </button>
        <small class="text-muted ml-2">Le PDF reprend les filtres actuellement appliqués.</small>
      </form>
      <p class="text-muted mb-0 mt-2">Seuls les clients actifs sont affichés. Les montants portent sur les colis livrés reçus à partir de la date de début.</p>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title"><i class="fas fa-chart-bar"></i> Clients actifs</h3>
    </div>
    <div class="card-body table-responsive p-0">
      <table class="table table-striped table-hover mb-0">
        <thead>
          <tr>
            <th>Client</th>
            <th>Boutique</th>
            <th>Statut</th>
            <th class="text-right">Reçus</th>
            <th class="text-right">Livrés</th>
            <th class="text-right">Non livrés</th>
            <th class="text-right">Retours</th>
            <th class="text-right">Taux</th>
            <th class="text-right">Montant global</th>
            <th class="text-right">Gain livraison</th>
            <th class="text-right">Versements</th>
          </tr>
        </thead>
        <tbody>
          @forelse($lignes as $ligne)
            @php $client = $ligne['client']; @endphp
            <tr>
              <td>
                <a href="{{ route('clients.show', $client) }}">{{ trim($client->nom.' '.$client->prenoms) }}</a>
                <div class="text-muted small">{{ $client->contact }}</div>
              </td>
              <td>{{ $client->boutique->nom ?? 'Aucune' }}</td>
              <td>
                @if($client->statut_compte)
                  <span class="badge badge-success">Actif</span>
                @else
                  <span class="badge badge-danger">Inactif</span>
                @endif
              </td>
              <td class="text-right">{{ $ligne['recus'] }}</td>
              <td class="text-right text-success">{{ $ligne['livres'] }}</td>
              <td class="text-right text-danger">{{ $ligne['non_livres'] }}</td>
              <td class="text-right">{{ $ligne['retours'] }}</td>
              <td class="text-right">{{ number_format($ligne['taux'], 1, ',', ' ') }} %</td>
              <td class="text-right">{{ number_format($ligne['cout_global'], 0, ',', ' ') }}</td>
              <td class="text-right">{{ number_format($ligne['cout_livraison'], 0, ',', ' ') }}</td>
              <td class="text-right">{{ number_format($ligne['cout_reel'], 0, ',', ' ') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="11" class="text-center">Aucun client trouvé</td>
            </tr>
          @endforelse
        </tbody>
        @if($lignes->isNotEmpty())
          <tfoot>
            <tr class="font-weight-bold">
              <td colspan="3">Total</td>
              <td class="text-right">{{ $totaux['recus'] }}</td>
              <td class="text-right">{{ $totaux['livres'] }}</td>
              <td class="text-right">{{ $totaux['non_livres'] }}</td>
              <td class="text-right">{{ $totaux['retours'] }}</td>
              <td class="text-right">{{ number_format($totaux['taux'], 1, ',', ' ') }} %</td>
              <td class="text-right">{{ number_format($totaux['cout_global'], 0, ',', ' ') }}</td>
              <td class="text-right">{{ number_format($totaux['cout_livraison'], 0, ',', ' ') }}</td>
              <td class="text-right">{{ number_format($totaux['cout_reel'], 0, ',', ' ') }}</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
  document.querySelectorAll('.js-date-fr').forEach(function (champ) {
    champ.addEventListener('input', function () {
      var chiffres = champ.value.replace(/\D/g, '').slice(0, 8);
      var texte = chiffres;
      if (chiffres.length > 4) {
        texte = chiffres.slice(0, 2) + '/' + chiffres.slice(2, 4) + '/' + chiffres.slice(4);
      } else if (chiffres.length > 2) {
        texte = chiffres.slice(0, 2) + '/' + chiffres.slice(2);
      }
      champ.value = texte;
    });
  });
</script>
@endsection
