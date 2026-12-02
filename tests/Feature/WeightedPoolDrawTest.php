<?php

declare(strict_types=1);

namespace WeightedSample\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WeightedSample\Pool\WeightedPool;
use WeightedSample\Randomizer\SeededRandomizer;

/**
 * WeightedPool が フィルター・セレクター・ランダマイザーをつないで抽選することを確認する。
 * セレクターごとの分布やアイテム数・重みの場合分けは Unit（各 Selector / WeightedPoolTest）で検証する。
 */
class WeightedPoolDrawTest extends TestCase
{
    #[Test]
    public function items_are_drawn_in_proportion_to_their_weights(): void
    {
        // Given: 重み 1 : 9 : 90 のガチャ
        $pool = WeightedPool::of(
            [
                ['name' => 'Rare',   'weight' => 1],
                ['name' => 'Medium', 'weight' => 9],
                ['name' => 'Common', 'weight' => 90],
            ],
            static fn (array $item): int => $item['weight'],
            randomizer: new SeededRandomizer(42),
        );
        $draws  = 100_000;
        $counts = ['Rare' => 0, 'Medium' => 0, 'Common' => 0];

        // When: 10 万回引く
        for ($i = 0; $i < $draws; $i++) {
            $counts[$pool->draw()['name']]++;
        }

        // Then: 出現率が重みの比に一致する（3σ ≈ 0.3% に対して ±0.5% で判定）
        $this->assertEqualsWithDelta(1.0, $counts['Rare'] / $draws * 100, 0.5, 'Rare (weight=1) の出現率が 1% ±0.5% であること');
        $this->assertEqualsWithDelta(9.0, $counts['Medium'] / $draws * 100, 0.5, 'Medium (weight=9) の出現率が 9% ±0.5% であること');
        $this->assertEqualsWithDelta(90.0, $counts['Common'] / $draws * 100, 0.5, 'Common (weight=90) の出現率が 90% ±0.5% であること');
    }

    #[Test]
    public function seeded_pool_replays_the_same_draws_in_a_new_session(): void
    {
        // Given: 保存しておいたシードで、プールを作り直して抽選をやり直す
        $items = [
            ['tier' => 'SSR', 'weight' => 3],
            ['tier' => 'SR',  'weight' => 17],
            ['tier' => 'R',   'weight' => 80],
        ];
        $session = static function () use ($items): array {
            $pool = WeightedPool::of(
                $items,
                static fn (array $item): int => $item['weight'],
                randomizer: new SeededRandomizer(20240101),
            );

            return array_map(static fn (int $_): string => $pool->draw()['tier'], range(1, 20));
        };

        // When
        $first  = $session();
        $replay = $session();

        // Then
        $this->assertSame($first, $replay, '同じシードならセッションをまたいでも同じ抽選列が再現されること');
    }
}
