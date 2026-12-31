<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer;

/**
 * Serves built SDK files and libsodium.js modules for the local demo.
 * Private key files are never mapped here.
 */
final class StaticFiles
{
    /**
     * @var array<string, string>
     */
    private const MIME_TYPES = [
        'js' => 'text/javascript; charset=utf-8',
        'mjs' => 'text/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'html' => 'text/html; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'map' => 'application/json; charset=utf-8',
        'wasm' => 'application/wasm',
    ];

    public function __construct(
        private readonly string $javascriptDist,
        private readonly string $nodeModules,
    ) {
    }

    public function serve(string $path): ?HttpResult
    {
        $mapped = $this->map($path);
        if ($mapped === null) {
            return null;
        }

        if (!is_file($mapped) || !is_readable($mapped)) {
            return HttpResult::text(404, 'not_found');
        }

        $extension = strtolower(pathinfo($mapped, PATHINFO_EXTENSION));
        $mime = self::MIME_TYPES[$extension] ?? 'application/octet-stream';
        $contents = file_get_contents($mapped);
        if ($contents === false) {
            return HttpResult::text(500, 'unreadable');
        }

        return new HttpResult(200, ['Content-Type' => $mime], $contents);
    }

    private function map(string $path): ?string
    {
        if (str_contains($path, "\0") || str_contains($path, '..')) {
            return null;
        }

        $prefixes = [
            '/vendor/secure-fields/' => $this->javascriptDist,
            '/vendor/libsodium-wrappers/' => $this->nodeModules . '/libsodium-wrappers',
            '/vendor/libsodium/' => $this->nodeModules . '/libsodium',
        ];

        foreach ($prefixes as $prefix => $root) {
            if (!str_starts_with($path, $prefix)) {
                continue;
            }

            $relative = substr($path, strlen($prefix));
            if ($relative === '' || str_starts_with($relative, '/')) {
                return null;
            }

            $candidate = $root . '/' . $relative;
            $realRoot = realpath($root);
            $realFile = realpath($candidate);
            if ($realRoot === false || $realFile === false) {
                return $candidate;
            }

            if (!str_starts_with($realFile, $realRoot . DIRECTORY_SEPARATOR) && $realFile !== $realRoot) {
                return null;
            }

            return $realFile;
        }

        return null;
    }
}
