<?php

namespace Tests\Feature\Services\Cmsrs;

use App\Data\Cmsrs\Demo\Simple\Demo;
use App\Models\Cmsrs\Cms\Page;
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
            'api/headless/pages-short-title/'.$shortTitle,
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
            'api/headless/pages-type/'.$type,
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

    public function test_it_will_get_one_page_by_lang_with_products_without_auth_docs()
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

        $testProduct = [
            'product_name' => ['en' => 'sportline socks'],
            'sku' => '1/234/100',
            'price' => 500,
            'published' => 1,
            'product_description' => ['en' => 'socks', 'pl' => 'skarpety'],
            'page_id' => $objPage->id,
            'images' => $images,
        ];

        $objProduct = app(ProductService::class)->wrapCreate($testProduct);
        $this->assertNotEmpty($objProduct->id);

        $res = $this->get('api/headless/page/'.$objPage->id.'/'.$lang);
        $data = $res->getData();

        $this->restDoc->add(
            'GET',
            'api/headless/page/'.$objPage->id.'/'.$lang,
            null,
            $data,
        );

        $this->assertTrue($data->success);
        $this->assertTrue(property_exists($data->data, 'products'));
        $this->assertNotEmpty($data->data->products);
        $this->assertNotEmpty($data->data->products[0]);
        $this->assertEquals($testProduct['product_name']['en'], $data->data->products[0]->product_name);
        $this->assertEquals($testProduct['product_description']['en'], $data->data->products[0]->product_description);
        $this->assertEquals('sportline-socks', $data->data->products[0]->product_name_slug);
        $this->assertEquals($testProduct['price'], $data->data->products[0]->price);
        $this->assertEquals($testProduct['sku'], $data->data->products[0]->sku);
        $this->assertEquals(self::STR_DESC_IMG1, $data->data->images[0]->alt);
        $this->assertEquals(self::STR_DESC_IMG1, $data->data->products[0]->images[0]->alt);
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

        $parentData = $this->get('api/headless/page/'.$parent->id.'/'.$lang)->getData();
        $child1Data = $this->get('api/headless/page/'.$child1->id.'/'.$lang)->getData();
        $child2Data = $this->get('api/headless/page/'.$child2->id.'/'.$lang)->getData();

        $this->assertTrue($parentData->success);
        $this->assertTrue($child1Data->success);
        $this->assertTrue($child2Data->success);

        // Parent returns its own product plus products from both direct children: 1 + 2 + 3 = 6.
        $this->assertCount(6, $parentData->data->products);
        $this->assertCount(2, $child1Data->data->products);
        $this->assertCount(3, $child2Data->data->products);

        $parentProductPageIds = array_count_values(array_map(
            static fn (object $product): int => $product->page_id,
            $parentData->data->products,
        ));

        $this->assertSame([
            $parent->id => 1,
            $child1->id => 2,
            $child2->id => 3,
        ], $parentProductPageIds);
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
