<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Comptes admins individuels : codes d'invitation à usage unique (seul le haché est stocké),
// historique des actions des admins, et auteur de chaque ajout de points (NULL pour les anciens).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codes_admin', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->string('code_hash', 64)->unique();
            $table->foreignUuid('user_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->timestamp('utilise_le')->nullable();
            $table->timestamp('annule_le')->nullable();
            $table->timestamps();
        });

        Schema::create('historique_admin', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->foreignUuid('admin_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->string('admin_nom');
            $table->string('action', 50);
            $table->text('description');
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::table('points_telethon', function (Blueprint $table) {
            $table->foreignUuid('admin_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('points_telethon', function (Blueprint $table) {
            $table->dropForeign(['admin_uid']);
            $table->dropColumn('admin_uid');
        });
        Schema::dropIfExists('historique_admin');
        Schema::dropIfExists('codes_admin');
    }
};
