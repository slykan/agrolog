<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** NDVI parcela iz Sentinel-2 (Copernicus): srednja vrijednost po danu snimanja bez oblaka. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ndvi_mjerenja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parcela_id')->constrained('parcele')->cascadeOnDelete();
            $table->date('datum');
            $table->decimal('srednji', 4, 3);
            $table->decimal('min', 4, 3)->nullable();
            $table->decimal('max', 4, 3)->nullable();
            $table->decimal('cisto', 3, 2)->nullable();   // udio parcele bez oblaka
            $table->timestamps();
            $table->unique(['parcela_id', 'datum']);
        });

        Schema::table('parcele', function (Blueprint $table) {
            $table->decimal('ndvi_zadnji', 4, 3)->nullable()->after('arhivirana_at');
            $table->date('ndvi_datum')->nullable()->after('ndvi_zadnji');
            $table->date('ndvi_dohvaceno_do')->nullable()->after('ndvi_datum');
            $table->timestamp('ndvi_upozoren_at')->nullable()->after('ndvi_dohvaceno_do');
        });
    }

    public function down(): void
    {
        Schema::table('parcele', function (Blueprint $table) {
            $table->dropColumn(['ndvi_zadnji', 'ndvi_datum', 'ndvi_dohvaceno_do', 'ndvi_upozoren_at']);
        });
        Schema::dropIfExists('ndvi_mjerenja');
    }
};
