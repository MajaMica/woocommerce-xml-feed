<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZenCode\CommerceFeed\Product\ImageResolver;

final class ImageResolverTest extends TestCase
{
    #[DataProvider('imageCases')]
    public function testResolve(
        int $featuredId,
        array $galleryIds,
        array $attachments,
        array $expected
    ): void {
        $resolver = new ImageResolver(
            static fn (int $id) => $attachments[$id] ?? false
        );

        self::assertSame(
            $expected,
            $resolver->resolve($featuredId, $galleryIds)
        );
    }

    public static function imageCases(): array
    {
        $first = 'https://example.com/first.jpg';
        $second = 'https://example.com/second.jpg';
        $third = 'https://example.com/third.jpg';

        return [
            'no images' => [
                0, [], [], [],
            ],
            'featured only' => [
                1, [],
                [1 => $first],
                [$first],
            ],
            'gallery only' => [
                0, [2, 3],
                [2 => $second, 3 => $third],
                [$second, $third],
            ],
            'featured before gallery' => [
                1, [3, 2],
                [1 => $first, 2 => $second, 3 => $third],
                [$first, $third, $second],
            ],
            'duplicate attachment IDs' => [
                1, [1, 2, 2],
                [1 => $first, 2 => $second],
                [$first, $second],
            ],
            'duplicate URLs' => [
                1, [2, 3],
                [1 => $first, 2 => $first, 3 => $third],
                [$first, $third],
            ],
            'missing featured image' => [
                1, [2],
                [2 => $second],
                [$second],
            ],
            'missing gallery image' => [
                1, [2, 3],
                [1 => $first, 3 => $third],
                [$first, $third],
            ],
            'invalid attachment IDs' => [
                0, [-1, 0, 2],
                [-1 => $first, 0 => $first, 2 => $second],
                [$second],
            ],
            'empty URLs' => [
                1, [2, 3],
                [1 => '', 2 => ' ', 3 => $third],
                [$third],
            ],
            'URL query parameters preserved' => [
                1, [],
                [1 => $first . '?width=800&height=600'],
                [$first . '?width=800&height=600'],
            ],
            'numeric string attachment IDs' => [
                1, ['2', '3'],
                [1 => $first, 2 => $second, 3 => $third],
                [$first, $second, $third],
            ],
        ];
    }

    public function testEachAttachmentIsResolvedOnce(): void
    {
        $calls = [];

        $resolver = new ImageResolver(
            static function (int $id) use (&$calls): string {
                $calls[] = $id;

                return "https://example.com/{$id}.jpg";
            }
        );

        $resolver->resolve(1, [1, 2, 2, 3]);

        self::assertSame([1, 2, 3], $calls);
    }
}
