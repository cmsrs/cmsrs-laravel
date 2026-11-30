<?php

declare(strict_types=1);

namespace App\Data\Cmsrs\Demo;

use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;

interface DemoDataInterface
{
    /**
     * @return array<string, Page>
     */
    public function pagesAndMenu(array $tags, bool $unitTest = false): array;

    /**
     * @param  array<string, Page>  $p
     * @return list<Product>
     */
    public function product(array $tags, array $p, bool $unitTest = false): array;


    public function createTags() : array;
        
}
