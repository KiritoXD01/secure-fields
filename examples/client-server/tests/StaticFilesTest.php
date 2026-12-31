<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Examples\ClientServer\StaticFiles;

final class StaticFilesTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/secure-fields-static-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/dist', 0700, true);
        mkdir($this->root . '/node_modules/libsodium-wrappers', 0700, true);
        mkdir($this->root . '/node_modules/libsodium', 0700, true);
        file_put_contents($this->root . '/dist/index.js', 'export const demo = true;');
        file_put_contents($this->root . '/secret.txt', 'must-not-be-served');
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testServesMappedSdkFile(): void
    {
        $files = new StaticFiles($this->root . '/dist', $this->root . '/node_modules');
        $result = $files->serve('/vendor/secure-fields/index.js');
        self::assertNotNull($result);
        self::assertSame(200, $result->status);
        self::assertSame('export const demo = true;', $result->body);
        self::assertSame('text/javascript; charset=utf-8', $result->headers['Content-Type']);
    }

    public function testRejectsPathTraversal(): void
    {
        $files = new StaticFiles($this->root . '/dist', $this->root . '/node_modules');
        $result = $files->serve('/vendor/secure-fields/../secret.txt');
        self::assertNull($result);
    }

    public function testIgnoresUnmappedPaths(): void
    {
        $files = new StaticFiles($this->root . '/dist', $this->root . '/node_modules');
        self::assertNull($files->serve('/private/keypair.json'));
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $items = scandir($path);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $child = $path . '/' . $item;
            if (is_dir($child)) {
                $this->removeTree($child);
            } else {
                unlink($child);
            }
        }

        rmdir($path);
    }
}
