<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Proizvod na Tržnici. Javan je samo kad je dostupan i kad je prezentacija gospodarstva javna (uključena i odobrena). */
class Proizvod extends Model
{
    protected $table = 'proizvodi';
    protected $fillable = ['prezentacija_id', 'naziv', 'vrsta', 'cijena', 'sidrena_cijena', 'sidrena_datum', 'jedinica', 'opis', 'slika', 'dostupno'];
    protected $casts = ['dostupno' => 'boolean', 'sidrena_datum' => 'date'];

    public const JEDINICE = ['kg' => 'kg', 'L' => 'L', 'kom' => 'kom', 'staklenka' => 'staklenka', 'boca' => 'boca', 'pakiranje' => 'pakiranje',
        'vezica' => 'vezica', 'gajba' => 'gajba', 't' => 't', 'ha' => 'ha', 'sat' => 'sat'];

    /** Najviše proizvoda po gospodarstvu. */
    public const NAJVISE = 40;

    public function prezentacija() { return $this->belongsTo(Prezentacija::class); }

    public function scopeJavni($q)
    {
        return $q->where('dostupno', true)->whereHas('prezentacija', fn ($p) => $p->javne());
    }

    public function cijenaTekst(): string
    {
        return number_format((float) $this->cijena, 2, ',', '.') . ' € / ' . $this->jedinica;
    }

    /** „Sidrena cijena: 9,50 € / kg (19.12.2026.)" ili null ako nije upisana. */
    public function sidrenaTekst(): ?string
    {
        if ($this->sidrena_cijena === null) {
            return null;
        }

        return 'Sidrena cijena: ' . number_format((float) $this->sidrena_cijena, 2, ',', '.') . ' € / ' . $this->jedinica
            . ($this->sidrena_datum ? ' (' . $this->sidrena_datum->format('d.m.Y.') . ')' : '');
    }

    /** Ikona za karticu bez slike, prema vrsti (bez 🫒 i 🫙: na Windowsu nemaju znak). */
    public function ikona(): string
    {
        return match ($this->vrsta) {
            'Med' => '🍯', 'Jabuke' => '🍎', 'Voće' => '🍑', 'Grožđe' => '🍇', 'Vino' => '🍷', 'Rakija i likeri' => '🥃',
            'Maslinovo ulje' => '🍶', 'Mlijeko i sir' => '🧀', 'Jaja' => '🥚', 'Meso i suhomesnato' => '🥓', 'Povrće' => '🥕',
            'Žitarice', 'Krmno bilje' => '🌾', 'Džemovi i sokovi' => '🍓', 'Orašasti plodovi' => '🌰', 'Ljekovito bilje' => '🌿',
            'Cvijeće' => '🌷', 'Sadnice' => '🌱',
            default => '🧺',
        };
    }

    public function slikaUrl(): ?string
    {
        return $this->slika ? asset($this->slika) : null;
    }
}
