<?php

declare(strict_types=1);

namespace App\Console\Commands\Cmsrs;

use App\Services\Cmsrs\Navigation\SiteMapService;
use Illuminate\Console\Command;

class CreateSiteMap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cmsrs:create-site-map';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command create site map (the script creates a sitemap in txt format)';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(
        private readonly SiteMapService $siteMapService,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $urls = $this->siteMapService->getUrls();
        $siteMapContents = implode("\n", $urls)."\n";
        file_put_contents(public_path('sitemap.txt'), $siteMapContents);

        return 0;
    }
}
