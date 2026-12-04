@extends('layout.main')

@section('title', 'Configurer droits Leasing')
@section('page_title', 'Droits Leasing — '.$manager->prenoms.' '.$manager->nom)

@section('content')
<div class="container-fluid">
  @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if (session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
  @endif

  <div class="mb-3">
    <a href="{{ route('leasing.droits.index') }}" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-arrow-left mr-1"></i> Retour
    </a>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="card card-outline card-primary">
        <div class="card-body">
          <h4 class="mb-1">{{ $manager->prenoms }} {{ $manager->nom }}</h4>
          <p class="text-muted mb-2">{{ $manager->login }} · {{ $manager->contact }}</p>
          @if ($manager->estManagerAdmin())
            <span class="badge badge-danger">Manager admin</span>
            <p class="mt-3 mb-0 text-muted small">
              Ce profil dispose automatiquement de tous les modules de l'application Leasing.
            </p>
          @else
            <span class="badge badge-info">Manager</span>
            <p class="mt-3 mb-0 text-muted small">
              Cochez uniquement les modules visibles et utilisables dans l'application mobile.
            </p>
          @endif
        </div>
      </div>
    </div>

    <div class="col-md-8">
      <form action="{{ route('leasing.droits.update', $manager) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-toggle-on mr-2"></i>Modules autorisés</h3>
          </div>
          <div class="card-body">
            @foreach ($groupes as $titre => $cles)
              <h5 class="text-muted text-uppercase small font-weight-bold mb-3 mt-2">{{ $titre }}</h5>
              <div class="row mb-3">
                @foreach ($cles as $cle)
                  <div class="col-md-6 mb-2">
                    <div class="custom-control custom-switch">
                      <input
                        type="checkbox"
                        class="custom-control-input"
                        id="droit_{{ $cle }}"
                        name="droits[{{ $cle }}]"
                        value="1"
                        @checked(!empty($droits[$cle]))
                        @disabled($lectureSeule)
                      >
                      <label class="custom-control-label" for="droit_{{ $cle }}">
                        {{ $labels[$cle] ?? $cle }}
                      </label>
                    </div>
                  </div>
                @endforeach
              </div>
              @if (! $loop->last)
                <hr>
              @endif
            @endforeach
          </div>
          <div class="card-footer d-flex justify-content-between">
            <a href="{{ route('leasing.droits.index') }}" class="btn btn-default">Annuler</a>
            @unless ($lectureSeule)
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Enregistrer les droits
              </button>
            @endunless
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
