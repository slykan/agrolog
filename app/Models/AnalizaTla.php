<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Analiza tla parcele: vrijedi VRIJEDI_GODINA godina od datuma; podsjetnik PODSJETI_DANA dana prije isteka. */
class AnalizaTla extends Model
{
    protected $table = 'analize_tla';

    public const VRIJEDI_GODINA = 4;
    public const PODSJETI_DANA = 90;

    /** Polja rezultata: ključ => [naziv, jedinica]. */
    public const STAVKE = [
        'ph_kcl' => ['pH (KCl)', ''], 'ph_h2o' => ['pH (H₂O)', ''], 'humus' => ['Humus', '%'],
        'p2o5' => ['P₂O₅ (AL)', 'mg/100 g'], 'k2o' => ['K₂O (AL)', 'mg/100 g'], 'n_ukupni' => ['Ukupni dušik', '%'], 'caco3' => ['CaCO₃', '%'],
    ];

    protected $fillable = ['user_id', 'parcela_id', 'datum', 'laboratorij', 'oznaka_uzorka', 'ph_kcl', 'ph_h2o', 'humus', 'p2o5', 'k2o', 'n_ukupni', 'caco3', 'napomena'];

    protected $casts = ['datum' => 'date', 'ph_kcl' => 'float', 'ph_h2o' => 'float', 'humus' => 'float', 'p2o5' => 'float', 'k2o' => 'float', 'n_ukupni' => 'float', 'caco3' => 'float'];

    public function parcela() { return $this->belongsTo(Parcela::class); }

    public function vrijediDo(): Carbon
    {
        return $this->datum->copy()->addYears(self::VRIJEDI_GODINA);
    }

    /** ok | uskoro | isteklo */
    public function status(): string
    {
        $do = $this->vrijediDo()->startOfDay();

        return $do->lt(now()->startOfDay()) ? 'isteklo' : ($do->lte(now()->addDays(self::PODSJETI_DANA)) ? 'uskoro' : 'ok');
    }

    /** Okvirna ocjena vrijednosti (uobičajene granice u HR laboratorijima); mjerodavno je tumačenje laboratorija. */
    public static function ocjena(string $stavka, ?float $v): ?string
    {
        if ($v === null) {
            return null;
        }

        return match ($stavka) {
            'ph_kcl' => $v < 4.5 ? 'jako kiselo' : ($v < 5.5 ? 'kiselo' : ($v < 6.5 ? 'slabo kiselo' : ($v <= 7.2 ? 'neutralno' : 'alkalno'))),
            'humus' => $v < 1 ? 'vrlo slabo humozno' : ($v < 3 ? 'slabo humozno' : ($v < 5 ? 'dosta humozno' : 'jako humozno')),
            'p2o5', 'k2o' => $v < 10 ? 'siromašno' : ($v < 20 ? 'slabo opskrbljeno' : ($v < 30 ? 'dobro opskrbljeno' : ($v < 40 ? 'bogato' : 'vrlo bogato'))),
            default => null,
        };
    }
}
