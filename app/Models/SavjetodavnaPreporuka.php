<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Preporuka Savjetodavne službe (savjetodavna.mps.hr), vidi App\Support\Savjetodavna. */
class SavjetodavnaPreporuka extends Model
{
    protected $table = 'savjetodavne_preporuke';

    protected $fillable = ['wp_id', 'objavljeno_at', 'naslov', 'link', 'sazetak', 'zupanije', 'sektori', 'poslano_at'];

    protected $casts = ['objavljeno_at' => 'datetime', 'poslano_at' => 'datetime', 'zupanije' => 'array', 'sektori' => 'array'];
}
