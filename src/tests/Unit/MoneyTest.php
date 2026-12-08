<?php

use App\Support\Money;

test('money helper performs exact BCMath arithmetic without float drift', function () {
    expect(Money::add('1000.10', '249.90'))->toBe('1250.00')
        ->and(Money::sub('3000.00', '500.50'))->toBe('2499.50')
        ->and(Money::sub('100.00', '150.25'))->toBe('-50.25')
        ->and(Money::isNegative('-0.01'))->toBeTrue()
        ->and(Money::isNegative('0.00'))->toBeFalse();
});

test('money helper formats BDT hiding trailing zero decimals by default', function () {
    expect(Money::formatBdt('1250.00'))->toBe('৳1,250')
        ->and(Money::formatBdt('18.50'))->toBe('৳18.50')
        ->and(Money::formatBdt('-3000.00'))->toBe('-৳3,000')
        ->and(Money::formatBdt('1250.00', true))->toBe('৳1,250.00');
});
