<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Postavke procjene potpora za godinu (App\Support\Potpore). */
class PotporaProcjena extends Model
{
    protected $table = 'potpore_procjene';

    protected $fillable = ['user_id', 'godina', 'postavke'];

    protected $casts = ['postavke' => 'array'];
}
