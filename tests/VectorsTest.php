<?php

declare(strict_types=1);

namespace Taza\Makani\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Taza\Makani\Makani;

/**
 * The test cases of the JavaScript and Python library (https://github.com/taza-ae/makani),
 * copied to tests/data/vectors.json. Expected values come from PROJ, not from this package.
 */
final class VectorsTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function vectors(): array
    {
        $raw = file_get_contents(__DIR__ . '/data/vectors.json');
        self::assertIsString($raw);

        return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }

    public function testSharedEncodeVectors(): void
    {
        $rows = self::vectors()['encode'];
        self::assertGreaterThanOrEqual(300, count($rows));
        foreach ($rows as $c) {
            self::assertSame($c['makani'], Makani::encode((float) $c['lat'], (float) $c['lon']), json_encode($c));
            self::assertSame($c['mgrs'], Makani::toMgrs((float) $c['lat'], (float) $c['lon']), json_encode($c));
        }
    }

    public function testSharedDecodeVectors(): void
    {
        $v = self::vectors();
        $tol = (float) $v['tolerance_deg'];
        self::assertGreaterThanOrEqual(300, count($v['decode']));
        foreach ($v['decode'] as $c) {
            $d = Makani::decode($c['makani']);
            $pos = null;
            foreach ($d['candidates'] as $i => $x) {
                if (abs($x['lat'] - $c['lat']) <= $tol && abs($x['lon'] - $c['lon']) <= $tol) {
                    $pos = $i;
                    break;
                }
            }
            self::assertNotNull($pos, 'no reading matches ' . json_encode($c));
            self::assertSame($c['square'], $d['candidates'][$pos]['square'], json_encode($c));
            if ($c['hatta']) {
                self::assertSame('hatta', $d['candidates'][$pos]['region'], json_encode($c));
            } else {
                self::assertSame(0, $pos, json_encode($c));
            }
        }
    }

    public function testSharedAmbiguousAndOutsideVectors(): void
    {
        $v = self::vectors();
        foreach ($v['decode_ambiguous'] as $c) {
            $d = Makani::decode($c['makani']);
            self::assertTrue($d['ambiguous']);
            self::assertSame($c['squares'], array_column($d['candidates'], 'square'));
        }
        foreach ($v['decode_outside'] as $mk) {
            self::assertFalse(Makani::isValid($mk), $mk);
            try {
                Makani::decode($mk);
                self::fail('decode should refuse ' . $mk);
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('Dubai', $e->getMessage());
            }
        }
    }

    public function testSharedParseAndLinkVectors(): void
    {
        $v = self::vectors();
        foreach ($v['parse'] as $c) {
            if ($c['out'] === null) {
                self::assertFalse(Makani::isValid($c['in']), json_encode($c));
                try {
                    Makani::format($c['in']);
                    self::fail('format should refuse ' . json_encode($c));
                } catch (InvalidArgumentException $e) {
                    self::assertStringContainsString('10 digits', $e->getMessage());
                }
            } else {
                self::assertSame($c['out'], Makani::format($c['in']), json_encode($c));
            }
        }
        foreach ($v['mgrs'] as $c) {
            self::assertSame($c['makani'], Makani::fromMgrs($c['in'])['makani']);
        }
        foreach ($v['urls'] as $c) {
            self::assertSame($c['makani_url'], Makani::makaniUrl($c['makani']));
        }
        foreach ($v['taza_url'] as $c) {
            self::assertSame($c['out'], Makani::tazaUrl((float) $c['lat'], (float) $c['lon']));
        }
    }

    public function testOutsideZoneAndUnicodeSpaces(): void
    {
        foreach ([[25.2, 53.9], [23.9, 55.3], [51.5, -0.1]] as [$lat, $lon]) {
            try {
                Makani::encode($lat, $lon);
                self::fail('encode should refuse a point outside zone 40R');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('40R', $e->getMessage());
            }
        }
        // no-break space, thin space, narrow no-break space
        foreach (["26036\u{00A0}71492", "26036\u{2009}71492", "Makani\u{00A0}No.\u{202F}26036 71492"] as $in) {
            self::assertSame('26036 71492', Makani::format($in));
        }
    }
}
