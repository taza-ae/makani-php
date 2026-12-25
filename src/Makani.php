<?php

declare(strict_types=1);

namespace Taza\Makani;

use InvalidArgumentException;

/**
 * Offline Dubai Makani <-> WGS 84 coordinate converter via MGRS Zone 40R.
 *
 * Implements the Krueger Transverse Mercator series to order n^3 on WGS 84
 * (error < 1 mm inside zone 40R), with mainland Dubai and Hatta enclave polygon
 * disambiguation for ~100 km square collisions.
 *
 * The JavaScript and Python library with the shared test vectors is
 * https://github.com/taza-ae/makani.
 *
 * Source: Taza (https://taza.ae), makani-php. MIT licence.
 */
final class Makani
{
    private const A_AXIS = 6378137.0;
    private const F = 1.0 / 298.257223563;
    private const K0 = 0.9996;
    private const FALSE_EASTING = 500000.0;
    private const LON0_RAD = 0.9948376736367679; // deg2rad(57.0)
    private const COL_LETTERS = 'ABCDEFGH';
    private const ROW_LETTERS = 'ABCDEFGHJKLMNPQRSTUV';
    private const ROW_OFFSET = 5;

    /** @var array<int, array{0: float, 1: float}> */
    public const DUBAI_REGION = [
        [54.76, 25.14], [54.84, 24.94], [54.88, 24.90], [55.20, 24.65],
        [55.335, 24.61], [55.53, 24.64], [55.75, 24.75], [55.64, 25.22],
        [55.26, 25.40], [55.20, 25.40], [54.89, 25.26],
    ];

    /** @var array<int, array{0: float, 1: float}> */
    public const HATTA_REGION = [
        [56.05, 24.88], [56.07, 24.73], [56.115, 24.725], [56.215, 24.78], [56.22, 24.86],
    ];

    /**
     * Convert WGS 84 degrees (lat, lon) to UTM Zone 40N (easting, northing) in metres.
     *
     * @return array{0: float, 1: float}
     */
    public static function toUtm(float $lat, float $lon): array
    {
        if ($lat < -80.0 || $lat > 84.0 || $lon < -180.0 || $lon > 180.0) {
            throw new InvalidArgumentException('Latitude or longitude out of range.');
        }

        $n = self::F / (2.0 - self::F);
        $n2 = $n * $n;
        $n3 = $n2 * $n;
        $e = sqrt(self::F * (2.0 - self::F));
        $a = (self::A_AXIS / (1.0 + $n)) * (1.0 + $n2 / 4.0 + ($n2 * $n2) / 64.0);
        $alpha = [
            $n / 2.0 - 2.0 * $n2 / 3.0 + 5.0 * $n3 / 16.0,
            13.0 * $n2 / 48.0 - 3.0 * $n3 / 5.0,
            61.0 * $n3 / 240.0,
        ];

        $phi = deg2rad($lat);
        $lam = deg2rad($lon) - self::LON0_RAD;
        $s = sin($phi);
        $t = sinh(atanh($s) - $e * atanh($e * $s));
        $xiP = atan2($t, cos($lam));
        $etaP = atanh(sin($lam) / sqrt(1.0 + $t * $t));
        $xi = $xiP;
        $eta = $etaP;

        for ($i = 0; $i < 3; $i++) {
            $j = $i + 1;
            $xi += $alpha[$i] * sin(2 * $j * $xiP) * cosh(2 * $j * $etaP);
            $eta += $alpha[$i] * cos(2 * $j * $xiP) * sinh(2 * $j * $etaP);
        }

        return [self::FALSE_EASTING + self::K0 * $a * $eta, self::K0 * $a * $xi];
    }

    /**
     * Convert UTM Zone 40N (easting, northing) in metres to WGS 84 (lat, lon) degrees.
     *
     * @return array{0: float, 1: float}
     */
    public static function fromUtm(float $easting, float $northing): array
    {
        $n = self::F / (2.0 - self::F);
        $n2 = $n * $n;
        $n3 = $n2 * $n;
        $a = (self::A_AXIS / (1.0 + $n)) * (1.0 + $n2 / 4.0 + ($n2 * $n2) / 64.0);

        $beta = [
            $n / 2.0 - 2.0 * $n2 / 3.0 + 37.0 * $n3 / 96.0,
            $n2 / 48.0 + $n3 / 15.0,
            17.0 * $n3 / 480.0,
        ];
        $delta = [
            2.0 * $n - 2.0 * $n2 / 3.0 - 2.0 * $n3,
            7.0 * $n2 / 3.0 - 8.0 * $n3 / 5.0,
            56.0 * $n3 / 15.0,
        ];

        $xi = $northing / (self::K0 * $a);
        $eta = ($easting - self::FALSE_EASTING) / (self::K0 * $a);
        $xiP = $xi;
        $etaP = $eta;

        for ($i = 0; $i < 3; $i++) {
            $j = $i + 1;
            $xiP -= $beta[$i] * sin(2 * $j * $xi) * cosh(2 * $j * $eta);
            $etaP -= $beta[$i] * cos(2 * $j * $xi) * sinh(2 * $j * $eta);
        }

        $chi = asin(sin($xiP) / cosh($etaP));
        $phi = $chi;
        for ($i = 0; $i < 3; $i++) {
            $j = $i + 1;
            $phi += $delta[$i] * sin(2 * $j * $chi);
        }
        $lam = atan2(sinh($etaP), cos($xiP));

        return [rad2deg($phi), rad2deg($lam + self::LON0_RAD)];
    }

