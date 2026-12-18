<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class Aktivnost extends Model
{
    use Prunable;

    protected $table = 'aktivnosti';
    public const UPDATED_AT = null;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public const VRSTE = [
        'stranica' => 'Stranica', 'izvoz' => 'Izvoz / PDF', 'unos' => 'Unos', 'izmjena' => 'Izmjena',
        'brisanje' => 'Brisanje', 'prijava' => 'Prijava', 'registracija' => 'Registracija',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function gospodarstvo() { return $this->belongsTo(User::class, 'gospodarstvo_id'); }

    /** Čuva se godinu dana (model:prune svaki dan). */
    public function prunable()
    {
        return static::where('created_at', '<', now()->subYear());
    }
}
