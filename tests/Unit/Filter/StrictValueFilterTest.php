<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Unit\Filter;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Filter\StrictValueFilter;

class StrictValueFilterTest extends TestCase
{
    #[Test]
    public function accepts_positive_weight(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Act & Assert
        $this->assertTrue($filter->accepts('item', 1), 'weight=1 のアイテムが受け入れられること');
    }

    #[Test]
    public function accepts_with_count_positive_weight_and_positive_count(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Act & Assert
        $this->assertTrue($filter->acceptsWithCount('item', 10, 3), 'weight=10, count=3 のアイテムが受け入れられること');
    }

    #[Test]
    public function throws_on_zero_weight(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('weight');

        // Act
        $filter->accepts('item', 0);
    }

    #[Test]
    public function throws_on_negative_weight(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('weight');

        // Act
        $filter->accepts('item', -1);
    }

    #[Test]
    public function accepts_with_count_throws_on_zero_weight(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('weight');

        // Act
        $filter->acceptsWithCount('item', 0, 1);
    }

    #[Test]
    public function accepts_with_count_throws_on_zero_count(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('count');

        // Act
        $filter->acceptsWithCount('item', 10, 0);
    }

    #[Test]
    public function accepts_with_count_throws_on_negative_count(): void
    {
        // Arrange
        $filter = new StrictValueFilter();

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('count');

        // Act
        $filter->acceptsWithCount('item', 10, -1);
    }
}
