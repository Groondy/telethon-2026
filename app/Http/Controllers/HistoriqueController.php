<?php

namespace App\Http\Controllers;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Page « Historique » : qui a fait quoi et quand, visible par tous les admins
class HistoriqueController extends Controller
{
    public function index(Request $request)
    {
        // Même contrôle que le dashboard : 403 sans connexion, 404 si pas admin Téléthon
        $admin = Auth::user();
        if (!$admin) abort(403);
        $admin->organizerWithinEntities()->where('uid', 'telethon')->firstOrFail();

        $filtre = (string) $request->query('admin', '');

        $lignes = HistoriqueAdmin::query()
            ->when($filtre !== '', fn ($requete) => $requete->where('admin_uid', $filtre))
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        // Admins ayant au moins une action (y compris ceux dont l'accès a été retiré)
        $admins = User::whereIn('uid', HistoriqueAdmin::query()->whereNotNull('admin_uid')->select('admin_uid'))
            ->orderBy('prenom')->orderBy('nom')->get();

        return view('telethon.historique', compact('lignes', 'admins', 'filtre'));
    }
}
