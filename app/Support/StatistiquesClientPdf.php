<?php

namespace App\Support;

use Illuminate\Support\Collection;

class StatistiquesClientPdf
{
    public static function repartition(array $totaux): string
    {
        $width = 520;
        $height = 210;
        $image = self::canvas($width, $height);
        $font = self::font();

        self::text($image, $font, 12, 16, 24, 'Répartition des colis', [33, 37, 41]);

        $livres = (int) $totaux['livres'];
        $nonLivres = (int) $totaux['non_livres'];
        $autres = max(0, (int) $totaux['recus'] - $livres - $nonLivres);
        $parts = [
            ['Livrés', $livres, [27, 138, 90]],
            ['Non livrés', $nonLivres, [196, 69, 64]],
        ];
        if ($autres > 0) {
            $parts[] = ['Autres', $autres, [120, 128, 136]];
        }

        $total = array_sum(array_column($parts, 1));
        $cx = 130;
        $cy = 122;
        $diameter = 128;

        if ($total === 0) {
            imagefilledellipse($image, $cx, $cy, $diameter, $diameter, self::color($image, [226, 230, 234]));
            self::text($image, $font, 10, 88, 126, 'Aucun colis', [90, 98, 106]);
        } else {
            $start = 270.0;
            foreach ($parts as $part) {
                if ($part[1] <= 0) {
                    continue;
                }
                $sweep = ($part[1] / $total) * 360;
                imagefilledarc(
                    $image,
                    $cx,
                    $cy,
                    $diameter,
                    $diameter,
                    (int) round($start),
                    (int) round($start + $sweep),
                    self::color($image, $part[2]),
                    IMG_ARC_PIE
                );
                $start += $sweep;
            }
            imagefilledellipse($image, $cx, $cy, 66, 66, self::color($image, [255, 255, 255]));
            $taux = number_format((float) $totaux['taux'], 1, ',', ' ').' %';
            self::text($image, $font, 11, 98, 120, $taux, [27, 138, 90]);
            self::text($image, $font, 8, 96, 136, 'livraison', [90, 98, 106]);
        }

        $legendY = 62;
        foreach ($parts as $part) {
            imagefilledrectangle($image, 250, $legendY, 264, $legendY + 12, self::color($image, $part[2]));
            $percent = $total > 0 ? number_format(($part[1] / $total) * 100, 1, ',', ' ') : '0,0';
            self::text($image, $font, 9, 272, $legendY + 11, $part[0], [33, 37, 41]);
            self::text($image, $font, 9, 360, $legendY + 11, number_format($part[1], 0, ',', ' ').'  ('.$percent.' %)', [73, 80, 87]);
            $legendY += 28;
        }

        return self::encode($image);
    }

    public static function versements(Collection $lignes): string
    {
        $rows = $lignes
            ->map(function (array $ligne) {
                return [
                    'nom' => $ligne['client']->boutique->nom ?? 'Aucune',
                    'montant' => (int) $ligne['cout_reel'],
                ];
            })
            ->sortByDesc('montant')
            ->values();

        $count = max(1, $rows->count());
        $width = 520;
        $height = max(210, 46 + ($count * 24));
        $image = self::canvas($width, $height);
        $font = self::font();

        self::text($image, $font, 12, 16, 24, 'Versements par boutique', [33, 37, 41]);

        $max = max(1, (int) $rows->max('montant'));
        $barMax = 240;
        $y = 42;

        foreach ($rows as $row) {
            $label = self::shorten($row['nom'], 18);
            self::text($image, $font, 9, 16, $y + 12, $label, [33, 37, 41]);
            $barWidth = (int) round(($row['montant'] / $max) * $barMax);
            imagefilledrectangle($image, 145, $y, 145 + max($barWidth, $row['montant'] > 0 ? 2 : 0), $y + 14, self::color($image, [36, 99, 168]));
            self::text($image, $font, 9, 400, $y + 12, number_format($row['montant'], 0, ',', ' '), [33, 37, 41]);
            $y += 24;
        }

        return self::encode($image);
    }

    public static function meilleursMois(Collection $mois): string
    {
        $width = 1040;
        $height = 150;
        $image = self::canvas($width, $height);
        $font = self::font();

        self::text($image, $font, 13, 18, 26, '3 mois les plus livrés', [33, 37, 41]);

        if ($mois->isEmpty()) {
            self::text($image, $font, 11, 18, 88, 'Aucun colis livré sur la période', [90, 98, 106]);

            return self::encode($image);
        }

        $max = max(1, (int) $mois->max('total'));
        $couleurs = [
            [27, 138, 90],
            [36, 99, 168],
            [184, 122, 42],
        ];
        $slot = 330;
        $rang = 1;

        foreach ($mois as $ligne) {
            $couleur = $couleurs[$rang - 1] ?? [90, 98, 106];
            $x = 18 + (($rang - 1) * $slot);
            self::text($image, $font, 12, $x, 58, $rang.'. '.self::libelleMois((string) $ligne['mois']), [33, 37, 41]);
            $barWidth = (int) round(((int) $ligne['total'] / $max) * 220);
            imagefilledrectangle($image, $x, 74, $x + max($barWidth, 2), 96, self::color($image, $couleur));
            self::text($image, $font, 12, $x, 122, number_format((int) $ligne['total'], 0, ',', ' ').' colis livrés', [33, 37, 41]);
            $rang++;
        }

        return self::encode($image);
    }

    private static function libelleMois(string $mois): string
    {
        $noms = [
            1 => 'Janvier',
            2 => 'Février',
            3 => 'Mars',
            4 => 'Avril',
            5 => 'Mai',
            6 => 'Juin',
            7 => 'Juillet',
            8 => 'Août',
            9 => 'Septembre',
            10 => 'Octobre',
            11 => 'Novembre',
            12 => 'Décembre',
        ];

        if (! preg_match('/^(\d{4})-(\d{2})$/', $mois, $parties)) {
            return $mois;
        }

        return ($noms[(int) $parties[2]] ?? $mois).' '.$parties[1];
    }

    private static function canvas(int $width, int $height)
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);
        imagefilledrectangle($image, 0, 0, $width, $height, self::color($image, [255, 255, 255]));
        imagerectangle($image, 0, 0, $width - 1, $height - 1, self::color($image, [222, 226, 230]));

        return $image;
    }

    private static function font(): string
    {
        return base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
    }

    private static function color($image, array $rgb): int
    {
        return imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
    }

    private static function text($image, string $font, int $size, int $x, int $y, string $text, array $rgb): void
    {
        imagettftext($image, $size, 0, $x, $y, self::color($image, $rgb), $font, $text);
    }

    private static function shorten(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, $max - 1).'…';
    }

    private static function encode($image): string
    {
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
