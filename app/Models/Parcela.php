<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parcela extends Model
{
    protected $table = 'parcele';
    protected $fillable = [
        'user_id', 'arkod_broj', 'naziv', 'povrsina_ha',
        'arkod_poligon', 'lat', 'lng', 'arkod_povrsina_ha', 'arkod_naziv', 'arkod_vrsta_uporabe', 'arkod_provjereno_at', 'rucno_ucrtana', 'arhivirana_at',
    ];
    protected $casts = ['arkod_poligon' => 'array', 'arkod_provjereno_at' => 'datetime', 'rucno_ucrtana' => 'boolean', 'arhivirana_at' => 'datetime',
        'ndvi_zadnji' => 'float', 'ndvi_datum' => 'date', 'ndvi_dohvaceno_do' => 'date', 'ndvi_upozoren_at' => 'datetime'];

    /**
     * Zaštita evidencije: baza kaskadno briše kulture, a s njima prskanja, gnojidbe, berbe i radove.
     * Parcela sa zapisima se zato nikad ne briše (arhivira se), bez obzira odakle se brisanje pozove.
     * Brisanje cijelog računa ide kaskadom iz baze (users), mimo ovog događaja.
     */
    protected static function booted(): void
    {
        // nova lokacija = županija se ponovno određuje (savjetodavna:dohvati, App\Support\Savjetodavna::popuniZupanije)
        static::saving(function (Parcela $p) {
            if ($p->isDirty(['lat', 'lng'])) {
                $p->zupanija = null;
            }
        });
        static::deleting(function (Parcela $p) {
            if ($p->imaZapise()) {
                throw new \LogicException('Parcela ' . $p->arkod_broj . ' ima zapise u evidenciji i ne smije se obrisati; arhivirajte je.');
            }
        });
    }

    public function analizeTla() { return $this->hasMany(AnalizaTla::class)->orderByDesc('datum')->orderByDesc('id'); }

    public function zadnjaAnalizaTla() { return $this->hasOne(AnalizaTla::class)->ofMany(['datum' => 'max', 'id' => 'max']); }

    public function imaZapise(): bool
    {
        // evidencija ili troškovi/prihod bilo koje kulture (i završene) — sve to ide u izvještaje i troškove
        return Kultura::where('parcela_id', $this->id)->get()->contains(fn (Kultura $k) => ! $k->smijeBrisanje());
    }

    /** Parcele koje se obrađuju (nisu u arhivi). */
    public function scopeAktivne($q)
    {
        return $q->whereNull('parcele.arhivirana_at');
    }

    /** Podaci iz ARKOD-a (ArkodServis::dohvati) za spremanje uz parcelu. */
    public static function arkodPolja(?array $arkod): array
    {
        if (! $arkod) {
            return ['arkod_poligon' => null, 'lat' => null, 'lng' => null, 'arkod_povrsina_ha' => null,
                    'arkod_naziv' => null, 'arkod_vrsta_uporabe' => null, 'arkod_provjereno_at' => null];
        }

        return [
            'arkod_poligon'       => $arkod['poligon'],
            'lat'                 => $arkod['centar'][0],
            'lng'                 => $arkod['centar'][1],
            'arkod_povrsina_ha'   => $arkod['povrsina_ha'],
            'arkod_naziv'         => $arkod['naziv'],
            'arkod_vrsta_uporabe' => $arkod['vrsta_uporabe'],
            'arkod_provjereno_at' => now(),
        ];
    }

    /** Polja za ručno ucrtanu parcelu; službeni ARKOD podaci ostaju prazni. */
    public static function ucrtanaPolja(array $poligon): array
    {
        [$lat, $lng] = \App\Support\Poligon::sredina($poligon);

        return array_merge(self::arkodPolja(null), ['rucno_ucrtana' => true, 'arkod_poligon' => $poligon, 'lat' => $lat, 'lng' => $lng]);
    }

    /** Oznaka za ispise i izvoze, da se ručno ucrtana parcela ne može zamijeniti sa službenom; vlastiti naziv ide iza broja. */
    public static function oznaka(?string $broj, $rucno, ?string $naziv = null): string
    {
        return ($rucno ? 'Ručno ucrtana: ' . $broj : (string) $broj) . self::dodatak($naziv);
    }

    /** ARKOD broj s vlastitim nazivom za kratke popise i padajuće izbornike: "1708275 · Iza kuće". */
    public static function kratko(?string $broj, ?string $naziv = null): string
    {
        return (string) $broj . self::dodatak($naziv);
    }

    /** Domaći naziv iz ARKOD-a ("KOD PETROSA") kao prijedlog vlastitog naziva: "Kod Petrosa". */
    public static function nazivIzArkoda(?string $arkodNaziv): ?string
    {
        $n = trim(preg_replace('/\s+/u', ' ', (string) $arkodNaziv));
        if ($n === '' || ! preg_match('/\p{L}/u', $n)) {
            return null;
        }

        return mb_substr(mb_convert_case(mb_strtolower($n), MB_CASE_TITLE), 0, 60);
    }

    private static function dodatak(?string $naziv): string
    {
        return filled($naziv) ? ' · ' . trim($naziv) : '';
    }

    /** Vlastiti naziv parcele; ručno ucrtana ga nema jer joj je naziv već u arkod_broj. */
    public function setNazivAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['naziv'] = $value === '' ? null : mb_substr($value, 0, 60);
    }

    public function user() { return $this->belongsTo(User::class); }
    public function kulture() { return $this->hasMany(Kultura::class); }
    public function ndvi() { return $this->hasMany(NdviMjerenje::class)->orderBy('datum'); }
}
