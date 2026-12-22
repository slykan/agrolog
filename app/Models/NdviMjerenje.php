<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NdviMjerenje extends Model
{
    protected $table = 'ndvi_mjerenja';
    protected $fillable = ['parcela_id', 'datum', 'srednji', 'min', 'max', 'cisto'];
    protected $casts = ['datum' => 'date', 'srednji' => 'float', 'min' => 'float', 'max' => 'float', 'cisto' => 'float'];

    public function parcela() { return $this->belongsTo(Parcela::class); }
}
