<?php

namespace Tests\Feature\Services\Cmsrs;

use App\Models\Cmsrs\Image;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\Cms\MenuService;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\Helpers\PriceHelperService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CartPrepareTest extends Base
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('LANGS="en"');
        putenv('API_SECRET=""');
        putenv('CURRENCY="USD"');
        putenv('CACHE_ENABLE=false');
        putenv('IS_SHOP=true');

        parent::setUp();
        $this->createUser();
    }

    public function test_it_allows_cart_preparation_in_demo_mode(): void
    {
        config(['cmsrs.demo' => true]);

        $response = $this->postJson('api/cart/prepare', [
            'cart' => [],
            'lang' => 'en',
        ]);

        $response->assertOk();
        $this->assertSame([], $response->json('cart'));
        $this->assertSame(0, $response->json('total'));
    }

    public function test_it_prepares_cart_and_documents_endpoint_docs(): void
    {
        $menu = app(MenuService::class)->wrapCreate([
            'name' => ['en' => 'books'],
        ]);
        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'programmer'],
            'url_slug' => ['en' => 'programmer'],
            'short_title' => ['en' => 'page1'],
            'published' => 1,
            'position' => 1,
            'type' => 'shop',
            'content' => ['en' => 'Shop page'],
            'menu_id' => $menu->id,
        ]);

        $productData = [
            [
                'sku' => 'cart-agile',
                'product_name' => 'Agile Toolkit',
                'price' => 5210,
            ],
            [
                'sku' => 'cart-planning',
                'product_name' => 'Project Planning',
                'price' => 5073,
            ],
            [
                'sku' => 'cart-estimation',
                'product_name' => 'Effort Estimation',
                'price' => 1000,
            ],
        ];

        $products = [];

        foreach ($productData as $data) {
            $response = $this->post('api/products?token='.$this->token, [
                'product_name' => ['en' => $data['product_name']],
                'sku' => $data['sku'],
                'price' => $data['price'],
                'product_description' => ['en' => 'Description'],
                'page_id' => $page->id,
                'published' => 1,
                'images' => [],
            ]);

            $response->assertOk();
            $this->assertTrue($response->json('success'));
            $productId = (int) $response->json('data.productId');
            $this->assertGreaterThan(0, $productId);
            $products[] = $productId;
        }
        $image = Image::create([
            'product_id' => $products[0],
            'name' => 'photo.jpg',
            'position' => 1,
        ]);

        $requestData = [
            'cart' => [
                ['id' => $products[0], 'qty' => 1],
                ['id' => $products[1], 'qty' => 2],
                ['id' => $products[2], 'qty' => 1],
            ],
            'lang' => 'en',
        ];

        $totalPrice = 0;
        foreach ($requestData['cart'] as $key => $item) {
            $totalPrice += $productData[$key]['price'] * $item['qty'];
        }

        $response = $this->postJson('api/cart/prepare', $requestData);
        $response->assertOk();

        $cart = $response->json('cart');
        $this->assertCount(3, $cart);
        $this->assertSame([
            'id' => $products[0],
            'qty' => 1,
            'name' => 'Agile Toolkit',
            'price' => 5210,
            'price_description' => '$52.10',
            'url_product' => '/cms/books/programmer/agile-toolkit',
            'url_image' => "/images/product/{$products[0]}/{$image->id}/photo-small.jpg",
            'subtotal' => 5210,
        ], $cart[0]);
        $this->assertSame([
            'id' => $products[1],
            'qty' => 2,
            'name' => 'Project Planning',
            'price' => 5073,
            'price_description' => '$50.73',
            'url_product' => '/cms/books/programmer/project-planning',
            'url_image' => null,
            'subtotal' => 10146,
        ], $cart[1]);
        $this->assertSame($products[2], $cart[2]['id']);
        $this->assertSame(1000, $cart[2]['subtotal']);

        $this->assertEquals($totalPrice, $response->json('total'));
        $this->assertEquals($totalPrice, 16356);

        $this->assertSame(16356, $response->json('total'));
        $this->assertSame(
            app(PriceHelperService::class)->getPriceDescriptionWrap(16356),
            $response->json('total_description'),
        );

        $this->restDoc->add(
            'POST',
            'api/cart/prepare',
            $requestData,
            $response->json(),
        );
    }

    public function test_it_omits_unpublished_and_unknown_products(): void
    {
        $menu = app(MenuService::class)->wrapCreate([
            'name' => ['en' => 'books'],
        ]);
        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'programmer'],
            'url_slug' => ['en' => 'programmer'],
            'short_title' => ['en' => 'page1'],
            'published' => 1,
            'position' => 1,
            'type' => 'shop',
            'content' => ['en' => 'Shop page'],
            'menu_id' => $menu->id,
        ]);

        $published = Product::create([
            'sku' => 'cart-published',
            'price' => 500,
            'published' => 1,
            'page_id' => $page->id,
        ]);
        $published->translates()->create([
            'column' => 'product_name',
            'lang' => 'en',
            'value' => 'Published product',
        ]);

        $unpublished = Product::create([
            'sku' => 'cart-unpublished',
            'price' => 800,
            'published' => 0,
            'page_id' => $page->id,
        ]);
        $unpublished->translates()->create([
            'column' => 'product_name',
            'lang' => 'en',
            'value' => 'Unpublished product',
        ]);

        $unpublishedPage = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Hidden shop'],
            'url_slug' => ['en' => 'hidden-shop'],
            'short_title' => ['en' => 'hidden-shop'],
            'published' => 0,
            'position' => 2,
            'type' => 'shop',
            'content' => ['en' => 'Hidden shop page'],
            'menu_id' => $menu->id,
        ]);
        $productOnUnpublishedPage = Product::create([
            'sku' => 'cart-hidden-page',
            'price' => 900,
            'published' => 1,
            'page_id' => $unpublishedPage->id,
        ]);
        $productOnUnpublishedPage->translates()->create([
            'column' => 'product_name',
            'lang' => 'en',
            'value' => 'Product on unpublished page',
        ]);

        $loginPage = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Members shop'],
            'url_slug' => ['en' => 'members-shop'],
            'short_title' => ['en' => 'members-shop'],
            'published' => 1,
            'after_login' => 1,
            'position' => 3,
            'type' => 'shop',
            'content' => ['en' => 'Members shop page'],
            'menu_id' => $menu->id,
        ]);
        $productOnLoginPage = Product::create([
            'sku' => 'cart-login-page',
            'price' => 1000,
            'published' => 1,
            'page_id' => $loginPage->id,
        ]);
        $productOnLoginPage->translates()->create([
            'column' => 'product_name',
            'lang' => 'en',
            'value' => 'Product on login-only page',
        ]);

        $nonShopPage = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Public content'],
            'url_slug' => ['en' => 'public-content'],
            'short_title' => ['en' => 'public-content'],
            'published' => 1,
            'position' => 4,
            'type' => 'cms',
            'content' => ['en' => 'Public content page'],
            'menu_id' => $menu->id,
        ]);
        $productOutsideShop = Product::create([
            'sku' => 'cart-non-shop-page',
            'price' => 1100,
            'published' => 1,
            'page_id' => $nonShopPage->id,
        ]);
        $productOutsideShop->translates()->create([
            'column' => 'product_name',
            'lang' => 'en',
            'value' => 'Product outside shop',
        ]);

        $response = $this->postJson('api/cart/prepare', [
            'cart' => [
                ['id' => $published->id, 'qty' => 1],
                ['id' => $unpublished->id, 'qty' => 1],
                ['id' => $productOnUnpublishedPage->id, 'qty' => 1],
                ['id' => $productOnLoginPage->id, 'qty' => 1],
                ['id' => $productOutsideShop->id, 'qty' => 1],
                ['id' => 999999, 'qty' => 1],
            ],
            'lang' => 'en',
        ]);

        $response->assertOk();
        $this->assertSame(1, count($response->json('cart')));
        $this->assertSame([$published->id], array_column($response->json('cart'), 'id'));
        $this->assertSame(500, $response->json('total'));
        $response->assertDontSee('Unpublished product');
        $response->assertDontSee('Product on unpublished page');
        $response->assertDontSee('Product on login-only page');
        $response->assertDontSee('Product outside shop');
    }

    public function test_it_requires_cart_when_cart_is_missing(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'lang' => 'en',
        ]);

        $response->assertUnprocessable();
        $this->assertFalse($response->json('success'));
        $this->assertArrayHasKey('cart', $response->json('error'));
    }

    public function test_it_prepares_an_empty_cart_when_cart_is_empty(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'cart' => [],
            'lang' => 'en',
        ]);

        $response->assertOk();
        $this->assertSame([], $response->json('cart'));
        $this->assertSame(0, $response->json('total'));
        $this->assertSame(
            app(PriceHelperService::class)->getPriceDescriptionWrap(0),
            $response->json('total_description'),
        );
    }

    public function test_it_validates_cart_quantity_and_language(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'cart' => [
                ['id' => 1, 'qty' => 0],
            ],
            'lang' => 'unknown',
        ]);

        $data = $response->json();
        $this->assertFalse($data['success']);

        $response->assertUnprocessable();
        $this->assertArrayHasKey('cart.0.qty', $response->json('error'));
        $this->assertArrayHasKey('lang', $response->json('error'));
    }

    public function test_wrong_language(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'cart' => [
                ['id' => 1, 'qty' => 100],
            ],
            'lang' => 'fr',
        ]);

        $data = $response->json();

        $this->assertFalse($data['success']);
        $this->assertSame(['The selected lang is invalid.'], $data['error']['lang']);

    }

    public function test_it_limits_cart_size_and_quantity(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'cart' => [
                ['id' => 1, 'qty' => 101],
            ],
            'lang' => 'en',
        ]);

        $response->assertUnprocessable();
        $this->assertArrayHasKey('cart.0.qty', $response->json('error'));

        $cartWith100Items = array_map(
            fn (int $id) => ['id' => $id, 'qty' => 100],
            range(999999, 1000098),
        );
        $this->postJson('api/cart/prepare', [
            'cart' => $cartWith100Items,
            'lang' => 'en',
        ])->assertOk();

        $response = $this->postJson('api/cart/prepare', [
            'cart' => [...$cartWith100Items, ['id' => 1000099, 'qty' => 1]],
            'lang' => 'en',
        ]);

        $response->assertUnprocessable();
        $this->assertArrayHasKey('cart', $response->json('error'));
    }

    public function test_it_accepts_a_configured_chinese_language(): void
    {
        config(['cmsrs.langs' => 'en,ch']);

        $menu = app(MenuService::class)->wrapCreate([
            'name' => ['en' => 'books', 'ch' => 'books'],
        ]);
        $page = app(PageService::class)->wrapCreate([
            'title' => ['en' => 'Books', 'ch' => 'Books'],
            'url_slug' => ['en' => 'books', 'ch' => 'books'],
            'short_title' => ['en' => 'books', 'ch' => 'books'],
            'published' => 1,
            'position' => 1,
            'type' => 'shop',
            'content' => ['en' => 'Books', 'ch' => 'Books'],
            'menu_id' => $menu->id,
        ]);
        $product = Product::create([
            'sku' => 'cart-chinese',
            'price' => 500,
            'published' => 1,
            'page_id' => $page->id,
        ]);
        $product->translates()->create([
            'column' => 'product_name',
            'lang' => 'ch',
            'value' => 'Chinese product',
        ]);

        $response = $this->postJson('api/cart/prepare', [
            'cart' => [['id' => $product->id, 'qty' => 1]],
            'lang' => 'ch',
        ]);

        $response->assertOk();
        $this->assertSame('Chinese product', $response->json('cart.0.name'));
    }

    public function test_it_rejects_the_same_product_more_than_once(): void
    {
        $response = $this->postJson('api/cart/prepare', [
            'cart' => [
                ['id' => 999999, 'qty' => 1],
                ['id' => 999999, 'qty' => 2],
            ],
            'lang' => 'en',
        ]);

        $response->assertUnprocessable();
        $this->assertArrayHasKey('cart.1.id', $response->json('error'));
    }

    public function test_it_throttles_cart_preparation_to_60_requests_per_minute(): void
    {
        for ($request = 0; $request < 60; $request++) {
            $this->postJson('api/cart/prepare', [
                'cart' => [],
                'lang' => 'en',
            ])->assertOk();
        }

        $this->postJson('api/cart/prepare', [
            'cart' => [],
            'lang' => 'en',
        ])->assertTooManyRequests();
    }
}
