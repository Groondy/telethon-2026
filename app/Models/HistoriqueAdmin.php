<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// Une action d'admin : qui (admin_uid + nom au moment de l'action), quoi (action + description lisible), quand.
// La description est écrite en clair pour rester lisible si le participant, l'article ou l'admin disparaît.
class HistoriqueAdmin extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    public const LIBELLES = [
        'points.ajout' => 'Points',
        'participant.ajout' => 'Participant ajouté',
        'participant.modification' => 'Participant modifié',
        'participant.suppression' => 'Participant supprimé',
        'dons.modification' => 'Dons',
        'objectif.ajout' => 'Objectif ajouté',
        'objectif.modification' => 'Objectif modifié',
        'objectif.suppression' => 'Objectif supprimé',
        'article.ajout' => 'Article ajouté',
        'article.modification' => 'Article modifié',
        'article.suppression' => 'Article supprimé',
        'admin.inscription' => 'Compte admin créé',
    ];

    protected $table = 'historique_admin';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['admin_uid', 'admin_nom', 'action', 'description'];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_uid', 'uid');
    }

    public function libelle(): string
    {
        return self::LIBELLES[$this->action] ?? $this->action;
    }
}
