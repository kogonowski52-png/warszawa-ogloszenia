<?php

namespace Tests\Unit;

use App\Modules\Listings\ListingPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ListingPriceTest extends TestCase
{
    #[DataProvider('amounts')]
    public function test_price_is_parsed_as_integer_grosze(string $entered, ?int $expected): void
    {
        self::assertSame($expected, ListingPrice::parse($entered));
    }

    public static function amounts(): iterable
    {
        yield 'whole amount' => ['300', 30000];
        yield 'grouped PLN' => ["1\u{00A0}234,56", 123456];
        yield 'one fraction digit' => ['20,5', 2050];
        yield 'decimal point' => ['5.01', 501];
        yield 'smallest supported amount' => ['0,01', 1];
        yield 'negative amount' => ['-50', null];
        yield 'ambiguous precision' => ['5,001', null];
        yield 'scientific notation' => ['5e2', null];
        yield 'schema limit' => ['10000000', null];
    }

    public function test_currency_and_unit_formatting(): void
    {
        self::assertSame('1 234,05 zł', ListingPrice::format(123405));
        self::assertSame('1234,05', ListingPrice::input(123405));
        self::assertSame('375,50 zł / godz.', ListingPrice::label('hour', 37550, null));
        self::assertSame('100 zł – 200,50 zł', ListingPrice::label('range', 10000, 20050));
    }
}
