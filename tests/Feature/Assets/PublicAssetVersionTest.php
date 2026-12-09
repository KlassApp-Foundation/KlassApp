<?php

namespace Tests\Feature\Assets;

use App\Support\PublicAsset;
use Tests\TestCase;

/**
 * public/ files are served "max-age=31536000, immutable" on Laravel Cloud, so a page must link
 * them with a version that changes whenever the content changes. Cloud builds give every file
 * the same modification time (1 January 1980), so a filemtime version never changed and
 * browsers kept old CSS and JS after a deploy.
 */
class PublicAssetVersionTest extends TestCase
{
    private const CLOUD_BUILD_MTIME = 315532801;

    public function test_a_page_links_a_new_url_when_a_stylesheet_changes_but_its_time_does_not(): void
    {
        $file = public_path('css/dashboard-refresh.css');
        $original = file_get_contents($file);
        $originalTime = filemtime($file);
        $this->assertIsString($original);

        try {
            touch($file, self::CLOUD_BUILD_MTIME);
            clearstatcache(true, $file);
            PublicAsset::flush();
            $before = $this->linkTo('css/dashboard-refresh.css', $this->get('/login')->assertOk()->getContent());

            file_put_contents($file, $original."\n/* changed by a deploy */\n");
            touch($file, self::CLOUD_BUILD_MTIME);
            clearstatcache(true, $file);
            PublicAsset::flush();
            $after = $this->linkTo('css/dashboard-refresh.css', $this->get('/login')->assertOk()->getContent());
        } finally {
            file_put_contents($file, $original);
            touch($file, $originalTime);
            clearstatcache(true, $file);
            PublicAsset::flush();
        }

        $this->assertNotSame($before, $after, 'The stylesheet URL must change when its content changes.');
        $this->assertStringNotContainsString((string) self::CLOUD_BUILD_MTIME, $after);
    }

    public function test_the_version_follows_the_content_only(): void
    {
        $this->assertSame(PublicAsset::version('css/admin.css'), PublicAsset::version('/css/admin.css'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{12}$/', PublicAsset::version('css/admin.css'));
        $this->assertSame('', PublicAsset::version('css/does-not-exist.css'));
        $this->assertStringEndsWith('/css/does-not-exist.css', PublicAsset::url('css/does-not-exist.css'));
    }

    /** One way to link a public/ file: no view versions by file time or links CSS/JS without a version. */
    public function test_views_link_public_css_and_js_only_through_public_asset(): void
    {
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $path) {
            if (! str_ends_with((string) $path, '.blade.php')) {
                continue;
            }
            $text = (string) file_get_contents((string) $path);
            $rel = str_replace(resource_path('views').'/', '', (string) $path);
            if (str_contains($text, 'filemtime(')) {
                $offenders[] = $rel.': filemtime';
            }
            if (preg_match('/(?<![:\w])(?:asset|url)\(\s*[\'"][^\'"]+\.(?:css|js)[\'"]\s*\)/', $text)) {
                $offenders[] = $rel.': unversioned asset()';
            }
            if (preg_match('/(?:href|src)="\/(?:css|js)\/[^"]+"/', $text)) {
                $offenders[] = $rel.': raw /css or /js path';
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_pages_are_not_kept_in_a_browser_or_shared_cache(): void
    {
        $control = (string) $this->get('/login')->assertOk()->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $control);
        $this->assertStringContainsString('private', $control);
    }

    private function linkTo(string $path, string|false $html): string
    {
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('#href="([^"]*'.preg_quote($path, '#').'[^"]*)"#', $html, $m), 'No link to '.$path);

        return $m[1];
    }
}
