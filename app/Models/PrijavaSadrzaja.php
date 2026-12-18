<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrijavaSadrzaja extends Model
{
    protected $table = 'prijave_sadrzaja';

    protected $guarded = ['id'];

    protected $casts = ['rijeseno_at' => 'datetime'];

    public const RAZLOZI = [
        'uvredljivo' => 'Uvredljiv ili neprimjeren sadržaj',
        'prevara' => 'Prevara ili lažni oglas',
        'tude' => 'Tuđe slike ili tekst bez dopuštenja',
        'zabranjeno' => 'Zabranjen proizvod ili sredstvo',
        'spam' => 'Spam ili reklama koja ne pripada ovdje',
        'ostalo' => 'Nešto drugo',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Prijavljena prezentacija ili proizvod (null ako je u međuvremenu obrisan). */
    public function predmet(): ?Model
    {
        return match ($this->tip) {
            'prezentacija' => Prezentacija::find($this->predmet_id),
            'proizvod' => Proizvod::find($this->predmet_id),
            default => null,
        };
    }

    public function razlogTekst(): string
    {
        return self::RAZLOZI[$this->razlog] ?? $this->razlog;
    }
}
