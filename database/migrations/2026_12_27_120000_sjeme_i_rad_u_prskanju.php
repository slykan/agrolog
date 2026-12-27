<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sjeme na skladištu troši sjetva (ostali rad), a prskanje i gnojidba dobivaju trošak rada i strojeva po ha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radovi', function (Blueprint $table) {
            $table->string('sjeme_naziv', 200)->nullable()->after('napomena');
            $table->decimal('sjeme_kolicina_ha', 10, 3)->nullable()->after('sjeme_naziv');   // u jedinici artikla (kg ili s.j.) po ha
            $table->foreignId('sjeme_skladiste_id')->nullable()->after('sjeme_kolicina_ha')->constrained('skladista')->nullOnDelete();
        });
        Schema::table('prskanja', function (Blueprint $table) {
            $table->decimal('rad_eur_ha', 8, 2)->nullable();
        });
        Schema::table('gnojidbe', function (Blueprint $table) {
            $table->decimal('rad_eur_ha', 8, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('radovi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sjeme_skladiste_id');
            $table->dropColumn(['sjeme_naziv', 'sjeme_kolicina_ha']);
        });
        Schema::table('prskanja', fn (Blueprint $table) => $table->dropColumn('rad_eur_ha'));
        Schema::table('gnojidbe', fn (Blueprint $table) => $table->dropColumn('rad_eur_ha'));
    }
};
