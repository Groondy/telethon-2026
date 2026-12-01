<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// Code d'invitation d'un organisateur : seul le SHA-256 du code normalisé est stocké (voir App\Support\CodesAdmin)
class CodeAdmin extends Model
{
    use HasUuids;

    protected $table = 'codes_admin';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['code_hash'];

    protected $casts = [
        'utilise_le' => 'datetime',
        'annule_le' => 'datetime',
    ];

    /** Codes ni utilisés ni annulés. */
    public function scopeUtilisables(Builder $query): Builder
    {
        return $query->whereNull('utilise_le')->whereNull('annule_le');
    }
}
