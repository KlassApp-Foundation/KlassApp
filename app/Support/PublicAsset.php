<?php

/**
 * SPDX-License-Identifier: MIT
 */

namespace App\Support;

/**
 * The one way a page links a file from public/ (CSS, JS, images) that Vite does not build.
 *
 * Laravel Cloud serves public/ files with "Cache-Control: max-age=31536000, immutable", so a
 * browser keeps a file for a year and never asks again for the same URL. The URL must therefore
 * change whenever the file's content changes. The file's modification time cannot be the version:
 * Cloud builds give every file the same fixed time (1 January 1980), so a filemtime version never
 * changed between deploys and browsers kept old CSS and JS after a deploy. The version is a hash of
 * the file's content, read once per file per process.
 */
final class PublicAsset
{
    /** @var array<string, string> path => version */
    private static array $versions = [];

    /** Absolute URL to the public/ file with a content version, e.g. /css/admin.css?v=3f2a9c01b7de. */
    public static function url(string $path): string
    {
        $path = ltrim($path, '/');
        $version = self::version($path);

        return asset($path).($version !== '' ? '?v='.$version : '');
    }

    /** First 12 hex characters of the file's content hash; empty when the file is missing. */
    public static function version(string $path): string
    {
        $path = ltrim($path, '/');
        if (! array_key_exists($path, self::$versions)) {
            $file = public_path($path);
            $hash = is_file($file) ? hash_file('xxh128', $file) : false;
            self::$versions[$path] = $hash === false ? '' : substr($hash, 0, 12);
        }

        return self::$versions[$path];
    }

    /** Forget remembered versions (tests that change a file in the same process). */
    public static function flush(): void
    {
        self::$versions = [];
    }
}
