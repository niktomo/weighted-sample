<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Unit\Filter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Filter\PositiveValueFilter;

class PositiveValueFilterTest extends TestCase
{
    #[Test]
    public function accepts_positive_weight(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertTrue($filter->accepts('item', 1), 'weight=1 のアイテムが受け入れられること');
        $this->assertTrue($filter->accepts('item', 100), 'weight=100 のアイテムが受け入れられること');
    }

    #[Test]
    public function accepts_with_count_positive_weight_and_positive_count(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertTrue($filter->acceptsWithCount('item', 10, 1), 'weight=10, count=1 のアイテムが受け入れられること');
        $this->assertTrue($filter->acceptsWithCount('item', 10, 99), 'weight=10, count=99 のアイテムが受け入れられること');
    }

    #[Test]
    public function rejects_zero_weight(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertFalse($filter->accepts('item', 0), 'weight=0 のアイテムが除外されること');
    }

    #[Test]
    public function rejects_negative_weight(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertFalse($filter->accepts('item', -1), 'weight=-1 のアイテムが除外されること');
    }

    #[Test]
    public function accepts_with_count_rejects_zero_weight(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertFalse($filter->acceptsWithCount('item', 0, 5), 'weight=0, count=5 のアイテムが除外されること');
    }

    #[Test]
    public function accepts_with_count_rejects_zero_count(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertFalse($filter->acceptsWithCount('item', 10, 0), 'weight=10, count=0 のアイテムが除外されること');
    }

    #[Test]
    public function accepts_with_count_rejects_negative_count(): void
    {
        // Arrange
        $filter = new PositiveValueFilter();

        // Act & Assert
        $this->assertFalse($filter->acceptsWithCount('item', 10, -1), 'weight=10, count=-1 のアイテムが除外されること');
    }
}
