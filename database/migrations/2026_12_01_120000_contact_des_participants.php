<?php

use App\Support\Telephone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Téléthon : le téléphone devient un champ libre « Comment te contacter ? » (numéro, e-mail…).
// Les numéros déjà saisis y sont recopiés ; l'ancienne colonne num_tel n'est plus utilisée.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('contact')->nullable();
        });

        foreach (DB::table('users')->whereNotNull('num_tel')->get(['uid', 'num_tel']) as $user) {
            DB::table('users')->where('uid', $user->uid)->update(['contact' => Telephone::afficher($user->num_tel)]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('contact');
        });
    }
};
