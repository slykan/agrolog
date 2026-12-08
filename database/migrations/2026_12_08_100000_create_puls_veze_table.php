<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** ID posjetitelja iz Pulsa (p.js data-veza) uz prijavljenog korisnika, da Puls uz posjet pokaže tko je to. */
    public function up(): void
    {
        Schema::create('puls_veze', function (Blueprint $t) {
            $t->string('puls_id', 64)->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puls_veze');
    }
};
