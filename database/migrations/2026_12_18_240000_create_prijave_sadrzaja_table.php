<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // prijave neprimjerenog sadržaja (prezentacije gospodarstava, proizvodi na tržnici)
        Schema::create('prijave_sadrzaja', function (Blueprint $table) {
            $table->id();
            $table->string('tip', 20);                  // prezentacija | proizvod
            $table->unsignedBigInteger('predmet_id');
            $table->string('razlog', 40);
            $table->text('poruka')->nullable();
            $table->string('email', 150)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->string('status', 20)->default('nova'); // nova | uklonjeno | odbaceno
            $table->foreignId('rijesio_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rijeseno_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['tip', 'predmet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prijave_sadrzaja');
    }
};
