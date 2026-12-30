<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Procjena potpora po godini: postavke koje AgroLog ne zna iz evidencije (mladi poljoprivrednik, prava, grla, ANC, eko opcije). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('potpore_procjene', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('godina');
            $t->json('postavke')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'godina']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('potpore_procjene');
    }
};
