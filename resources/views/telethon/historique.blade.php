@extends('layouts.telethon')

@section('titre', 'Historique des actions')

@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss'])
@endpushonce

@section('content')

<div class="dashboard-page">

    <div class="dashboard-header">
        <h1>Historique des actions</h1>

        <div class="user-actions">
            <a href="{{ route('telethon.dashboard') }}" class="btn btn-secondary">Tableau de bord</a>
        </div>
    </div>

    <div class="dashboard-card">

        <form method="GET" action="{{ route('telethon.historique') }}">
            <div class="filters-section">
                <div class="form-group">
                    <label for="admin">Filtrer par admin :</label>
                    <select name="admin" id="admin" class="form-control" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->uid }}" @selected($filtre === $admin->uid)>
                                {{ $admin->prenom }} {{ $admin->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <noscript><button type="submit" class="btn btn-primary">Filtrer</button></noscript>
        </form>

        <div class="table-container">
            <table class="table-objectifs">
                <thead>
                    <tr><th>Heure</th><th>Admin</th><th>Action</th><th>Détail</th></tr>
                </thead>
                <tbody>
                    @forelse($lignes as $ligne)
                        <tr>
                            <td>{{ $ligne->created_at?->timezone('Europe/Paris')->format('d/m H:i') }}</td>
                            <td>{{ $ligne->admin_nom }}</td>
                            <td>{{ $ligne->libelle() }}</td>
                            <td>{{ $ligne->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Aucune action enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-section">
            {{ $lignes->links() }}
        </div>

    </div>

</div>

@endsection
