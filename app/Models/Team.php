<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\DB;

class Team extends Model
{
    use HasUuids;

    protected $table = 'teams';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'label',
        'couleur',
    ];


    public function users(){
        return $this->hasMany(User::class, 'team_uid', 'uid');
    }

    public function pointsTelethon()
    {
        return $this->hasManyThrough(
            points_telethon::class,
            User::class,
            'team_uid', // Clé étrangère sur users
            'user_uid', // Clé étrangère sur points_telethon
            'uid',      // Clé locale sur teams
            'uid'       // Clé locale sur users
        );
    }

    public static function getSmallestTeams()
    {
        // Seuls les participants comptent : les organisateurs (rôle sur l'entité "telethon") sont ignorés
        $admins = DB::table('roles')->where('entite_uid', 'telethon')->select('user_uid');

        $teamCounts = DB::table('teams')
            ->leftJoin('users', function ($join) use ($admins) {
                $join->on('teams.uid', '=', 'users.team_uid')
                    ->whereNotIn('users.uid', $admins);
            })
            ->select(
                'teams.uid',
                'teams.couleur',
                DB::raw('COUNT(users.uid) as total')
            )
            ->groupBy('teams.uid', 'teams.couleur')
            ->get();

        $minimum = $teamCounts->min('total');

        return $teamCounts->where('total', $minimum);
    }
}
