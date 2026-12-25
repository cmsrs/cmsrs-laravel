<?php

namespace Tests\Feature\Services\Cmsrs;

use App\Data\Cmsrs\Demo\Simple\Demo;
use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\HeadlessService;
use App\Services\Cmsrs\Shop\Product\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class HeadlessTest extends Base
{
    use RefreshDatabase;

    private const STR_DESC_IMG1 = 'description image 1';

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
        putenv('IS_HEADLESS=true');
        putenv('IS_SSR=false');

        parent::setUp();

        $this->createUser();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    private function prepareTestImages()
    {
        $name1 = 'phpunittest1.jpg';
        $file1 = $this->getFixtureBase64($name1);

        $images = [
            ['name' => $name1, 'data' => $file1, 'alt' => ['en' => self::STR_DESC_IMG1]],
        ];

        return $images;
    }

    public function test_it_will_get_first_page_by_short_title_without_auth_docs()
    {
        $type = 'inner';
        $shortTitle = 'main_page_box';
        $predefinedShortTitle = [$shortTitle.'1', $shortTitle.'2', $shortTitle.'3', 'company_data', 'main_page_slider'];
        $this->prepareTestDataForGetByType($type, $predefinedShortTitle);

        $res = $this->get('api/headless/pages-short-title/'.$shortTitle);
        $data = $res->getData();
        $this->assertTrue($data->success);

        $this->restDoc->add(
            'GET',
            'api/headless/pages-short-title/$shortTitle',
            null,
            $data,
        );

        $this->assertEquals($shortTitle.'1', $data->data[0]->short_title->en);
        $this->assertSame($data->data[0]->title->en, $data->data[0]->h1->en);
        $this->assertNotEmpty($data->data[0]->url_slug->en);
        $this->assertEquals($shortTitle.'2', $data->data[1]->short_title->en);
        $this->assertEquals($shortTitle.'3', $data->data[2]->short_title->en);
        $this->assertEquals(3, count($data->data));
    }

    public function test_it_will_get_all_pages_by_type_without_auth_docs()
    {
        $type = 'inner';
        $predefinedShortTitle = ['main_page_box1', 'main_page_box2', 'main_page_box3', 'company_data', 'main_page_slider'];
        $this->prepareTestDataForGetByType($type, $predefinedShortTitle);

        $resType = $this->get('api/headless/pages-type/'.$type);
        $data = $resType->getData();

        $this->restDoc->add(
            'GET',
            'api/headless/pages-type/$type',
            null,
            $data,
        );

        $this->assertTrue($data->success);

        $this->assertEquals(count($predefinedShortTitle), count($data->data));
        $this->assertEquals($predefinedShortTitle[0], $data->data[0]->short_title->en);
        $this->assertNotEmpty($data->data[0]->h1->en);
        $this->assertNotEmpty($data->data[0]->url_slug->en);
    }

    public function test_it_will_get_one_page_by_lang_without_auth_123() // old _docs
    {
        $lang = 'en';
        $testData =
        [
            'title' => ['en' => 'inner title'],
            'url_slug' => ['en' => 'inner-title'],
            'h1' => ['en' => 'inner h1'],
            'short_title' => ['en' => 'inner short_title'],
            'published' => 1,
            'type' => 'inner',
            'content' => ['en' => 'content test4333 inner'],
            'description' => ['en' => 'description test4333 inner'],
        ];

        $objPage = (app(PageService::class))->wrapCreate($testData);
        $this->assertNotEmpty($objPage->id);
        $res = $this->get('api/headless/page/'.$objPage->id.'/'.$lang);
        // dd($res->getContent());
        $data = $res->getData();
        $this->assertTrue($data->success);
        $this->assertEquals($testData['title']['en'], $data->data->title);
        $this->assertEquals($testData['content']['en'], $data->data->content);
        $this->assertEquals($testData['description']['en'], $data->data->description);
        $this->assertEquals($testData['short_title']['en'], $data->data->short_title);
        $this->assertEquals($testData['h1']['en'], $data->data->h1);
        $this->assertEquals('inner-title', $data->data->url_slug);
        $this->assertTrue(! property_exists($data->data, 'products'));  // because it is not shop page, so products is empty  (type => inner)
    }

    public function test_it_will_get_one_shop_page_by_lang_without_products_without_auth_docs()
    {
        // h1 i url_slug przetestowac
        $images = $this->prepareTestImages();
        $lang = 'en';
        $testData =
        [
            'title' => ['en' => 'shop title'],
            'url_slug' => ['en' => 'shop-title'],
            'short_title' => ['en' => ' short_title'],
            'published' => 1,
            'type' => 'shop',
            'content' => ['en' => 'content test4333 inner'],
            'description' => ['en' => 'description test4333 inner'],
            'images' => $images,
        ];

        $objPage = (app(PageService::class))->wrapCreate($testData);
        $this->assertNotEmpty($objPage->id);

        $res = $this->get('api/headless/page/'.$objPage->id.'/'.$lang);
        $data = $res->getData();

        $this->restDoc->add(
            'GET',
            'api/headless/page/$pageId/$lang',
            null,
            $data,
        );

        $this->assertTrue($data->success);
        $this->assertFalse(property_exists($data->data, 'products'));
        $this->assertEquals(self::STR_DESC_IMG1, $data->data->images[0]->alt);
    }

    public function test_it_returns_paginated_products_for_a_page_and_language()
    {
        config(['cmsrs.pagination_front' => 1]);

        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Shop title'],
            'url_slug' => ['en' => 'shop-title'],
            'short_title' => ['en' => 'shop'],
            'published' => 1,
            'type' => 'shop',
            'content' => ['en' => 'Shop content'],
            'description' => ['en' => 'Shop description'],
        ]);

        $productService = app(ProductService::class);
        foreach ([
            ['name' => 'sportline socks', 'sku' => 'SOCKS-1'],
            ['name' => 'sportline shoes', 'sku' => 'SHOES-1'],
        ] as $productData) {
            $productService->wrapCreate([
                'product_name' => ['en' => $productData['name']],
                'product_description' => ['en' => $productData['name'].' description'],
                'sku' => $productData['sku'],
                'price' => 500,
                'published' => 1,
                'page_id' => $page->id,
            ]);
        }

        $firstPageResponse = $this->get('api/headless/products/en?page_id='.$page->id.'&page=1&sort_by=price&sort_direction=asc');
        $firstPageResponse->assertOk();
        $firstPage = $firstPageResponse->getData();

        $this->assertTrue($firstPage->success);
        $this->assertCount(1, $firstPage->data->products);
        $this->assertSame('sportline socks', $firstPage->data->products[0]->product_name);
        $this->assertSame('sportline socks description', $firstPage->data->products[0]->product_description);
        $this->assertSame('SOCKS-1', $firstPage->data->products[0]->sku);
        $this->assertSame(1, $firstPage->data->pagination->current_page);
        $this->assertSame(1, $firstPage->data->pagination->per_page);
        $this->assertSame(2, $firstPage->data->pagination->total);
        $this->assertSame(2, $firstPage->data->pagination->last_page);

        $secondPageResponse = $this->get('api/headless/products/en?page_id='.$page->id.'&page=2&sort_by=price&sort_direction=asc');
        $secondPageResponse->assertOk();
        $secondPage = $secondPageResponse->getData();

        $this->assertTrue($secondPage->success);
        $this->assertCount(1, $secondPage->data->products);
        $this->assertSame('sportline shoes', $secondPage->data->products[0]->product_name);
        $this->assertSame(2, $secondPage->data->pagination->current_page);

        $searchResponse = $this->get('api/headless/products/en?page_id='.$page->id.'&search=socks');
        $searchResponse->assertOk();
        $searchResults = $searchResponse->getData();

        $this->assertTrue($searchResults->success);
        $this->assertCount(1, $searchResults->data->products);
        $this->assertSame('sportline socks', $searchResults->data->products[0]->product_name);
        $this->assertSame(1, $searchResults->data->pagination->total);
    }

    public function test_it_returns_an_empty_product_list_for_a_shop_page_without_products()
    {
        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Empty shop'],
            'url_slug' => ['en' => 'empty-shop'],
            'short_title' => ['en' => 'empty-shop'],
            'published' => 1,
            'type' => 'shop',
        ]);

        $response = $this->get('api/headless/products/en?page_id='.$page->id);
        $response->assertOk();

        $data = $response->getData();

        $this->assertTrue($data->success);
        $this->assertSame([], $data->data->products);
        $this->assertSame(1, $data->data->pagination->current_page);
        $this->assertSame(0, $data->data->pagination->total);
        $this->assertSame(1, $data->data->pagination->last_page);
    }

    public function test_it_returns_published_products_from_published_pages_when_page_id_is_omitted()
    {
        config(['cmsrs.pagination_front' => 10]);

        $pageService = app(PageService::class);
        $productService = app(ProductService::class);
        $createPage = static function (string $name, int $published) use ($pageService) {
            return $pageService->wrapCreate([
                'title' => ['en' => $name],
                'url_slug' => ['en' => str_replace(' ', '-', strtolower($name))],
                'short_title' => ['en' => $name],
                'published' => $published,
                'after_login' => 0,
                'type' => 'shop',
            ]);
        };

        $publishedPage = $createPage('Published shop', 1);
        $anotherPublishedPage = $createPage('Another published shop', 1);
        $unpublishedPage = $createPage('Unpublished shop', 0);

        foreach ([
            ['name' => 'Product one', 'page_id' => $publishedPage->id, 'published' => 1],
            ['name' => 'Product two', 'page_id' => $anotherPublishedPage->id, 'published' => 1],
            ['name' => 'Unpublished product', 'page_id' => $publishedPage->id, 'published' => 0],
            ['name' => 'Product on unpublished page', 'page_id' => $unpublishedPage->id, 'published' => 1],
        ] as $product) {
            $productService->wrapCreate([
                'product_name' => ['en' => $product['name']],
                'sku' => str_replace(' ', '-', strtoupper($product['name'])),
                'price' => 100,
                'published' => $product['published'],
                'page_id' => $product['page_id'],
            ]);
        }

        $response = $this->get('api/headless/products/en?page=1');
        $response->assertOk();
        $data = $response->getData();

        $this->assertTrue($data->success);
        $this->assertSame(2, $data->data->pagination->total);
        $this->assertSame(
            ['Product one', 'Product two'],
            array_map(static fn ($product) => $product->product_name, $data->data->products)
        );
    }

    public function test_it_returns_products_for_a_shop_page_docs()
    {
        $lang = 'en';
        $objPage = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Documented shop'],
            'url_slug' => ['en' => 'documented-shop'],
            'short_title' => ['en' => 'documented-shop'],
            'published' => 1,
            'type' => 'shop',
        ]);

        app(ProductService::class)->wrapCreate([
            'product_name' => ['en' => 'Documented product'],
            'product_description' => ['en' => 'Product description'],
            'sku' => 'DOC-PRODUCT-1',
            'price' => 125,
            'published' => 1,
            'page_id' => $objPage->id,
        ]);

        $firstPageResponse = $this->get('api/headless/products/'.$lang.'?page_id='.$objPage->id.'&page=1&sort_by=name&sort_direction=asc&search=Documented');
        $firstPageResponse->assertOk();
        $data = $firstPageResponse->getData();

        $this->restDoc->add(
            'GET',
            'api/headless/products/$lang?page_id=$pageId&page=$page&sort_by=$column&sort_direction=$sortDirection&search=$search',
            null,
            $data,
        );

        $this->assertTrue($data->success);
        $this->assertCount(1, $data->data->products);
        $this->assertSame('Documented product', $data->data->products[0]->product_name);
        $this->assertSame(1, $data->data->pagination->current_page);
        $this->assertSame('name', $data->data->pagination->sort_by);
        $this->assertSame('asc', $data->data->pagination->sort_direction);
    }

    public function test_it_sorts_headless_products_by_supported_columns()
    {
        config(['cmsrs.pagination_front' => 10]);

        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Sorting shop'],
            'url_slug' => ['en' => 'sorting-shop'],
            'short_title' => ['en' => 'sorting-shop'],
            'published' => 1,
            'type' => 'shop',
        ]);

        $productService = app(ProductService::class);
        $products = [];
        foreach ([
            ['name' => 'Gamma', 'sku' => 'SORT-A', 'price' => 300],
            ['name' => 'Alpha', 'sku' => 'SORT-B', 'price' => 100],
            ['name' => 'Beta', 'sku' => 'SORT-C', 'price' => 200],
        ] as $productData) {
            $products[$productData['sku']] = $productService->wrapCreate([
                'product_name' => ['en' => $productData['name']],
                'sku' => $productData['sku'],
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
            Product::query()->whereKey($products[$sku]->id)->update($values);
        }

        $expectedOrderByColumn = [
            'created_at' => ['SORT-B', 'SORT-C', 'SORT-A'],
            'updated_at' => ['SORT-A', 'SORT-C', 'SORT-B'],
            'name' => ['SORT-B', 'SORT-C', 'SORT-A'],
            'price' => ['SORT-B', 'SORT-C', 'SORT-A'],
        ];

        foreach ($expectedOrderByColumn as $column => $expectedSkus) {
            $response = $this->get('api/headless/products/en?page_id='.$page->id.'&page=1&sort_by='.$column.'&sort_direction=asc');
            $response->assertOk();
            $result = $response->getData()->data;

            $this->assertTrue($response->getData()->success);

            $actualSkus = [];
            foreach ($result->products as $product) {
                $actualSkus[] = $product->sku;
            }
            $this->assertSame(
                $expectedSkus,
                $actualSkus,
                'Unexpected order when sorting by '.$column
            );

            // $this->assertSame($expectedSkus, array_map( // short version
            //     static fn ($product) => $product->sku,
            //     $result->products
            // ), 'Unexpected order when sorting by '.$column);
            $this->assertSame($column, $result->pagination->sort_by);
            $this->assertSame('asc', $result->pagination->sort_direction);
        }
    }

    public function test_shop_page_returns_its_and_direct_child_products_without_changing_child_counts()
    {
        $lang = 'en';
        $pageService = app(PageService::class);
        $productService = app(ProductService::class);

        $createShopPage = static function (string $name, ?int $parentId = null) use ($pageService) {
            return $pageService->wrapCreate([
                'title' => ['en' => $name.' title'],
                'url_slug' => ['en' => $name.'-title'],
                'short_title' => ['en' => $name],
                'published' => 1,
                'type' => 'shop',
                'page_id' => $parentId,
                'content' => ['en' => $name.' content'],
                'description' => ['en' => $name.' description'],
            ]);
        };

        $parent = $createShopPage('shop-parent');
        $child1 = $createShopPage('shop-child1', $parent->id);
        $child2 = $createShopPage('shop-child2', $parent->id);

        $createProducts = static function (string $prefix, int $count, int $pageId) use ($productService): void {
            for ($i = 1; $i <= $count; $i++) {
                $productService->wrapCreate([
                    'product_name' => ['en' => $prefix.' product '.$i],
                    'sku' => $prefix.'-'.$i,
                    'price' => 100 * $i,
                    'published' => 1,
                    'product_description' => ['en' => $prefix.' description '.$i],
                    'page_id' => $pageId,
                ]);
            }
        };

        $createProducts('parent', 1, $parent->id);
        $createProducts('child1', 2, $child1->id);
        $createProducts('child2', 3, $child2->id);

        $parentData = $this->get('api/headless/products/'.$lang.'?page_id='.$parent->id)->getData();
        $child1Data = $this->get('api/headless/products/'.$lang.'?page_id='.$child1->id)->getData();
        $child2Data = $this->get('api/headless/products/'.$lang.'?page_id='.$child2->id)->getData();

        $this->assertTrue($parentData->success);
        $this->assertTrue($child1Data->success);
        $this->assertTrue($child2Data->success);

        // Parent returns its own product plus products from both direct children: 1 + 2 + 3 = 6.
        $this->assertCount(6, $parentData->data->products);
        $this->assertCount(2, $child1Data->data->products);
        $this->assertCount(3, $child2Data->data->products);

        $parentProductPageIds = [];
        foreach ($parentData->data->products as $product) {
            $pageId = $product->page_id;
            $parentProductPageIds[$pageId] = ($parentProductPageIds[$pageId] ?? 0) + 1;
        }

        $expectedProductPageIds = [
            $parent->id => 1,
            $child1->id => 2,
            $child2->id => 3,
        ];
        ksort($parentProductPageIds);
        ksort($expectedProductPageIds);

        $this->assertSame($expectedProductPageIds, $parentProductPageIds);
    }

    public function test_it_will_get_one_page_by_lang_without_auth_service()
    {
        $testData =
        [
            'title' => ['en' => 'inner title'],
            'short_title' => ['en' => 'inner short_title'],
            'h1' => ['en' => 'inner h1'],
            'url_slug' => ['en' => 'inner-title'],
            'published' => 1,
            'type' => 'inner',
            'content' => ['en' => 'content test4333 inner'],
            'description' => ['en' => 'description test4333 inner'],
        ];

        $objPage = (app(PageService::class))->wrapCreate($testData);
        $this->assertNotEmpty($objPage->id);

        $page = app(HeadlessService::class)->getAllPagesWithImagesOneItemByLang($objPage, 'en');

        $this->assertEquals($testData['title']['en'], $page['title']);
        $this->assertEquals($testData['short_title']['en'], $page['short_title']);
        $this->assertEquals($testData['content']['en'], $page['content']);
        $this->assertEquals($testData['description']['en'], $page['description']);
        // $this->assertEquals($testData['title']['en'], $page['h1']);
        $this->assertEquals($testData['h1']['en'], $page['h1']); // todo
        $this->assertEquals('inner-title', $page['url_slug']);
    }

    /**
     * test ssr and headless together, because if it is headless
     */
    public function test_it_will_get_main_page_2_headless()
    {
        $response = $this->get('/');
        $response->assertStatus(404);

        $testData2 =
        [
            'title' => ['en' => 'cmsRS'],
            'url_slug' => ['en' => 'home'],
            'short_title' => ['en' => 'cmsRS'],
            'description' => ['en' => 'cmsRS'],
            'published' => 1,
            'commented' => 0,
            'after_login' => 0,
            'type' => 'main_page',
            'content' => ['en' => 'main page'],
            'menu_id' => null,
            'page_id' => null,
        ];

        $response = $this->post('api/pages?token='.$this->token, $testData2);

        $pages = Page::All()->toArray();
        $this->assertEquals(1, count($pages));

        $res = $response->getData();
        $this->assertTrue($res->success);

        // because it is headless.
        $response = $this->get('/');
        $response->assertStatus(404);
    }

    public function test_it_will_get_all_menus_without_auth_docs()
    {
        (new Demo)->pagesAndMenu([], true);
        $res = $this->get('api/headless/menus');
        // dd($res->getContent());
        $data = $res->getData();

        $this->restDoc->add(
            'GET',
            'api/headless/menus',
            null,
            $data,
        );

        $this->assertTrue($data->success); // todo

        $this->assertEquals(5, count($data->data));
    }

    public function test_it_will_get_config_headless_docs()
    {
        $res = $this->get('api/headless/config');
        $data = $res->getData();
        $this->assertTrue($data->success);

        $this->assertEquals((new ConfigService)->getDefaultLang(), $data->data->default_lang);
        $this->assertEquals((new ConfigService)->arrGetLangs(), $data->data->langs);
    }
}
