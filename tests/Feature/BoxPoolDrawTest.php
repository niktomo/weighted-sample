<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Pool\BoxPool;
use WeightedSample\Randomizer\SeededRandomizer;

/**
 * BoxPool が在庫の消費・枯渇したアイテムの除外・残りの再重み付けをつないで抽選することを確認する。
 * 空のプール・drawMany の件数などの場合分けは Unit（BoxPoolTest）で検証する。
 */
class BoxPoolDrawTest extends TestCase
{
    #[Test]
    public function each_item_is_drawn_exactly_its_stock_until_the_pool_is_empty(): void
    {
        // Given: 在庫 1 / 2 / 3 のボックス
        $pool = BoxPool::of(
            [
                ['id' => 1, 'weight' => 10, 'stock' => 1],
                ['id' => 2, 'weight' => 20, 'stock' => 2],
                ['id' => 3, 'weight' => 70, 'stock' => 3],
            ],
            static fn (array $item): int => $item['weight'],
            static fn (array $item): int => $item['stock'],
        );

        // When: 空になるまで引く
        $drawn = $pool->drawMany(PHP_INT_MAX);

        // Then
        $counts = array_count_values(array_column($drawn, 'id'));
        ksort($counts);
        $this->assertSame([1 => 1, 2 => 2, 3 => 3], $counts, '各アイテムがちょうど在庫の回数だけ引かれること');
        $this->assertTrue($pool->isEmpty(), '全在庫を消費するとプールが空になること');
    }

    /**
     * 仕様: 当選確率は在庫がある間は「重み」だけで決まり、残り在庫数には比例しない。
     */
    #[Test]
    public function first_draw_probability_depends_on_weight_not_on_stock(): void
    {
        // Given: 重みが同じで在庫が 1 と 9 のアイテム
        $items = [
            ['id' => 'Gold',   'weight' => 50, 'stock' => 1],
            ['id' => 'Bronze', 'weight' => 50, 'stock' => 9],
        ];
        $trials    = 10_000;
        $goldFirst = 0;

        // When: 試行ごとにシードを変えて、初回に Gold が出る回数を数える
        for ($trial = 0; $trial < $trials; $trial++) {
            $pool = BoxPool::of(
                $items,
                static fn (array $item): int => $item['weight'],
                static fn (array $item): int => $item['stock'],
                randomizer: new SeededRandomizer($trial),
            );

            if ($pool->draw()['id'] === 'Gold') {
                $goldFirst++;
            }
        }

        // Then: 在庫比 1:9（10%）ではなく、重み比 50:50 になる（3σ = 1.5%）
        $goldRate = $goldFirst / $trials;
        $this->assertEqualsWithDelta(0.50, $goldRate, 0.015, "Gold の初回当選率が在庫ではなく重みで決まり約 50% になること（実測: {$goldRate}）");
    }

    #[Test]
    public function remaining_items_are_reweighted_after_an_item_runs_out(): void
    {
        // Given: A(w=90, stock=1), B(w=5), C(w=5)。A が尽きると B:C = 50:50 になるはず
        $items = [
            ['id' => 'A', 'weight' => 90, 'stock' => 1],
            ['id' => 'B', 'weight' => 5,  'stock' => 5],
            ['id' => 'C', 'weight' => 5,  'stock' => 5],
        ];
        $trials = 10_000;
        $bCount = 0;
        $cCount = 0;

        // When: A が出るまで引き、A が除外された直後の 1 回を記録する
        for ($trial = 0; $trial < $trials; $trial++) {
            $pool = BoxPool::of(
                $items,
                static fn (array $item): int => $item['weight'],
                static fn (array $item): int => $item['stock'],
                randomizer: new SeededRandomizer($trial),
            );

            while (! $pool->isEmpty() && $pool->draw()['id'] !== 'A') {
                // A が出るまで消費
            }

            if (! $pool->isEmpty()) {
                $pool->draw()['id'] === 'B' ? $bCount++ : $cCount++;
            }
        }

        // Then: A 除外後の B の出現率が 50% ±1.5%（3σ）
        $total = $bCount + $cCount;
        $this->assertGreaterThan(0, $total, 'A 除外後に B または C が引かれていること');
        $bRate = $bCount / $total;
        $this->assertEqualsWithDelta(0.50, $bRate, 0.015, "A 除外後は残りの重みで再配分され、B の出現率が約 50% になること（実測: {$bRate}）");
    }
}
