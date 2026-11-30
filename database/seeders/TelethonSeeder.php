<?php

namespace Database\Seeders;

use App\Models\Donation;
use App\Models\Goal;
use App\Models\User;
use App\Models\Team;
use App\Models\points_telethon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TelethonSeeder extends Seeder
{
    public function run(): void
    {
        // ARTICLES EN VENTE
        $items = [
            // 100 points = 1 € ; prix 0 = activité (des points sans argent)
            ['label' => 'Crêpe', 'value' => '200', 'prix' => '2'],
            ['label' => 'Gaufre', 'value' => '200', 'prix' => '2'],
            ['label' => 'Bonbon', 'value' => '50', 'prix' => '0.5'],
        ];

        foreach ($items as $item) {
            \DB::table('item_ventes')->updateOrInsert(
                ['label' => $item['label']],
                [
                    'uid' => (string) Str::uuid(),
                    ...$item,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        // ÉQUIPES
        $teamsData = [
            ['uid' => 'e1','label' => 'Etchebest', 'couleur' => '#ff815a'],
            ['uid' => 'e2','label' => 'Nabilla', 'couleur' => '#ef6bbf'],
            ['uid' => 'e3','label' => 'Père Fouras', 'couleur' => '#70c247'],
            ['uid' => 'e4','label' => 'Lepers', 'couleur' => '#3333aa'],
        ];

        $teams = [];

        foreach ($teamsData as $teamData) {
            $teams[] = Team::updateOrCreate(
                ['uid' => $teamData['uid']],
                [
                    'label' => $teamData['label'],
                    'couleur' => $teamData['couleur'],
                ]
            );
        }



        Goal::updateOrCreate(
            [
                'title' => 'test1',
                'description' => "des 1",
                'somme' => 50,
                'completed' => false,
            ]
        );


        Goal::updateOrCreate(
            [
                'title' => 'test2',
                'description' => "des 2",
                'somme' => 150,
                'completed' => false,
            ]
        );


        Goal::updateOrCreate(
            [
                'title' => 'test3',
                'description' => "des 3",
                'somme' => 30,
                'completed' => false,
            ]
        );

        Goal::updateOrCreate(
            [
                'title' => 'test4',
                'description' => "des 4",
                'somme' => 250,
                'completed' => false,
            ]
        );


    }
}
