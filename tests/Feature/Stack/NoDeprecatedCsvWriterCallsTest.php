<?php

namespace Tests\Feature\Stack;

use League\Csv\Writer;
use Tests\TestCase;

/**
 * league/csv 9.27 deprecated createFromFileObject() and 9.18 deprecated output();
 * on PHP 8.5 every CSV export logged both. The app uses from() and download().
 */
class NoDeprecatedCsvWriterCallsTest extends TestCase
{
    public function test_app_code_calls_no_deprecated_csv_writer_method(): void
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            if (preg_match_all('/Writer::createFromFileObject\(|\$csv->output\(/', $source, $m)) {
                $found[] = str_replace(base_path().'/', '', $file->getPathname()).' ('.count($m[0]).')';
            }
        }

        $this->assertSame([], $found);
    }

    public function test_the_csv_writer_the_exports_use_raises_no_deprecation(): void
    {
        $deprecations = [];
        set_error_handler(function (int $level, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $csv = Writer::from(new \SplTempFileObject());
            $csv->insertOne(['KLS number', 'Name']);
            $csv->insertOne(['KLS0000001', 'Example Learner']);
            $content = $csv->toString();
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
        $this->assertSame("\"KLS number\",Name\nKLS0000001,\"Example Learner\"\n", $content);
    }
}