    public static function inDubai(float $lat, float $lon): bool
    {
        return self::inside(self::DUBAI_REGION, $lon, $lat)
            || self::inside(self::HATTA_REGION, $lon, $lat);
    }

    public static function westernDigits(string $input): string
    {
        return str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $input
        );
    }

    /**
     * Parse any accepted Makani spelling into [easting5, northing5].
     *
     * @return array{0: int, 1: int}
     */
    public static function parse(string $input): array
    {
        $s = trim(self::westernDigits($input));
        // Spaces include the Unicode space separators (no-break, thin, narrow), as in the JavaScript library.
        $s = (string) preg_replace('/^[\s\p{Z}]+|[\s\p{Z}]+$/u', '', $s);
        $s = (string) preg_replace('/^(makani|مكاني)[\s\p{Z}]*(no\.?|number|رقم)?[\s\p{Z}]*:?[\s\p{Z}]*/iu', '', $s);
        $s = (string) preg_replace('/[\s\p{Z}\x{200F}\x{200E}\x{FEFF}\-_.,\/]+/u', '', $s);
        if (!preg_match('/^\d{10}$/', $s)) {
            throw new InvalidArgumentException('A Makani number has exactly 10 digits, e.g. 26036 71492.');
        }

        return [(int) substr($s, 0, 5), (int) substr($s, 5, 5)];
    }

    public static function format(string $input): string
    {
        [$ed, $nd] = self::parse($input);
        return sprintf('%05d %05d', $ed, $nd);
    }

    public static function encode(float $lat, float $lon): string
    {
        [$e, $n] = self::roundMetres($lat, $lon);
        return sprintf('%05d %05d', $e % 100000, $n % 100000);
    }

    /**
     * Convert coordinates or a Makani string into a 1 m MGRS Zone 40R string.
     */
    public static function toMgrs(float|string $latOrMakani, ?float $lon = null, ?string $square = null): string
    {
        if ($lon !== null) {
            [$e, $n] = self::roundMetres((float) $latOrMakani, $lon);
            $sq = self::squareCode($e, $n);
            return sprintf('40R %s %05d %05d', $sq, $e % 100000, $n % 100000);
        }

        [$ed, $nd] = self::parse((string) $latOrMakani);
        $sq = $square !== null ? strtoupper($square) : (string) self::decode((string) $latOrMakani)['square'];
        return sprintf('40R %s %05d %05d', $sq, $ed, $nd);
    }

    /**
     * Return all six 100 km square readings around Dubai, ranked best first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function decodeAll(string $input): array
    {
        [$ed, $nd] = self::parse($input);
        $indexed = [];
        $idx = 0;

        foreach ([27, 28] as $row) {
            foreach ([2, 3, 4] as $col) {
                $indexed[] = ['i' => $idx++, 'c' => self::candidate($ed, $nd, $col, $row)];
            }
        }

        $rank = ['dubai' => 0, 'hatta' => 1];
        usort($indexed, static function (array $a, array $b) use ($rank): int {
            $ca = $a['c'];
            $cb = $b['c'];
            $ra = $ca['region'] !== null ? ($rank[$ca['region']] ?? 2) : 2;
            $rb = $cb['region'] !== null ? ($rank[$cb['region']] ?? 2) : 2;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            $pa = intdiv($ca['northing'], 100000) !== 27 ? 1 : 0;
            $pb = intdiv($cb['northing'], 100000) !== 27 ? 1 : 0;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            $qa = intdiv($ca['easting'], 100000) !== 3 ? 1 : 0;
            $qb = intdiv($cb['easting'], 100000) !== 3 ? 1 : 0;
            if ($qa !== $qb) {
                return $qa <=> $qb;
            }
            return $a['i'] <=> $b['i'];
        });

        return array_map(static fn(array $x): array => $x['c'], $indexed);
    }

    /**
     * Decode a 10-digit Dubai Makani number into WGS 84 coordinates and MGRS string.
     *
     * @return array<string, mixed>
     */
    public static function decode(string $input): array
    {
        $hits = array_values(array_filter(
            self::decodeAll($input),
            static fn(array $c): bool => $c['region'] !== null
        ));

        if ($hits === []) {
            throw new InvalidArgumentException(
                sprintf('No reading of %s falls inside Dubai.', self::format($input))
            );
        }

        $best = $hits[0];
        $best['ambiguous'] = count($hits) > 1;
        $best['candidates'] = $hits;
        return $best;
    }

    public static function isValid(string $input): bool
    {
        try {
            foreach (self::decodeAll($input) as $c) {
                if ($c['region'] !== null) {
                    return true;
                }
            }
            return false;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Parse a 1 m MGRS Zone 40R string (e.g. "40R CN 26036 71492") into coordinates and Makani.
     *
     * @return array{lat: float, lon: float, makani: string}
     */
    public static function fromMgrs(string $input): array
    {
        $s = strtoupper((string) preg_replace('/\s+/', '', self::westernDigits($input)));
        if (!preg_match('/^40R([A-H])([A-V])(\d{5})(\d{5})$/', $s, $m)) {
            throw new InvalidArgumentException('Expected a 1 m MGRS reference in zone 40R, e.g. 40R CN 26036 71492.');
        }

        $colPos = strpos(self::COL_LETTERS, $m[1]);
        $rowIdx = strpos(self::ROW_LETTERS, $m[2]);
        if ($colPos === false || $rowIdx === false) {
            throw new InvalidArgumentException('Invalid MGRS 100 km square letters.');
        }

        $col = $colPos + 1;
        $ed = (int) $m[3];
        $nd = (int) $m[4];

        for ($row = 26; $row < 36; $row++) {
            if (($row + self::ROW_OFFSET) % 20 === $rowIdx) {
                $c = self::candidate($ed, $nd, $col, $row);
                if ($c['lat'] >= 24.0 && $c['lat'] < 32.0) {
                    return [
                        'lat' => $c['lat'],
                        'lon' => $c['lon'],
                        'makani' => sprintf('%05d %05d', $ed, $nd),
                    ];
                }
            }
        }

        throw new InvalidArgumentException(sprintf('Square %s%s is not in latitude band R.', $m[1], $m[2]));
    }

    public static function makaniUrl(string $input): string
    {
        return 'https://www.makani.ae/q?l=E&m=' . str_replace(' ', '%20', self::format($input));
    }

    public static function tazaUrl(float|string $latOrMakani, ?float $lon = null, int $zoom = 16): string
    {
        if ($lon === null) {
            $d = self::decode((string) $latOrMakani);
            $lat = (float) $d['lat'];
            $lon = (float) $d['lon'];
        } else {
            $lat = (float) $latOrMakani;
        }
        return sprintf('https://taza.ae/map/#@%.5f,%.5f,%dz', $lat, $lon, $zoom);
    }

    /** @return array{0: int, 1: int} */
    private static function roundMetres(float $lat, float $lon): array
    {
        if ($lon < 54.0 || $lon >= 60.0 || $lat < 24.0 || $lat >= 32.0) {
            throw new InvalidArgumentException('Point is outside grid zone 40R (54-60 E, 24-32 N).');
        }
        [$e, $n] = self::toUtm($lat, $lon);
        return [(int) floor($e + 0.5), (int) floor($n + 0.5)];
    }

    private static function squareCode(int $easting, int $northing): string
    {
        $col = intdiv($easting, 100000);
        $row = intdiv($northing, 100000);
        return self::COL_LETTERS[$col - 1] . self::ROW_LETTERS[($row + self::ROW_OFFSET) % 20];
    }

    /** @return array<string, mixed> */
    private static function candidate(int $ed, int $nd, int $col, int $row): array
    {
        $e = $col * 100000 + $ed;
        $n = $row * 100000 + $nd;
        [$lat, $lon] = self::fromUtm((float) $e, (float) $n);
        $sq = self::squareCode($e, $n);
        $region = self::inside(self::DUBAI_REGION, $lon, $lat)
            ? 'dubai'
            : (self::inside(self::HATTA_REGION, $lon, $lat) ? 'hatta' : null);

        return [
            'makani' => sprintf('%05d %05d', $ed, $nd),
            'lat' => round($lat, 7),
            'lon' => round($lon, 7),
            'square' => $sq,
            'mgrs' => sprintf('40R %s %05d %05d', $sq, $ed, $nd),
            'easting' => $e,
            'northing' => $n,
            'region' => $region,
        ];
    }

    /** @param array<int, array{0: float, 1: float}> $poly */
    private static function inside(array $poly, float $lon, float $lat): bool
    {
        $hit = false;
        $len = count($poly);
        for ($i = 0, $j = $len - 1; $i < $len; $j = $i++) {
            [$xi, $yi] = $poly[$i];
            [$xj, $yj] = $poly[$j];
            if (($yi > $lat) !== ($yj > $lat) && $lon < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) {
                $hit = !$hit;
            }
        }
        return $hit;
    }
}
