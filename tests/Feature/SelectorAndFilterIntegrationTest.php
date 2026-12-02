<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Filter\CompositeFilter;
use WeightedSample\Filter\PositiveValueFilter;
use WeightedSample\Filter\StrictValueFilter;
use WeightedSample\Pool\BoxPool;
use WeightedSample\Pool\WeightedPool;
use WeightedSample\Randomizer\SeededRandomizer;

/**
 * 利用者が組み立てたフィルターがプールの構築につながることを確認する。
 * フィルターごとの判定の場合分けは Unit（Filter/*Test）で検証する。
 */
class SelectorAndFilterIntegrationTest extends TestCase
{
    #[Test]
    public function composite_filter_excludes_items_failing_any_inner_filter(): void
    {
        // Given: weight=0 のアイテムを含むリストと、PositiveValueFilter を先頭に置いた CompositeFilter
        $items = [
            ['id' => 'valid',   'weight' => 50],
            ['id' => 'invalid', 'weight' => 0],
        ];
        $filter = new CompositeFilter([new PositiveValueFilter(), new StrictValueFilter()]);

        // When
        $pool = WeightedPool::of($items, static fn (array $item): int => $item['weight'], filter: $filter);

        // Then
        for ($i = 0; $i < 20; $i++) {
            $this->assertSame('valid', $pool->draw()['id'], 'weight=0 のアイテムはフィルターで除外されること');
        }
    }

    #[Test]
    public function composite_filter_with_box_pool_draws_each_item_exactly_its_stock(): void
    {
        // Given: CompositeFilter を渡した BoxPool（stock 合計 = 5）
        $pool = BoxPool::of(
            [
                ['id' => 1, 'weight' => 60, 'stock' => 3],
                ['id' => 2, 'weight' => 40, 'stock' => 2],
            ],
            static fn (array $item): int => $item['weight'],
            static fn (array $item): int => $item['stock'],
            filter: new CompositeFilter([new PositiveValueFilter()]),
            randomizer: new SeededRandomizer(7),
        );

        // When: 空になるまで引く
        $drawn = $pool->drawMany(PHP_INT_MAX);

        // Then
        $counts = array_count_values(array_column($drawn, 'id'));
        ksort($counts);
        $this->assertSame([1 => 3, 2 => 2], $counts, '各アイテムがちょうど stock の回数だけ引かれること');
        $this->assertTrue($pool->isEmpty(), '全 stock を消費するとプールが空になること');
    }
}
