<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Services\Cmsrs\Cli\RealisticProductGeneratorService;
use Illuminate\Console\Command;
use Throwable;

class GenerateRealisticProducts extends Command
{
    protected $signature = 'cmsrs:generate-realistic-products {--output= : Directory where generated product files will be saved}';

    protected $description = 'Generate the realistic demo product covers and products.json catalog';

    public function handle(RealisticProductGeneratorService $generator): int
    {
        try {
            $result = $generator->generate($this->option('output'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('PRODUCT GENERATOR FINISHED');
        $this->line('Products generated: '.$result['products']);
        $this->line('SVG files:          '.$result['products']);
        $this->line('JPG files:          '.$result['products']);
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
        $this->line('JSON file:        '.$result['output'].'/products.json');

        return self::SUCCESS;
    }
}
