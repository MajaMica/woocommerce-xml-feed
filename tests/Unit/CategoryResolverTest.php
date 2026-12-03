<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\CategoryMode;
use ZenCode\CommerceFeed\Product\CategoryResolver;

final class CategoryResolverTest extends TestCase
{
    private static function terms(): array
    {
        return [
            1 => ['id' => 1, 'name' => 'Furniture', 'parent' => 0],
            2 => ['id' => 2, 'name' => 'Living Room', 'parent' => 1],
            3 => ['id' => 3, 'name' => 'Sofas', 'parent' => 2],
            4 => ['id' => 4, 'name' => 'Chairs', 'parent' => 2],
            5 => ['id' => 5, 'name' => 'Lighting', 'parent' => 0],
            6 => ['id' => 6, 'name' => 'Floor Lamps', 'parent' => 5],
            7 => ['id' => 7, 'name' => 'Čelični stolovi', 'parent' => 1],
            8 => ['id' => 8, 'name' => 'Home & Garden', 'parent' => 0],
            9 => ['id' => 9, 'name' => 'Orphan', 'parent' => 999],
            10 => ['id' => 10, 'name' => 'Cycle A', 'parent' => 11],
            11 => ['id' => 11, 'name' => 'Cycle B', 'parent' => 10],
            12 => ['id' => 12, 'name' => 'Self Cycle', 'parent' => 12],
        ];
    }

    #[DataProvider('categoryCases')]
    public function testResolve(
        array $assignedIds,
        CategoryMode $mode,
        string $expected
    ): void {
        $terms = self::terms();

        $resolver = new CategoryResolver(
            static fn (int $id): ?array => $terms[$id] ?? null,
            $mode
        );

        $assigned = array_map(
            static fn (int $id): array => $terms[$id],
            $assignedIds
        );

        self::assertSame(
            $expected,
            $resolver->resolve($assigned)
        );
    }

    public static function categoryCases(): array
    {
        $legacy = CategoryMode::Legacy;
        $hierarchical = CategoryMode::Hierarchical;

        return [
            'legacy empty' => [
                [], $legacy, '',
            ],
            'legacy single category' => [
                [3], $legacy, 'Sofas',
            ],
            'legacy multiple categories' => [
                [3, 6], $legacy, 'Sofas > Floor Lamps',
            ],
            'legacy original order' => [
                [3, 1, 2], $legacy, 'Sofas > Furniture > Living Room',
            ],
            'hierarchical empty' => [
                [], $hierarchical, '',
            ],
            'root category' => [
                [1], $hierarchical, 'Furniture',
            ],
            'two levels' => [
                [2], $hierarchical, 'Furniture > Living Room',
            ],
            'three levels' => [
                [3], $hierarchical, 'Furniture > Living Room > Sofas',
            ],
            'redundant parent' => [
                [1, 3], $hierarchical, 'Furniture > Living Room > Sofas',
            ],
            'all ancestors assigned' => [
                [1, 2, 3], $hierarchical, 'Furniture > Living Room > Sofas',
            ],
            'independent branches' => [
                [3, 6], $hierarchical,
                'Furniture > Living Room > Sofas | Lighting > Floor Lamps',
            ],
            'sibling categories' => [
                [3, 4], $hierarchical,
                'Furniture > Living Room > Sofas | Furniture > Living Room > Chairs',
            ],
            'duplicate paths' => [
                [3, 3], $hierarchical, 'Furniture > Living Room > Sofas',
            ],
            'unicode category' => [
                [7], $hierarchical, 'Furniture > Čelični stolovi',
            ],
            'special characters' => [
                [8], $hierarchical, 'Home & Garden',
            ],
            'missing parent' => [
                [9], $hierarchical, 'Orphan',
            ],
            'cyclic hierarchy' => [
                [10], $hierarchical, '',
            ],
            'self referencing category' => [
                [12], $hierarchical, '',
            ],
            'valid category alongside cycle' => [
                [10, 3], $hierarchical, 'Furniture > Living Room > Sofas',
            ],
        ];
    }

    public function testDefaultModePreservesLegacyBehavior(): void
    {
        $terms = self::terms();

        $resolver = new CategoryResolver(
            static fn (int $id): ?array => $terms[$id] ?? null
        );

        self::assertSame(
            'Sofas > Floor Lamps',
            $resolver->resolve([$terms[3], $terms[6]])
        );
    }

    public function testLegacyModeDoesNotResolveParents(): void
    {
        $terms = self::terms();
        $calls = 0;

        $resolver = new CategoryResolver(
            static function (int $id) use (&$calls): ?array {
                $calls++;

                return null;
            }
        );

        $resolver->resolve([$terms[3]]);

        self::assertSame(0, $calls);
    }
}
