<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Eko shema koju je gospodarstvo odabralo u Jedinstvenom zahtjevu za godinu; dokumenti = ključevi pripremljenih dokumenata. */
class EkoShema extends Model
{
    protected $table = 'eko_sheme';

    protected $fillable = ['user_id', 'godina', 'sifra', 'dokumenti'];

    protected $casts = ['dokumenti' => 'array'];
}
