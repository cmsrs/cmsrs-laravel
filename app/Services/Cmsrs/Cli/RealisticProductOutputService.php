<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Cli;

use Illuminate\Support\Facades\File;

class RealisticProductOutputService
{
    public function defaultOutputDirectory(): string
    {
        return storage_path('app/demo/realistic/products');
    }

    public function clear(): string
    {
        $outputRoot = $this->defaultOutputDirectory();
        File::ensureDirectoryExists($outputRoot);

        foreach (File::directories($outputRoot) as $categoryDirectory) {
            File::deleteDirectory($categoryDirectory);
        }

        File::cleanDirectory($outputRoot);

        return $outputRoot;
    }
}
