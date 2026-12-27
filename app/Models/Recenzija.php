<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Recenzija korisnika (jedna po korisniku). Na naslovnoj samo odobrene i neskrivene; svaka izmjena ide ponovno na pregled. */
class Recenzija extends Model
{
    protected $table = 'recenzije';
    protected $fillable = ['user_id', 'ocjena', 'tekst', 'potpis', 'mjesto', 'odobreno_at', 'skriveno_at'];
    protected $casts = ['odobreno_at' => 'datetime', 'skriveno_at' => 'datetime', 'ocjena' => 'integer'];

    /** Koliko dana korištenja i zapisa treba prije nego što AgroLog zamoli za recenziju. */
    public const DANA = 14;
    public const ZAPISA = 5;
    /** Nakon „Kasnije” ponovno pita za toliko dana. */
    public const KASNIJE_DANA = 30;

    public function user() { return $this->belongsTo(User::class); }

    public function scopeJavne(Builder $q): Builder
    {
        return $q->whereNotNull('odobreno_at')->whereNull('skriveno_at');
    }

    public function status(): string
    {
        return $this->skriveno_at ? 'skriveno' : ($this->odobreno_at ? 'javno' : 'na_pregledu');
    }

    /** Treba li korisniku na početnoj ponuditi da napiše recenziju. */
    public static function zamoliti(User $user): bool
    {
        if (request()->attributes->has('savjetnik') || self::where('user_id', $user->id)->exists()) {
            return false;
        }
        if ($user->created_at === null || $user->created_at->gt(now()->subDays(self::DANA))) {
            return false;
        }
        if ($user->recenzija_kasnije_at && $user->recenzija_kasnije_at->gt(now()->subDays(self::KASNIJE_DANA))) {
            return false;
        }
        $zapisa = Prskanje::where('user_id', $user->id)->count() + Gnojidba::where('user_id', $user->id)->count() + Rad::where('user_id', $user->id)->count();

        return $zapisa >= self::ZAPISA;
    }
}
