<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // analiza tla po parceli (ARKOD); vrijedi 4 godine, podsjetnik u zvonu i pushem prije isteka (App\Models\AnalizaTla)
        Schema::create('analize_tla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parcela_id')->constrained('parcele')->cascadeOnDelete();
            $table->date('datum');                               // datum uzorkovanja / analize
            $table->string('laboratorij', 150)->nullable();
            $table->string('oznaka_uzorka', 60)->nullable();
            $table->decimal('ph_kcl', 4, 2)->nullable();
            $table->decimal('ph_h2o', 4, 2)->nullable();
            $table->decimal('humus', 5, 2)->nullable();          // %
            $table->decimal('p2o5', 7, 2)->nullable();           // mg/100 g (AL)
            $table->decimal('k2o', 7, 2)->nullable();            // mg/100 g (AL)
            $table->decimal('n_ukupni', 5, 3)->nullable();       // %
            $table->decimal('caco3', 5, 2)->nullable();          // %
            $table->string('napomena', 1000)->nullable();
            $table->timestamps();
            $table->index(['parcela_id', 'datum']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analize_tla');
    }
};
