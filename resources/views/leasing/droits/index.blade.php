@extends('layout.main')

@section('title', 'Droits Leasing')
@section('page_title', 'Application Leasing — Droits managers')

@section('content')
<div class="container-fluid">
  @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if (session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
  @endif

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-user-lock mr-2"></i>Droits de l'application Leasing</h3>
          <div class="card-tools">
            <small class="text-muted">Le manager admin a toujours tous les droits.</small>
          </div>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-striped table-hover mb-0">
            <thead>
              <tr>
                <th>Manager</th>
                <th>Login</th>
                <th>Type</th>
                <th>Droits actifs</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($managers as $ligne)
                @php
                  $manager = $ligne['manager'];
                @endphp
                <tr>
                  <td>
                    <strong>{{ $manager->prenoms }} {{ $manager->nom }}</strong>
                    <div class="text-muted small">{{ $manager->contact }}</div>
                  </td>
                  <td>{{ $manager->login }}</td>
                  <td>
                    @if ($manager->estManagerAdmin())
                      <span class="badge badge-danger">Manager admin</span>
                    @else
                      <span class="badge badge-info">Manager</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge badge-{{ $ligne['actifs'] === $ligne['total'] ? 'success' : 'secondary' }}">
                      {{ $ligne['actifs'] }} / {{ $ligne['total'] }}
                    </span>
                  </td>
                  <td>
                    <a href="{{ route('leasing.droits.edit', $manager) }}" class="btn btn-sm btn-primary">
                      <i class="fas fa-sliders-h mr-1"></i>
                      {{ $manager->estManagerAdmin() ? 'Voir' : 'Configurer' }}
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted py-4">Aucun manager trouvé.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
