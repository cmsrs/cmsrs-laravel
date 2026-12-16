<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Cmsrs;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class GenerateRealisticProductsCommandTest extends TestCase
{
    public function test_it_generates_the_requested_number_of_products(): void
    {
        $output = sys_get_temp_dir().'/cmsrs-realistic-products-'.uniqid('', true);

        try {
            $this->artisan('cmsrs:generate-realistic-products', [
                '--count' => 2,
                '--output' => $output,
            ])->expectsOutput('JPG files generated: 2')
                ->assertExitCode(0);

            $files = File::allFiles($output);
            $this->assertCount(2, array_filter($files, static fn ($file): bool => $file->getExtension() === 'jpg'));
            $this->assertCount(0, array_filter($files, static fn ($file): bool => $file->getExtension() === 'svg'));
            $this->assertFileDoesNotExist($output.'/products.json');
        } finally {
            File::deleteDirectory($output);
        }
    }
}
