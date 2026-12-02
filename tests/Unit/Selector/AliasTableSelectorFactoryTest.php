<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Unit\Selector;

use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Selector\AliasTableSelector;
use WeightedSample\Selector\AliasTableSelectorFactory;
use WeightedSample\Tests\Support\RandomizerHelpers;

class AliasTableSelectorFactoryTest extends TestCase
{
    use RandomizerHelpers;

    // -------------------------------------------------------------------------
    // バリデーション委譲
    // -------------------------------------------------------------------------

    #[Test]
    public function create_throws_on_empty_weights(): void
    {
        // Arrange
        $factory = new AliasTableSelectorFactory();

        // Act & Assert
        $this->expectException(InvalidArgumentException::class);
        $factory->create([]);
    }

    #[Test]
    public function create_throws_on_non_positive_weight(): void
    {
        // Arrange
        $factory = new AliasTableSelectorFactory();

        // Act & Assert
        $this->expectException(InvalidArgumentException::class);
        $factory->create([0, 10]);
    }

    #[Test]
    public function create_throws_on_overflow(): void
    {
        // Arrange — n=2, W≈PHP_INT_MAX → n×W > PHP_INT_MAX
        // (AliasTableSelector は n×W ≤ PHP_INT_MAX を要求する)
        $factory = new AliasTableSelectorFactory();
        $half    = intdiv(\PHP_INT_MAX, 2);

        // Act & Assert
        $this->expectException(OverflowException::class);
        $factory->create([$half, $half]);
    }

    #[Test]
    public function create_throws_when_n_times_total_weight_exceeds_int_max(): void
    {
        // Arrange — AliasTableSelector は n×W ≤ PHP_INT_MAX を要求する。
        // n=10, w = PHP_INT_MAX/11 → W = 10w ≈ 10/11 × PHP_INT_MAX (fits)
        //                           → n×W = 100w ≈ 100/11 × PHP_INT_MAX (overflows)
        $factory = new AliasTableSelectorFactory();
        $w       = intdiv(\PHP_INT_MAX, 11);  // W = 10w < PHP_INT_MAX; n×W > PHP_INT_MAX

        // Act & Assert
        $this->expectException(OverflowException::class);
        $factory->create(array_fill(0, 10, $w));
    }

    // -------------------------------------------------------------------------
    // 動作
    // -------------------------------------------------------------------------

    #[Test]
    public function created_selector_picks_index_within_range(): void
    {
        // Arrange
        $factory    = new AliasTableSelectorFactory();
        $selector   = $factory->create([3, 5, 2]);
        $randomizer = $this->fixedRandomizer(0);

        // Act
        $index = $selector->pick($randomizer);

        // Assert
        $this->assertGreaterThanOrEqual(0, $index, 'pick() が 0 以上のインデックスを返すこと');
        $this->assertLessThan(3, $index, 'pick() が weights の長さ未満のインデックスを返すこと');
    }

    #[Test]
    public function each_create_call_returns_independent_selector(): void
    {
        // Arrange
        $factory = new AliasTableSelectorFactory();

        // Act
        $selectorA = $factory->create([1, 9]);
        $selectorB = $factory->create([9, 1]);

        // Assert
        $this->assertNotSame($selectorA, $selectorB, 'create() を複数回呼ぶと独立したインスタンスが返ること');
    }

}
