<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Un ajout de points est « payant » s'il correspond à de l'argent (achat, don) : 100 points = 1 €.
// Les activités rapportent des points sans argent. Les points déjà enregistrés restent payants.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('points_telethon', function (Blueprint $table) {
            $table->boolean('payant')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('points_telethon', function (Blueprint $table) {
            $table->dropColumn('payant');
        });
    }
};
