<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Recenzije korisnika: jedna po korisniku, na naslovnoj tek nakon odobrenja. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recenzije', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('ocjena');           // 1–5 (biljke)
            $table->text('tekst');
            $table->string('potpis', 150);                  // naziv gospodarstva u trenutku pisanja
            $table->string('mjesto', 100)->nullable();
            $table->timestamp('odobreno_at')->nullable();
            $table->timestamp('skriveno_at')->nullable();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('recenzija_kasnije_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recenzije');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('recenzija_kasnije_at'));
    }
};
