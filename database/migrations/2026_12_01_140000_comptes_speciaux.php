<?php

use App\Support\ComptesSpeciaux;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Téléthon : comptes « Téléthon » (hors équipe) et « Équipe <nom> », non classés (voir ComptesSpeciaux).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('compte_special')->default(false);
        });

        ComptesSpeciaux::creer();
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('users')->where('compte_special', true)->delete();
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('compte_special');
        });
    }
};
