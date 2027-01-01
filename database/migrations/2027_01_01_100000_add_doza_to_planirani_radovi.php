<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // planirana doza: l/ha sredstva (prskanje) ili kg/ha gnojiva (gnojidba); prenosi se u formu kad se posao upisuje
        Schema::table('planirani_radovi', function (Blueprint $table) {
            $table->decimal('doza', 12, 3)->nullable()->after('opis');
        });
    }

    public function down(): void
    {
        Schema::table('planirani_radovi', function (Blueprint $table) {
            $table->dropColumn('doza');
        });
    }
};
