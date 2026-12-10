<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Regression: a nonexistent heroicon name 500s every panel page (it did, for the practice panel). */
class FilamentIconsTest extends TestCase
{
    #[Test]
    public function everyHeroiconReferencedInAppCodeExists(): void
    {
        $missing = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            preg_match_all('/heroicon-([a-z])-([a-z0-9-]+)/', (string) file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);
            foreach ($matches as [$full, $type, $name]) {
                if (! is_file(base_path("vendor/blade-ui-kit/blade-heroicons/resources/svg/{$type}-{$name}.svg"))) {
                    $missing[] = $full.' ('.$file->getFilename().')';
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }
}
