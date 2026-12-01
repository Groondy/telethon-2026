<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class points_telethon extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'points_telethon';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_uid',
        'nb_points',
        'justificatif',
        'payant',
        'admin_uid',
    ];

    protected $casts = [
        'payant' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uid', 'uid');
    }

    // Admin qui a ajouté ces points (NULL pour les points ajoutés avant le suivi des admins)
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_uid', 'uid');
    }
}
