<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Téléthon : le bleu de l'équipe Lepers reprend exactement la couleur de son logo (logo_e4.png).
return new class extends Migration
{
    public function up(): void
    {
        DB::table('teams')->where('uid', 'e4')->where('couleur', '#4343ba')->update(['couleur' => '#3333aa']);
    }

    public function down(): void
    {
        DB::table('teams')->where('uid', 'e4')->where('couleur', '#3333aa')->update(['couleur' => '#4343ba']);
    }
};
