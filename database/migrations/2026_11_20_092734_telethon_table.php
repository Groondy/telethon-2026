<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('item_ventes', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->string('label');
            $table->string('value');
            $table->string('prix');
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->string('label');
            $table->string('couleur');
            $table->timestamps();
        });

        Schema::create('points_telethon', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->foreignUuid('user_uid')->constrained('users', 'uid')->onDelete('cascade');
            $table->integer('nb_points');
            $table->string('justificatif');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('team_uid')->nullable()->constrained('teams', 'uid')->onDelete('cascade');
        });


        Schema::create('donations', function(Blueprint $t){
            $t->id();
            $t->decimal('amount',10,2);
            $t->timestamps();
        });
        Schema::create('goals', function(Blueprint $t){
            $t->id();
            $t->string('title');
            $t->text('description')->nullable();
            $t->integer('somme')->default(100);
            $t->boolean('completed')->default(false);
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('points_telethon');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('item_ventes');
    }
};
