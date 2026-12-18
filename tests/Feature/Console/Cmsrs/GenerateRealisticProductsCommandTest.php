<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Cmsrs;

use App\Services\Cmsrs\Cli\RealisticProductGeneratorService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateRealisticProductsCommandTest extends TestCase
{
    public function test_it_generates_the_requested_number_of_products(): void
    {
        $storageRoot = sys_get_temp_dir().'/cmsrs-realistic-products-'.uniqid('', true);
        $previousStoragePath = $this->app->storagePath();
        $output = $storageRoot.'/app/demo/realistic/products';
        $count = RealisticProductGeneratorService::MIN_PRODUCTS;

        try {
            $this->app->useStoragePath($storageRoot);

            $this->artisan('cmsrs:generate-realistic-products', [
                'count' => $count,
            ])->expectsOutput('JPG files generated: '.$count)
                ->assertExitCode(0);

            $files = File::allFiles($output);
            $this->assertCount($count, array_filter($files, static fn ($file): bool => $file->getExtension() === 'jpg'));
            $this->assertCount(0, array_filter($files, static fn ($file): bool => $file->getExtension() === 'svg'));
            $this->assertFileExists($output.'/products.json');

            $products = json_decode((string) file_get_contents($output.'/products.json'), true, 512, JSON_THROW_ON_ERROR);
            $this->assertCount($count, $products);
            $this->assertCount($count, array_unique(array_column($products, 'sku')));
        } finally {
            $this->app->useStoragePath($previousStoragePath);
            File::deleteDirectory($storageRoot);
        }
    }
}
