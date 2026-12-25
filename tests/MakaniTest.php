<?php

declare(strict_types=1);

namespace Taza\Makani\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Taza\Makani\Makani;

final class MakaniTest extends TestCase
{
    public function testBurjKhalifaReferenceVector(): void
    {
        self::assertSame('26132 87899', Makani::encode(25.1972, 55.2744));

        $d = Makani::decode('26132 87899');
        self::assertEqualsWithDelta(25.1972035, $d['lat'], 2e-7);
        self::assertEqualsWithDelta(55.2743971, $d['lon'], 2e-7);
        self::assertSame('CN', $d['square']);
        self::assertSame('40R CN 26132 87899', $d['mgrs']);
        self::assertSame('dubai', $d['region']);
        self::assertFalse($d['ambiguous']);
        self::assertCount(1, $d['candidates']);
    }

    public function testDubaiMunicipalitySamples(): void
    {
        self::assertSame('30032 95320', Makani::encode(25.2646373680001, 55.3121682890001));
        self::assertSame('29969 95333', Makani::encode(25.2647474540001, 55.3115426040001));

        $d = Makani::decode('30032 95320');
        self::assertEqualsWithDelta(25.2646384, $d['lat'], 2e-7);
        self::assertEqualsWithDelta(55.3121655, $d['lon'], 2e-7);
        self::assertSame('40R CN 30032 95320', $d['mgrs']);
    }

    public function testHatta100KmCollision(): void
    {
        foreach (['11054 43089', '10000 45000'] as $code) {
            $d = Makani::decode($code);
            self::assertTrue($d['ambiguous']);
            self::assertCount(2, $d['candidates']);
            self::assertSame('dubai', $d['candidates'][0]['region']);
            self::assertSame('CN', $d['candidates'][0]['square']);
            self::assertSame('hatta', $d['candidates'][1]['region']);
            self::assertSame('DN', $d['candidates'][1]['square']);
        }

        $hatta = Makani::fromMgrs('40R DN 11054 43089');
        self::assertEqualsWithDelta(24.8000013, $hatta['lat'], 2e-7);
        self::assertEqualsWithDelta(56.1200003, $hatta['lon'], 2e-7);
        self::assertSame('11054 43089', $hatta['makani']);
    }

    public function testWesternBnSquareAndArabicDigits(): void
    {
        $bn = Makani::decode('98450 69209');
        self::assertSame('BN', $bn['square']);
        self::assertFalse($bn['ambiguous']);

        self::assertSame('26036 71492', Makani::format('Makani No. ٢٦٠٣٦ ٧١٤٩٢'));
        self::assertSame('26036 71492', Makani::format('مكاني 26036-71492'));
        $d = Makani::decode('٢٦٠٣٦ ٧١٤٩٢');
        self::assertEqualsWithDelta(25.0490892, $d['lat'], 2e-7);
        self::assertEqualsWithDelta(55.2755254, $d['lon'], 2e-7);
    }

    public function testOutsideAndInvalidInputs(): void
    {
        self::assertFalse(Makani::isValid('50000 20000'));
        self::assertFalse(Makani::isValid('abcde fghij'));
        self::assertFalse(Makani::isValid('abc 26036 71492'));
        self::assertTrue(Makani::inDubai(25.1972, 55.2744));
        self::assertFalse(Makani::inDubai(24.4539, 54.3773));

        $this->expectException(InvalidArgumentException::class);
        Makani::decode('50000 20000');
    }

    public function testMgrsAndUrls(): void
    {
        self::assertSame('40R CN 26132 87899', Makani::toMgrs(25.1972, 55.2744));
        self::assertSame('https://www.makani.ae/q?l=E&m=26036%2071492', Makani::makaniUrl('26036 71492'));
        self::assertSame('https://taza.ae/map/#@25.04909,55.27553,16z', Makani::tazaUrl('26036 71492'));
    }
}
