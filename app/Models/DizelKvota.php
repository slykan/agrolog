<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Plavi dizel za godinu (App\Support\PlaviDizel): odobrena količina, stoka, ručne kategorije kultura, usklađenje s karticom. */
class DizelKvota extends Model
{
    protected $table = 'dizel_kvote';

    protected $fillable = ['user_id', 'godina', 'odobreno_l', 'korekcija_l', 'stoka', 'kategorije'];

    protected $casts = ['stoka' => 'array', 'kategorije' => 'array'];
}
