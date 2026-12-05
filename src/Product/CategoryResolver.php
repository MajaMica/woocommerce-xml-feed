<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Product;

use Closure;

final class CategoryResolver
{
    /**
     * @param Closure(int): (array{id: int, name: string, parent: int}|null) $termResolver
     */
    public function __construct(
        private readonly Closure $termResolver,
        private readonly CategoryMode $mode = CategoryMode::Legacy
    ) {
    }

    /** @param list<array{id: int, name: string, parent: int}> $terms */
    public function resolve(array $terms): string
    {
        if ($this->mode === CategoryMode::Legacy) {
            return implode(' > ', array_column($terms, 'name'));
        }

        $paths = [];

        foreach ($terms as $term) {
            $path = $this->buildPath($term);

            if ($path !== []) {
                $paths[] = $path;
            }
        }

        $result = [];

        foreach ($paths as $path) {
            if ($this->isAncestorPath($path, $paths)) {
                continue;
            }

            $result[] = implode(
                ' > ',
                array_column($path, 'name')
            );
        }

        return implode(' | ', array_unique($result));
    }

    /**
     * @param array{id: int, name: string, parent: int} $term
     * @return list<array{id: int, name: string, parent: int}>
     */
    private function buildPath(array $term): array
    {
        $path = [];
        $visited = [];

        while (true) {
            $id = $term['id'];

            if ($id <= 0 || isset($visited[$id])) {
                return [];
            }

            $visited[$id] = true;
            $path[] = $term;

            $parentId = $term['parent'];

            if ($parentId === 0) {
                break;
            }

            $parent = ($this->termResolver)($parentId);

            if ($parent === null) {
                break;
            }

            $term = $parent;
        }

        return array_reverse($path);
    }

    /**
     * @param list<array{id: int, name: string, parent: int}> $path
     * @param list<list<array{id: int, name: string, parent: int}>> $paths
     */
    private function isAncestorPath(
        array $path,
        array $paths
    ): bool {
        $ids = array_column($path, 'id');
        $length = count($ids);

        foreach ($paths as $candidate) {
            if (count($candidate) <= $length) {
                continue;
            }

            $candidateIds = array_column($candidate, 'id');

            if (array_slice($candidateIds, 0, $length) === $ids) {
                return true;
            }
        }

        return false;
    }
}
