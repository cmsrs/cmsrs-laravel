<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Services\Cmsrs\Cli\RealisticProductGeneratorService;
use Illuminate\Console\Command;
use Throwable;

class GenerateRealisticProducts extends Command
{
    protected $signature = 'cmsrs:generate-realistic-products {--output= : Directory where generated product files will be saved} {--count= : Number of products to generate (default: all)}';

    protected $description = 'Generate realistic demo product cover images';

    public function handle(RealisticProductGeneratorService $generator): int
    {
        $countOption = $this->option('count');
        $count = $countOption === null ? null : filter_var($countOption, FILTER_VALIDATE_INT);
        if ($countOption !== null && ($count === false || $count < 1)) {
            $this->error('The --count option must be a positive integer.');

            return self::FAILURE;
        }

        try {
            $result = $generator->generate($this->option('output'), $count);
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

        return self::SUCCESS;
    }
}
