<?php

declare(strict_types=1);

namespace ZenCode\CommerceFeed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZenCode\CommerceFeed\Xml\XmlFeedWriter;

final class XmlFeedWriterIoTest extends TestCase
{
    public function testDetectsDiskWriteFailure(): void
    {
        if (PHP_OS_FAMILY !== 'Linux' || !is_writable('/dev/full')) {
            self::markTestSkipped('Requires Linux /dev/full.');
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to write XML output.');

        (new XmlFeedWriter())->toFile([], '/dev/full');
    }

    public function testRejectsInvalidOutputDirectory(): void
    {
        $path = sys_get_temp_dir()
            . '/zen-missing-'
            . bin2hex(random_bytes(16))
            . '/feed.xml';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to open XML output file.');

        (new XmlFeedWriter())->toFile([], $path);
    }
}
