@extends('layout.main')

@section('title', 'Managers')
@section('page_title', $manager->nom . ' ' . $manager->prenoms)

@section('content')

<div class="container-fluid">
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner">
          <h3>{{ $managersTotal ?? 0 }}</h3>
          <p>Total Managers</p>
        </div>
        <div class="icon">
          <i class="fas fa-user-tag"></i>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-success">
        <div class="inner">
          <h3>{{ $managersActifs ?? 0 }}</h3>
          <p>Managers Actifs</p>
        </div>
        <div class="icon">
          <i class="fas fa-user-check"></i>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-warning">
        <div class="inner">
          <h3>{{ $managersInactifs ?? 0 }}</h3>
          <p>Managers Inactifs</p>
        </div>
        <div class="icon">
          <i class="fas fa-user-times"></i>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-6">
      <div class="small-box bg-danger">
        <div class="inner">
          <h3>{{ $managersAdmin ?? 0 }}</h3>
          <p>Managers admin</p>
        </div>
        <div class="icon">
          <i class="fas fa-user-shield"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-3">
      <div class="card card-primary card-outline">
        <div class="card-body box-profile">
          <div class="text-center">
            <img class="profile-user-img img-fluid img-circle"
                 id="managerAvatarPreview"
                 src="{{ $avatarUrl }}"
                 alt="Photo manager"
                 style="cursor: pointer;">
          </div>

          <form id="avatarForm" action="{{ route('users.managers.update', $manager) }}" method="POST" enctype="multipart/form-data" class="mt-2">
            @csrf
            @method('PUT')
            <input type="hidden" name="redirect_to" value="{{ route('users.managers.show', $manager) }}">
            <input type="file" name="avatar" id="managerAvatarInput" accept="image/*" class="d-none">

            <div id="avatarActions" class="mt-2" style="display: none;">
              <button type="submit" class="btn btn-primary btn-block">Mettre à jour la photo</button>
              <button type="button" id="cancelAvatarBtn" class="btn btn-default btn-block">Annuler</button>
            </div>
          </form>

          <h3 class="profile-username text-center">{{ $manager->nom }} {{ $manager->prenoms }}</h3>
          <p class="text-muted text-center">{{ $manager->contact }}</p>

          <ul class="list-group list-group-unbordered mb-3">
            <li class="list-group-item">
              <b>Login</b>
              <a class="float-right">{{ $manager->login }}</a>
            </li>
            <li class="list-group-item">
              <b>Type</b>
              <span class="float-right">
                @if ($manager->estManagerAdmin())
                  <span class="badge badge-danger">Manager admin</span>
                @else
                  <span class="badge badge-info">Manager</span>
                @endif
              </span>
            </li>
            <li class="list-group-item">
              <b>Statut</b>
              <a class="float-right">{{ $manager->statut_compte ? 'Actif' : 'Inactif' }}</a>
            </li>
            <li class="list-group-item">
              <b>Code app</b>
              <a class="float-right">{{ $manager->code_pin ?? '-' }}</a>
            </li>
          </ul>

          <button type="button" class="btn btn-warning btn-block mb-2" data-toggle="modal" data-target="#modalRegenererPin">
            <i class="fas fa-key mr-1"></i> Régénérer le code app
          </button>

          <a href="{{ route('users.managers') }}" class="btn btn-primary btn-block"><b>Retour</b></a>
        </div>
      </div>
    </div>

    <div class="col-md-9">
      <div class="card">
        <div class="card-header p-2">
          <ul class="nav nav-pills">
            <li class="nav-item"><a class="nav-link" href="#activity" data-toggle="tab">Changer le nom</a></li>
            <li class="nav-item"><a class="nav-link active" href="#settings" data-toggle="tab">Contact / Type / Statut</a></li>
            <li class="nav-item"><a class="nav-link" href="#password" data-toggle="tab">Changer le mot de passe</a></li>
          </ul>
        </div>
        <div class="card-body">
          @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
          @endif
          @if (session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
          @endif
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="tab-content">
            <div class="tab-pane" id="activity">
              <form action="{{ route('users.managers.update', $manager) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ route('users.managers.show', $manager) }}">

                <div class="form-group">
                  <label for="nom">Nom</label>
                  <input type="text" name="nom" id="nom" class="form-control" value="{{ old('nom', $manager->nom) }}" required>
                </div>

                <div class="form-group">
                  <label for="prenoms">Prénoms</label>
                  <input type="text" name="prenoms" id="prenoms" class="form-control" value="{{ old('prenoms', $manager->prenoms) }}" required>
                </div>

                <button type="submit" class="btn btn-primary">Valider</button>
              </form>
            </div>

            <div class="active tab-pane" id="settings">
              <form action="{{ route('users.managers.update', $manager) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ route('users.managers.show', $manager) }}">

                <div class="form-group">
                  <label for="contact">Contact</label>
                  <input type="text" name="contact" id="contact" class="form-control" value="{{ old('contact', $manager->contact) }}" maxlength="15" required>
                </div>

                <div class="form-group">
                  <label for="login">Login</label>
                  <input type="text" name="login" id="login" class="form-control" value="{{ old('login', $manager->login) }}" required>
                </div>

                <div class="form-group">
                  <label for="role">Type</label>
                  <select name="role" id="role" class="form-control" required>
                    <option value="manager" @selected(old('role', $manager->role) === 'manager')>Manager</option>
                    <option value="manager_admin" @selected(old('role', $manager->role) === 'manager_admin')>Manager admin (voit tout)</option>
                  </select>
                </div>

                <div class="form-group">
                  <label for="statut_compte">Statut</label>
                  <select name="statut_compte" id="statut_compte" class="form-control">
                    <option value="1" @selected((int) old('statut_compte', (int) $manager->statut_compte) === 1)>Actif</option>
                    <option value="0" @selected((int) old('statut_compte', (int) $manager->statut_compte) === 0)>Inactif</option>
                  </select>
                </div>

                <button type="submit" class="btn btn-primary">Modifier</button>
              </form>
            </div>

            <div class="tab-pane" id="password">
              <form action="{{ route('users.managers.update', $manager) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ route('users.managers.show', $manager) }}">

                <div class="form-group">
                  <label for="new_password">Nouveau mot de passe</label>
                  <div class="input-group">
                    <input type="password" name="password" id="new_password" class="form-control" placeholder="Saisir un nouveau mot de passe" minlength="4">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary" id="toggleNewPassword" aria-label="Afficher / masquer le mot de passe">
                        <i class="fas fa-eye" id="iconNewPassword"></i>
                      </button>
                    </div>
                  </div>
                  <small class="form-text text-muted">Mot de passe CRM (ovl-crm).</small>
                </div>

                <div class="form-group">
                  <label for="confirm_password">Confirmer le mot de passe</label>
                  <div class="input-group">
                    <input type="password" name="password_confirmation" id="confirm_password" class="form-control" placeholder="Confirmer le mot de passe" minlength="4">
                    <div class="input-group-append">
                      <button type="button" class="btn btn-outline-secondary" id="toggleConfirmPassword" aria-label="Afficher / masquer la confirmation">
                        <i class="fas fa-eye" id="iconConfirmPassword"></i>
                      </button>
                    </div>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary">Mettre à jour</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalRegenererPin" tabindex="-1" role="dialog" aria-labelledby="modalRegenererPinLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-warning">
        <h5 class="modal-title text-dark" id="modalRegenererPinLabel">
          <i class="fas fa-key mr-2"></i>Régénérer le code app
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-2">
          Un nouveau code à <strong>6 chiffres</strong> sera généré pour
          <strong>{{ $manager->prenoms }} {{ $manager->nom }}</strong>.
        </p>
        <p class="mb-0 text-muted">
          L’ancien code ne permettra plus de se connecter à l’application. Le nouveau code sera envoyé par SMS au
          <strong>{{ $manager->contact }}</strong> si possible.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Annuler</button>
        <form action="{{ route('users.managers.regenerate-pin', $manager) }}" method="POST" class="d-inline">
          @csrf
          <button type="submit" class="btn btn-warning">
            <i class="fas fa-sync-alt mr-1"></i> Confirmer
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var preview = document.getElementById('managerAvatarPreview');
    var input = document.getElementById('managerAvatarInput');
    var actions = document.getElementById('avatarActions');
    var cancelBtn = document.getElementById('cancelAvatarBtn');

    if (preview && input && actions && cancelBtn) {
      var originalSrc = preview.getAttribute('src');

      preview.addEventListener('click', function () {
        input.click();
      });

      input.addEventListener('change', function () {
        if (!input.files || !input.files[0]) {
          actions.style.display = 'none';
          preview.setAttribute('src', originalSrc);
          return;
        }

        var reader = new FileReader();
        reader.onload = function (e) {
          preview.setAttribute('src', e.target.result);
          actions.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
      });

      cancelBtn.addEventListener('click', function () {
        input.value = '';
        actions.style.display = 'none';
        preview.setAttribute('src', originalSrc);
      });
    }

    function bindToggle(inputId, buttonId, iconId) {
      var field = document.getElementById(inputId);
      var button = document.getElementById(buttonId);
      var icon = document.getElementById(iconId);
      if (!field || !button || !icon) return;

      button.addEventListener('click', function () {
        var isPassword = field.getAttribute('type') === 'password';
        field.setAttribute('type', isPassword ? 'text' : 'password');
        icon.classList.toggle('fa-eye', !isPassword);
        icon.classList.toggle('fa-eye-slash', isPassword);
      });
    }

    bindToggle('new_password', 'toggleNewPassword', 'iconNewPassword');
    bindToggle('confirm_password', 'toggleConfirmPassword', 'iconConfirmPassword');
  });
</script>

@endsection
