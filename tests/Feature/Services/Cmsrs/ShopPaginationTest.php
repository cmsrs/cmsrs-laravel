<?php

namespace Tests\Feature\Services\Cmsrs;

use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\Cms\MenuService;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\Navigation\UrlService;
use App\Services\Cmsrs\Shop\Product\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ShopPaginationTest extends Base
{
    use RefreshDatabase;

    private string $shopUrl;

    /** @var array<string, Product> */
    private array $products;

    protected function setUp(): void
    {
        putenv('LANGS="en"');
        putenv('API_SECRET=""');
        putenv('CURRENCY="USD"');
        putenv('CACHE_ENABLE=false');
        putenv('CACHE_ENABLE_FILE="app/cache_enable_test.txt"');
        putenv('DEMO_STATUS=false');
        putenv('IS_SHOP=true');
        putenv('IS_LOGIN=true');
        putenv('IS_REGISTER=true');
        putenv('IS_HEADLESS=false');
        putenv('IS_SSR=true');

        parent::setUp();

        config(['cmsrs.pagination_front' => 2]);

        $menu = app(MenuService::class)->wrapCreate([
            'name' => ['en' => 'Pagination test menu'],
        ]);

        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Pagination test shop'],
            'url_slug' => ['en' => 'pagination-test-shop'],
            'short_title' => ['en' => 'pagination-test-shop'],
            'published' => 1,
            'type' => 'shop',
            'content' => ['en' => 'Shop content'],
            'menu_id' => $menu->id,
        ]);

        $productService = app(ProductService::class);
        $this->products = [];
        foreach ([
            'SORT-A' => ['name' => 'Bravo', 'price' => 30],
            'SORT-B' => ['name' => 'Alpha', 'price' => 10],
            'SORT-C' => ['name' => 'Charlie', 'price' => 20],
        ] as $sku => $productData) {
            $this->products[$sku] = $productService->wrapCreate([
                'product_name' => ['en' => $productData['name']],
                'product_description' => ['en' => $productData['name'].' description'],
                'sku' => $sku,
                'price' => $productData['price'],
                'published' => 1,
                'page_id' => $page->id,
            ]);
        }

        $timestamps = [
            'SORT-A' => ['created_at' => '2024-01-03 00:00:00', 'updated_at' => '2024-01-01 00:00:00'],
            'SORT-B' => ['created_at' => '2024-01-01 00:00:00', 'updated_at' => '2024-01-03 00:00:00'],
            'SORT-C' => ['created_at' => '2024-01-02 00:00:00', 'updated_at' => '2024-01-02 00:00:00'],
        ];
        foreach ($timestamps as $sku => $values) {
            Product::query()->whereKey($this->products[$sku]->id)->update($values);
        }

        $this->shopUrl = app(UrlService::class)->getUrl($page, 'en');
    }

    public function test_shop_products_sort_ascending_and_descending_by_all_supported_columns(): void
    {
        $expectedOrders = [
            'created_at' => [
                'asc' => ['SORT-B', 'SORT-C', 'SORT-A'],
                'desc' => ['SORT-A', 'SORT-C', 'SORT-B'],
            ],
            'updated_at' => [
                'asc' => ['SORT-A', 'SORT-C', 'SORT-B'],
                'desc' => ['SORT-B', 'SORT-C', 'SORT-A'],
            ],
            'name' => [
                'asc' => ['SORT-B', 'SORT-A', 'SORT-C'],
                'desc' => ['SORT-C', 'SORT-A', 'SORT-B'],
            ],
            'price' => [
                'asc' => ['SORT-B', 'SORT-C', 'SORT-A'],
                'desc' => ['SORT-A', 'SORT-C', 'SORT-B'],
            ],
        ];

        foreach ($expectedOrders as $sortBy => $ordersByDirection) {
            foreach ($ordersByDirection as $direction => $expectedSkus) {
                $response = $this->get($this->shopUrl.'?'.http_build_query([
                    'sort_by' => $sortBy,
                    'sort_direction' => $direction,
                ]));

                $response->assertOk();
                $this->assertSame(
                    array_slice($expectedSkus, 0, 2),
                    $this->extractProductSkus($response->getContent()),
                    'Unexpected product order for '.$sortBy.' '.$direction
                );
                $response->assertSee('name="page" value="1"', false);
            }
        }
    }

    public function test_shop_product_pagination_changes_page_and_preserves_sorting_parameters(): void
    {
        $firstPage = $this->get($this->shopUrl.'?'.http_build_query([
            'sort_by' => 'price',
            'sort_direction' => 'desc',
        ]));

        $firstPage->assertOk();
        $this->assertSame(['SORT-A', 'SORT-C'], $this->extractProductSkus($firstPage->getContent()));
        $firstPage->assertSee('sort_by=price&amp;sort_direction=desc&amp;page=2', false);

        $secondPage = $this->get($this->shopUrl.'?'.http_build_query([
            'sort_by' => 'price',
            'sort_direction' => 'desc',
            'page' => 2,
        ]));

        $secondPage->assertOk();
        $this->assertSame(['SORT-B'], $this->extractProductSkus($secondPage->getContent()));
        $secondPage->assertSee('sort_by=price&amp;sort_direction=desc&amp;page=1', false);
    }

    /** @return array<int, string> */
    private function extractProductSkus(string $html): array
    {
        preg_match_all('/Sku:\s*([^<]+)/', $html, $matches);

        return array_map('trim', $matches[1]);
    }
}
