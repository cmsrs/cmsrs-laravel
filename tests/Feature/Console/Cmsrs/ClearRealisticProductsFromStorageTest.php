<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Cmsrs;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ClearRealisticProductsFromStorageTest extends TestCase
{
    public function test_it_removes_all_contents_of_the_realistic_products_directory(): void
    {
        $storageRoot = sys_get_temp_dir().'/cmsrs-realistic-products-'.uniqid('', true);
        $previousStoragePath = $this->app->storagePath();
        $output = $storageRoot.'/app/demo/realistic/products';

        try {
            $this->app->useStoragePath($storageRoot);
            File::ensureDirectoryExists($output.'/books/it_books');
            File::ensureDirectoryExists($output.'/digital_products/e_books');
            File::ensureDirectoryExists($output.'/other/nested');
            File::put($output.'/books/it_books/photo_00001.jpg', 'cover');
            File::put($output.'/digital_products/e_books/photo_00002.jpg', 'cover');
            File::put($output.'/other/nested/extra.txt', 'extra');
            File::put($output.'/products.json', '[]');

            $this->artisan('clear-realistic-products-from-storage')
                ->expectsOutput('Realistic product files deleted.')
                ->expectsOutput('Output directory: '.$output)
                ->assertExitCode(0);

            $this->assertDirectoryExists($output);
            $this->assertSame([], File::allFiles($output));
            $this->assertSame([], File::directories($output));
        } finally {
            $this->app->useStoragePath($previousStoragePath);
            File::deleteDirectory($storageRoot);
        }
    }
}
