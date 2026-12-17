<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Services\Cmsrs\Cli\RealisticProductOutputService;
use Illuminate\Console\Command;
use Throwable;

class ClearRealisticProductsFromStorage extends Command
{
    protected $signature = 'clear-realistic-products-from-storage';

    protected $description = 'Delete generated realistic product files';

    public function handle(RealisticProductOutputService $output): int
    {
        try {
            $directory = $output->clear();
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Realistic product files deleted.');
        $this->line('Output directory: '.$directory);

        return self::SUCCESS;
    }
}
