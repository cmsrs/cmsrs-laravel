<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Services\Cmsrs\Cli\RealisticProductGeneratorService;
use Illuminate\Console\Command;
use Throwable;

class GenerateRealisticProducts extends Command
{
    protected $signature = 'cmsrs:generate-realistic-products {count=88 : Number of products to generate}';

    protected $description = 'Generate realistic demo products and cover images';

    public function handle(RealisticProductGeneratorService $generator): int
    {    
        $count = filter_var($this->argument('count'), FILTER_VALIDATE_INT);        
        if ($count === false || $count < 1) {
            $this->error('The product count must be a positive integer.');

            return self::FAILURE;
        }

        if ($count < RealisticProductGeneratorService::MIN_PRODUCTS ) {
            $this->warn('The product count is less than '.RealisticProductGeneratorService::MIN_PRODUCTS.'. This may result in a limited variety of products.');
            return self::FAILURE;
        }

        try {
            $result = $generator->generate($count);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('PRODUCT GENERATOR FINISHED');
        $this->line('JPG files generated: '.$result['products']);
        $this->newLine();
        $this->line('CATEGORY SUMMARY:');

        foreach ($result['categories'] as $category => $count) {
            [$top, $leaf] = match ($category) {
                'it_books', 'education' => ['books', $category],
                default => ['digital_products', $category],
            };
            $this->line("{$top}/{$leaf}: {$count} products");
        }

        $this->newLine();
        $this->line('Output directory: '.$result['output']);
        $this->line('Product JSON: '.$result['output'].'/products.json');

        return self::SUCCESS;
    }
}
