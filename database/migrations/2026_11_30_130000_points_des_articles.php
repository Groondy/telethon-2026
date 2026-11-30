<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Téléthon : points des articles alignés sur leur prix (100 points = 1 €).
return new class extends Migration
{
    public function up(): void
    {
        DB::table('item_ventes')->where('label', 'Crêpe')->update(['value' => '200', 'prix' => '2']);
        DB::table('item_ventes')->where('label', 'Gaufre')->update(['value' => '200', 'prix' => '2']);
        DB::table('item_ventes')->where('label', 'Bonbon')->update(['value' => '50', 'prix' => '0.5']);
    }

    public function down(): void
    {
        DB::table('item_ventes')->where('label', 'Crêpe')->update(['value' => '150', 'prix' => '2']);
        DB::table('item_ventes')->where('label', 'Gaufre')->update(['value' => '100', 'prix' => '2']);
        DB::table('item_ventes')->where('label', 'Bonbon')->update(['value' => '50', 'prix' => '2']);
    }
};
