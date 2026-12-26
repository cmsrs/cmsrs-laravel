<?php

declare(strict_types=1);

namespace App\Data\Cmsrs\Demo;

use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;

interface DemoDataInterface
{
    /**
     * @param  list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>  $tags
     * @return array<string, Page>
     */
    public function pagesAndMenu(array $tags, bool $unitTest = false): array;

    /**
     * @param  list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>  $tags
     * @param  array<string, Page>  $p
     * @return list<Product>
     */
    public function product(array $tags, array $p, bool $unitTest = false, ?int $countProducts = null): array;

    /**
     * @return array<string, list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>>
     */
    public function createTags(): array;
}
