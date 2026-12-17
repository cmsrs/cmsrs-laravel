<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Cmsrs;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateSiteMapTest extends TestCase
{
    use RefreshDatabase;

    private string $testPublicPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testPublicPath = sys_get_temp_dir().'/cmsrs-sitemap-test-'.Str::uuid();
        $this->app->usePublicPath($this->testPublicPath);
        File::ensureDirectoryExists($this->testPublicPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testPublicPath);
        parent::tearDown();
    }

    public function test_create_site_map_command_runs_successfully(): void
    {
        $siteMapPath = public_path('sitemap.txt');

        if (file_exists($siteMapPath)) {
            unlink($siteMapPath);
        }

        $this->artisan('cmsrs:create-site-map')
            ->assertExitCode(0);

        $this->assertFileExists($siteMapPath);
    }

    public function test_sitemap_file_is_not_empty(): void
    {
        $siteMapPath = public_path('sitemap.txt');

        $this->artisan('cmsrs:create-site-map')
            ->assertExitCode(0);

        $this->assertFileExists($siteMapPath);

        $content = file_get_contents($siteMapPath);

        $this->assertNotFalse($content);
        $this->assertNotEmpty($content);
    }
}
