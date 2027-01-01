<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // preporuke za zaštitu bilja sa savjetodavna.mps.hr (App\Support\Savjetodavna); push korisnicima iz iste županije
        Schema::create('savjetodavne_preporuke', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->unique();
            $table->dateTime('objavljeno_at')->index();
            $table->string('naslov', 300);
            $table->string('link', 500);
            $table->text('sazetak')->nullable();
            $table->json('zupanije');            // nazivi iz App\Support\Zupanije, npr. ["Osječko-baranjska"]; prazno = bez županije
            $table->json('sektori');             // ratarstvo | vocarstvo | vinogradarstvo
            $table->timestamp('poslano_at')->nullable();
            $table->timestamps();
        });

        // županija parcele iz koordinata (granice županija u resources/data/zupanije.json); '' = izvan Hrvatske
        Schema::table('parcele', function (Blueprint $table) {
            $table->string('zupanija', 40)->nullable()->after('lng');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savjetodavne_preporuke');
        Schema::table('parcele', fn (Blueprint $table) => $table->dropColumn('zupanija'));
    }
};
