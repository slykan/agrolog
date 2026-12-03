<?php

namespace App\Support;

use App\Http\Controllers\SadrzajController;

/**
 * Slike za dijeljenje (og:image 1200×630) za vodiče, novosti i alate: polje iz naslovne u pozadini,
 * logo, oznaka vrste i naslov. Izrađuje se pri prvom zahtjevu i čuva u storage/app/og;
 * naziv datoteke sadrži hash naslova, pa promjena naslova daje novu sliku.
 */
class OgSlika
{
    public const SIRINA = 1200;
    public const VISINA = 630;

    /** [oznaka, naslov, opis] ili null ako sadržaj ne postoji. */
    public static function sadrzaj(string $vrsta, string $slug): ?array
    {
        return match ($vrsta) {
            'vodic' => ($v = collect(SadrzajController::vodici())->firstWhere('slug', $slug)) ? ['VODIČ', $v['title'], $v['excerpt']] : null,
            'novost' => ($n = collect(SadrzajController::novosti())->firstWhere('slug', $slug)) ? ['NOVO U AGROLOGU', $n['title'], $n['opis'] ?? $n['excerpt']] : null,
            'alat' => ($a = SadrzajController::ALATI[$slug] ?? null) ? ['BESPLATNI ALAT', $a['naziv'], $a['opis']] : null,
            default => null,
        };
    }

    /** Putanja do PNG-a (izradi ga ako ne postoji) ili null. */
    public static function putanja(string $vrsta, string $slug): ?string
    {
        $s = self::sadrzaj($vrsta, $slug);
        if (! $s) {
            return null;
        }
        $dir = storage_path('app/og');
        $datoteka = $dir . '/' . $vrsta . '-' . $slug . '-' . substr(md5(implode('|', $s)), 0, 10) . '.png';
        if (! is_file($datoteka)) {
            @mkdir($dir, 0775, true);
            foreach (glob($dir . '/' . $vrsta . '-' . $slug . '-*.png') ?: [] as $stara) {
                @unlink($stara);
            }
            imagepng(self::izradi(...$s), $datoteka, 9);
        }

        return $datoteka;
    }

    public static function izradi(string $oznaka, string $naslov, string $opis)
    {
        $fB = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $fR = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $W = self::SIRINA;
        $H = self::VISINA;

        $im = imagecreatetruecolor($W, $H);

        // pozadina: fotografija polja, izrezana na 1200×630
        $foto = @imagecreatefromjpeg(public_path('images/naslovna/polja-zalazak.jpg'));
        if ($foto) {
            $fw = imagesx($foto);
            $fh = imagesy($foto);
            $omjer = max($W / $fw, $H / $fh);
            $sw = (int) round($W / $omjer);
            $sh = (int) round($H / $omjer);
            imagecopyresampled($im, $foto, 0, 0, (int) (($fw - $sw) / 2), (int) (($fh - $sh) / 2), $W, $H, $sw, $sh);
        } else {
            imagefilledrectangle($im, 0, 0, $W, $H, imagecolorallocate($im, 2, 42, 32));
        }

        // tamni zeleni preljev slijeva, da je tekst čitljiv
        for ($x = 0; $x < $W; $x += 4) {
            $alfa = (int) min(127, 12 + 78 * ($x / $W) ** 1.8);   // 0 = neprozirno; desno ostaje vidljivo polje
            imagefilledrectangle($im, $x, 0, $x + 3, $H, imagecolorallocatealpha($im, 2, 42, 32, $alfa));
        }
        imagefilledrectangle($im, 0, 0, 12, $H, imagecolorallocate($im, 74, 222, 128));

        $bijela = imagecolorallocate($im, 255, 255, 255);
        $zelena = imagecolorallocate($im, 134, 239, 172);
        $siva = imagecolorallocate($im, 214, 228, 220);

        // logo
        $logo = @imagecreatefrompng(public_path('images/logo/agro-log-bijeli.png'));
        if ($logo) {
            imagealphablending($im, true);
            $lh = 64;
            $lw = (int) round(imagesx($logo) * $lh / imagesy($logo));
            imagecopyresampled($im, $logo, 70, 52, 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));
        } else {
            imagettftext($im, 34, 0, 70, 100, $bijela, $fB, 'AgroLog');
        }

        imagettftext($im, 19, 0, 72, 200, $zelena, $fB, $oznaka);

        $vel = 50;
        $retci = self::retci($naslov, $fB, $vel, 980);
        if (count($retci) > 3) {
            $vel = 40;
            $retci = self::retci($naslov, $fB, $vel, 1000);
        }
        $retci = self::skrati($retci, 4);
        $y = 200 + (int) ($vel * 1.6);
        foreach ($retci as $r) {
            imagettftext($im, $vel, 0, 70, $y, $bijela, $fB, $r);
            $y += (int) ($vel * 1.32);
        }

        $y += 14;
        foreach (self::skrati(self::retci($opis, $fR, 23, 960), max(0, min(3, (int) ((560 - $y) / 36)))) as $r) {
            imagettftext($im, 23, 0, 72, $y, $siva, $fR, $r);
            $y += 36;
        }

        imagettftext($im, 21, 0, 72, 596, $zelena, $fB, 'agro-log.app');

        return $im;
    }

    private static function retci(string $t, string $font, float $vel, int $sirina): array
    {
        $r = [];
        $red = '';
        foreach (preg_split('/\s+/u', trim($t)) as $rijec) {
            $proba = $red === '' ? $rijec : $red . ' ' . $rijec;
            $b = imagettfbbox($vel, 0, $font, $proba);
            if ($b[2] - $b[0] > $sirina && $red !== '') {
                $r[] = $red;
                $red = $rijec;
            } else {
                $red = $proba;
            }
        }
        if ($red !== '') {
            $r[] = $red;
        }

        return $r;
    }

    private static function skrati(array $retci, int $max): array
    {
        if (count($retci) <= $max) {
            return $retci;
        }
        $retci = array_slice($retci, 0, $max);
        if ($max > 0) {
            $retci[$max - 1] = rtrim($retci[$max - 1], ' ,.:;') . '…';
        }

        return $retci;
    }
}
