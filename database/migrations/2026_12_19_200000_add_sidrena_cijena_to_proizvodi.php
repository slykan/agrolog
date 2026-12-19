<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sidrena (bazna) cijena proizvoda na Tržnici (ZZP čl. 7, od 17.11.2026.) i datum na koji vrijedi.
 * Postojeći proizvodi dobiju trenutnu cijenu i datum dodavanja; OPG ih može promijeniti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proizvodi', function (Blueprint $table) {
            $table->decimal('sidrena_cijena', 10, 2)->nullable()->after('cijena');
            $table->date('sidrena_datum')->nullable()->after('sidrena_cijena');
        });
        DB::table('proizvodi')->whereNull('sidrena_cijena')->update(['sidrena_cijena' => DB::raw('cijena'), 'sidrena_datum' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('proizvodi', function (Blueprint $table) {
            $table->dropColumn(['sidrena_cijena', 'sidrena_datum']);
        });
    }
};
