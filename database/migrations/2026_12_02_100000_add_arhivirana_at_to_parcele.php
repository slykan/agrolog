<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parcela sa zapisima se ne briše nego arhivira: nestaje s popisa i karte, a evidencija prskanja, gnojidbe, berbe i radova ostaje. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parcele', function (Blueprint $table) {
            $table->timestamp('arhivirana_at')->nullable()->after('rucno_ucrtana');
        });
    }

    public function down(): void
    {
        Schema::table('parcele', function (Blueprint $table) {
            $table->dropColumn('arhivirana_at');
        });
    }
};
