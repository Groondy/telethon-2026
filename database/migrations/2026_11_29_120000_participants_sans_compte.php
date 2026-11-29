<?php

use App\Support\Telephone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Téléthon : les participants n'ont pas de compte (pas d'e-mail), ils sont identifiés par leur téléphone.
return new class extends Migration
{
    public function up(): void
    {
        // Les anciens numéros étaient saisis librement : on les normalise avant l'index unique.
        // Un numéro déjà pris une fois normalisé est retiré (mis à null) pour ne pas bloquer la migration.
        $vus = [];
        foreach (DB::table('users')->whereNotNull('num_tel')->orderBy('created_at')->orderBy('uid')->get(['uid', 'num_tel']) as $user) {
            $numero = Telephone::normaliser($user->num_tel);
            if ($numero !== null && isset($vus[$numero])) {
                $numero = null;
            }
            if ($numero !== null) {
                $vus[$numero] = true;
            }
            DB::table('users')->where('uid', $user->uid)->update(['num_tel' => $numero]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('num_tel');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['num_tel']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
