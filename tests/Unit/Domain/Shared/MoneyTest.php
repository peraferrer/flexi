<?php

declare(strict_types=1);

use App\Domain\Shared\Money;

describe('creation', function (): void {
    it('parses amounts with exactly two decimals', function (string $amount, int $cents): void {
        expect(Money::fromString($amount)->cents())->toBe($cents);
    })->with([
        'rate' => ['20.00', 2000],
        'cents' => ['1.15', 115],
        'zero' => ['0.00', 0],
        'large' => ['1234.56', 123456],
    ]);

    it('rejects malformed amounts', function (string $amount): void {
        Money::fromString($amount);
    })->throws(InvalidArgumentException::class)->with([
        'no decimals' => ['20'],
        'one decimal' => ['20.0'],
        'three decimals' => ['20.000'],
        'negative' => ['-1.00'],
        'comma separator' => ['20,00'],
        'not a number' => ['abc'],
        'empty' => [''],
        'surrounding spaces' => [' 20.00 '],
        'trailing newline (review #3)' => ["20.00\n"],
        'more than 12 integer digits (review #2)' => ['1000000000000.00'],
        'absurdly large (review #2)' => ['99999999999999999999.00'],
    ]);

    it('accepts up to 12 integer digits (review #2)', function (): void {
        expect(Money::fromString('999999999999.99')->cents())->toBe(99_999_999_999_999);
    });

    it('builds from cents and rejects negative cents', function (): void {
        expect(Money::fromCents(4000)->toString())->toBe('40.00')
            ->and(Money::zero()->toString())->toBe('0.00');

        Money::fromCents(-1);
    })->throws(InvalidArgumentException::class);
});

describe('formatting', function (): void {
    it('always renders two decimals', function (int $cents, string $expected): void {
        expect(Money::fromCents($cents)->toString())->toBe($expected);
    })->with([
        [0, '0.00'],
        [5, '0.05'],
        [173, '1.73'],
        [3000, '30.00'],
        [123456, '1234.56'],
    ]);
});

describe('multiplication by a fraction (half-up to the cent)', function (): void {
    it('rounds half up', function (string $amount, int $numerator, int $denominator, string $expected): void {
        expect(Money::fromString($amount)->multiplyByFraction($numerator, $denominator)->toString())
            ->toBe($expected);
    })->with([
        'spec: 1.15 x 1.5 h = 1.73 (172.5 cents)' => ['1.15', 3, 2, '1.73'],
        'spec: 20.00 x 2 h = 40.00' => ['20.00', 4, 2, '40.00'],
        'spec: 20.00 x 1.5 h = 30.00' => ['20.00', 3, 2, '30.00'],
        'spec: 15 % of 33.30 = 5.00 (499.5 cents)' => ['33.30', 15, 100, '5.00'],
        'just below half rounds down (0.4 cent)' => ['0.04', 1, 10, '0.00'],
        'exactly half rounds up (0.5 cent)' => ['0.05', 1, 10, '0.01'],
        'zero stays zero' => ['0.00', 7, 3, '0.00'],
    ]);

    it('rejects invalid fractions', function (int $numerator, int $denominator): void {
        Money::fromString('10.00')->multiplyByFraction($numerator, $denominator);
    })->throws(InvalidArgumentException::class)->with([
        'zero denominator' => [1, 0],
        'negative denominator' => [1, -2],
        'negative numerator' => [-1, 2],
    ]);

    it('rejects multiplications that would overflow instead of failing with a TypeError (review #2)', function (): void {
        Money::fromCents(PHP_INT_MAX)->multiplyByFraction(3, 2);
    })->throws(InvalidArgumentException::class, 'overflow');

    it('prices the largest accepted rate for the longest booking without overflow', function (): void {
        expect(Money::fromString('999999999999.99')->multiplyByFraction(16, 2)->toString())
            ->toBe('7999999999999.92');
    });
});

describe('comparison', function (): void {
    it('knows when it is positive', function (): void {
        expect(Money::fromString('0.01')->isPositive())->toBeTrue()
            ->and(Money::zero()->isPositive())->toBeFalse();
    });

    it('compares by value', function (): void {
        expect(Money::fromString('20.00')->equals(Money::fromCents(2000)))->toBeTrue()
            ->and(Money::fromString('20.00')->equals(Money::fromCents(2001)))->toBeFalse();
    });

    it('is immutable', function (): void {
        $rate = Money::fromString('20.00');
        $rate->multiplyByFraction(3, 2);

        expect($rate->toString())->toBe('20.00');
    });
});

describe('percentages and discounts (step 2)', function (): void {
    it('takes a percentage rounded half up', function (string $amount, int $percent, string $expected): void {
        expect(Money::fromString($amount)->percentage($percent)->toString())->toBe($expected);
    })->with([
        'spec: 15 % of 33.30 = 5.00 (4.995)' => ['33.30', 15, '5.00'],
        '50 % of 40.00' => ['40.00', 50, '20.00'],
        '25 % of 34.00' => ['34.00', 25, '8.50'],
        '25 % of 0.10 = 0.03 (0.025)' => ['0.10', 25, '0.03'],
        '0 %' => ['40.00', 0, '0.00'],
        '100 %' => ['40.00', 100, '40.00'],
    ]);

    it('rejects percentages outside 0..100', function (int $percent): void {
        Money::fromString('10.00')->percentage($percent);
    })->throws(InvalidArgumentException::class)->with([-1, 101]);

    it('subtracts without going negative', function (): void {
        expect(Money::fromString('40.00')->subtract(Money::fromString('4.00'))->toString())->toBe('36.00')
            ->and(Money::fromString('4.00')->subtract(Money::fromString('4.00'))->toString())->toBe('0.00');

        Money::fromString('4.00')->subtract(Money::fromString('4.01'));
    })->throws(InvalidArgumentException::class);

    it('applies a discount as amount minus the rounded percentage (spec formula)', function (string $amount, int $percent, string $expected): void {
        expect(Money::fromString($amount)->discountedBy($percent)->toString())->toBe($expected);
    })->with([
        'spec pro: 33.30 - 15 % = 28.30' => ['33.30', 15, '28.30'],
        'spec enterprise: 40.00 - 10 % = 36.00' => ['40.00', 10, '36.00'],
        'pro on 40.00 = 34.00' => ['40.00', 15, '34.00'],
        'zero stays zero' => ['0.00', 15, '0.00'],
    ]);
});
