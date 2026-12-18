<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dnevnik aktivnosti korisnika za admina: otvorene stranice, unosi, izmjene, brisanja, prijave. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivnosti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();      // tko je radio (savjetnik kad radi kod klijenta)
            $table->foreignId('gospodarstvo_id')->nullable()->constrained('users')->nullOnDelete(); // čiji su podaci, ako nije isti korisnik
            $table->string('vrsta', 20);          // stranica, izvoz, unos, izmjena, brisanje, prijava, registracija
            $table->string('modul', 40)->nullable();
            $table->string('opis', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('predmet_tip', 40)->nullable();
            $table->unsignedBigInteger('predmet_id')->nullable();
            $table->string('uredaj', 10)->nullable();   // app, mobitel, racunalo
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['vrsta', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivnosti');
    }
};
