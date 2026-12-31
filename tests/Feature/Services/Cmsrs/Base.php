<?php

namespace Tests\Feature\Services\Cmsrs;

use App\Models\Cmsrs\Cms\Menu;
use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;
use App\Models\Cmsrs\Tag\Tag;
use App\Models\Cmsrs\Tag\TagCategory;
use App\Models\Cmsrs\Tag\TagCategoryTranslation;
use App\Models\Cmsrs\Tag\TagTranslation;
use App\Models\User;
use App\Services\Cmsrs\Cms\MenuService;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\ImageService;
use App\Services\Cmsrs\Navigation\UrlService;
use App\Services\Cmsrs\Shop\Product\ProductDataService;
use App\Services\Cmsrs\Translation\TranslationReader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\RestDoc;
use Tests\TestCase;

class Base extends TestCase
{
    protected $token;

    protected RestDoc $restDoc;

    private string $testPublicPath;

    /** Create two translated tags for a page or product documentation example. */
    protected function createDocumentationTags(string $tagEntityType): array
    {
        $category = TagCategory::create(['entity_type' => $tagEntityType]);
        TagCategoryTranslation::create([
            'tag_category_id' => $category->id,
            'lang' => 'en',
            'value' => ucfirst($tagEntityType).' topics',
        ]);

        $ids = [];
        foreach (['Featured', 'Recommended'] as $name) {
            $tag = Tag::create(['tag_category_id' => $category->id]);
            TagTranslation::create([
                'tag_id' => $tag->id,
                'lang' => 'en',
                'value' => $name,
            ]);
            $ids[] = $tag->id;
        }

        return $ids;
    }

    public function createUser()
    {
        $user = new User([
            'email' => 'test@email.com',
            'name' => 'test testowy',
            'role' => User::$role_dict['admin'],
        ]);

        $user->password = 'cmsrs';

        User::where('email', 'test@email.com')->delete();
        $user->save();

        $this->token = $this->getTestToken();
    }

    public function createClientUser()
    {
        $user = new User([
            'email' => 'client@email.com',
            'name' => 'client testowy',
            'role' => User::$role_dict['client'],
        ]);

        $user->password = 'client1234';

        User::where('email', 'client@email.com')->delete();
        $user->save();

        Auth::login($user);
        $this->assertTrue(Auth::check());
        $this->assertAuthenticated();

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->testPublicPath = sys_get_temp_dir().'/cmsrs-public-test-'.Str::uuid();
        $this->app->usePublicPath($this->testPublicPath);
        File::ensureDirectoryExists($this->testPublicPath);

        $this->restDoc = new RestDoc;
    }

    protected function tearDown(): void
    {
        $this->deleteImagesFromFs();
        File::deleteDirectory($this->testPublicPath);
        parent::tearDown();
    }

    private function deleteImagesFromFs()
    {
        if (Page::count()) {
            foreach (Page::all() as $page) {
                $this->clear_imgs_pages($page->id);
            }
        }

        if (Product::count()) {
            foreach (Product::all() as $product) {
                $this->clear_imgs_products($product->id);
            }
        }
    }

    private function clear_imgs_pages($pageId)
    {
        $objPage = Page::find($pageId);

        if ($objPage) {  // delete img from fs.
            app(ImageService::class)->deleteImagesFs($objPage);
        }
    }

    private function clear_imgs_products($productId)
    {

        $objProduct = Product::find($productId);

        if ($objProduct) {  // delete img from fs.
            app(ImageService::class)->deleteImagesFs($objProduct);
        }
    }

    /*
    // I will put this function in the code (MenuService) - maybe letter remove this function in that test
    */
    public function getAllUrlRelatedToMenus($lang)
    {
        // cms link
        // see in: resources/views/includes/header.blade.php
        $urlService = app(UrlService::class);
        $menuService = app(MenuService::class);

        $url = [];
        $menus = Menu::All();
        $f1 = false;
        $f2 = false;
        // print_r($menus->toArray());
        foreach ($menus as $menu) {
            $pagesPublishedAndAccess = $menuService->pagesPublishedAndAccess($menu, Auth::check());
            // dump($pagesPublishedAndAccess->published);
            foreach ($menuService->pagesPublishedTree($pagesPublishedAndAccess) as $page) {
                // dump($page->published);
                $url[] = $urlService->getUrl($page, $lang);
                $f1 = true;
                if (! empty($page['children']) && ! empty($page->published)) {
                    foreach ($page['children'] as $p) {
                        $f2 = true;
                        $url[] = $urlService->getUrl($p, $lang);
                    }
                }
            }
        }
        $this->assertTrue($f1);
        $this->assertTrue($f2);

        return $url;
    }

    /**
     * Retrieves all products along with their translations and contents.
     *
     * This approach is not recommended for large numbers of products due to performance concerns.
     * However, this method is used only in tests, where we work with small chunks of products.
     */    
    private function getAllProductsWithImagesOnlyForTest()
    {
        $products = Product::with(['translates', 'contents'])->orderBy('id', 'asc')->get();
        return app(ProductDataService::class)->getAllProductsWithImagesArr($products, false);
    }

    public function checkProductsPagesByLang($products, $lang)
    {
        $productsDb = $this->getAllProductsWithImagesOnlyForTest();
        $this->assertNotEmpty(count($productsDb));
        $this->assertEquals(count($productsDb), count($products));

        foreach ($productsDb as $product) {
            $productName = $product['product_name'][$lang];

            $objProduct = Product::find($product['id']);
            $url = app(ProductDataService::class)->getProductUrl($objProduct, $lang, $productName);
            $response = $this->get($url);
            $response->assertStatus(empty($objProduct->published) ? 404 : 200);
        }
    }

    public function checkAllPagesByLang($p, $lang, $onlyOneLang = false)
    {
        $translationReader = app(TranslationReader::class);
        $pageService = app(PageService::class);
        $urlService = app(UrlService::class);
        $urlIn = [];
        $numOfInPages = 0;
        $numOfInAfterLoginPages = 0;
        foreach ($p as $page) {
            $pageTitle = $translationReader->translatesByColumnAndLang($page, 'title', $lang);
            $pageShortTitle = $translationReader->translatesByColumnAndLang($page, 'short_title', $lang);
            $this->assertNotEmpty($pageTitle);
            $this->assertNotEmpty($pageShortTitle);

            $itemUrlIn = $urlService->getUrl($page, $lang);

            if ($page->after_login) {
                $numOfInAfterLoginPages++;
            }

            if ($page->type == 'inner') {
                $this->assertEmpty($itemUrlIn);

                continue;
            }

            $response = $this->get($itemUrlIn);

            // if (($page->type == 'login') || ($page->type == 'register') || ($page->type == 'forgot')) { //todo why register and forgot ??
            //     $response->assertStatus(302);   //redirect to home page, because user is log in
            //     $pos = strpos($response->getContent(), 'home');
            //     $this->assertNotEmpty($pos, $pageTitle);
            // if ($page->type == 'shoppingsuccess') {
            //     $response->assertStatus(404);
            if (! $page->published) {
                $response->assertStatus(404);

                continue; // we don't need $numOfInPages - because this page has 404
            } else {
                // dump($page->type);
                $response->assertStatus(200);
                $pos = strpos($response->getContent(), $pageTitle);
                $this->assertNotEmpty($pos, $pageTitle);
            }
            $urlIn[] = $itemUrlIn;
            $numOfInPages++;
        }

        // All Url Related To Menus
        $url = $this->getAllUrlRelatedToMenus($lang);
        foreach ($url as $u) {
            $response = $this->get($u);
            $response->assertStatus(200);
        }

        // independent
        $urlPolicy = $urlService->getUrl($pageService->getFirstPageByTypeCache('privacy_policy'), $lang);
        $response2 = $this->get($urlPolicy);
        $response2->assertStatus(200);
        $url[] = $urlPolicy;

        // main page
        $urlMainPage = $urlService->getUrl($pageService->getFirstPageByTypeCache('main_page'), $lang);
        $response3 = $this->get($urlMainPage);
        $response3->assertStatus(200);
        $url[] = $urlMainPage;

        // login
        // $urlLogin = $pageService->getUrl(PageService::getFirstPageByType('login'), $lang);
        // $response3 = $this->get($urlLogin);
        // $response3->assertStatus(302);
        // $url[] = $urlLogin;

        // register
        // $urlRegister = $pageService->getUrl(PageService::getFirstPageByType('register'), $lang);
        // $response3 = $this->get($urlRegister);
        // $response3->assertStatus(302); // why 302 ??
        // $url[] = $urlRegister;

        // checkout
        // $urlCheckout = $pageService->getUrl(PageService::getFirstPageByType('checkout'), $lang);
        // $response3 = $this->get($urlCheckout);
        // $response3->assertStatus(200);
        // $url[] = $urlCheckout;

        // home
        // $urlHome = $pageService->getUrl(PageService::getFirstPageByType('home'), $lang);
        // $response3 = $this->get($urlHome);
        // $response3->assertStatus(200);
        // $url[] = $urlHome;

        // pShoppingSuccess
        // $urlShoppingSuccess = $pageService->getUrl(PageService::getFirstPageByType('shoppingsuccess'), $lang);
        // $response3 = $this->get($urlShoppingSuccess);
        // $response3->assertStatus(404); // because there is no checkout_id in session
        // $url[] = $urlShoppingSuccess;

        // pSearch
        // $urlSearch = $pageService->getUrl(PageService::getFirstPageByType('search'), $lang);
        // $response3 = $this->get($urlSearch);
        // $response3->assertStatus(200);
        // $url[] = $urlSearch;

        // pForgot
        // $urlForgot = $pageService->getUrl(PageService::getFirstPageByType('forgot'), $lang);
        // $response3 = $this->get($urlForgot);
        // $response3->assertStatus(302); // why 302 ??
        // $url[] = $urlForgot;

        $this->assertEquals($numOfInPages, count($url));

        foreach ($url as $uu) {
            $isInTable = in_array($uu, $urlIn);
            $this->assertTrue($isInTable);
        }

        // I test sitemap for one lang
        if ($onlyOneLang) {
            $sitemapFile = public_path('/sitemap.txt');

            if (file_exists($sitemapFile)) {
                unlink($sitemapFile);
            }
            $this->assertFileDoesNotExist($sitemapFile);

            $this->artisan('cmsrs:create-site-map');
            $this->assertFileExists($sitemapFile);

            $fileContent = file($sitemapFile);

            $otherURLs = 1; // checkout; login and register redirects are excluded from the sitemap

            // dump($fileContent);
            $this->assertEquals($numOfInPages - $numOfInAfterLoginPages + $otherURLs, count($fileContent));
        }
    }

    public function getTestToken()
    {
        $response = $this->post('api/login', [
            'email' => 'test@email.com',
            'password' => 'cmsrs',
        ])->getData();

        return $response->data->token;
    }

    public function getFixturePath($file)
    {
        $path = getcwd().'/tests/Feature/Services/Cmsrs/fixture/';
        $path = $path.$file;
        $this->assertFileExists($path);

        return $path;
    }

    public function getFixtureBase64($file)
    {
        $path = $this->getFixturePath($file);
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        $base64 = 'data:image/'.$type.';base64,'.base64_encode($data);

        return $base64;
    }

    protected function dateToTestParent($menuId)
    {
        $this->assertNotEmpty($menuId);
        $testData1 =
        [
            'title' => ['en' => 'test p1'],
            'url_slug' => ['en' => 'test-p1'],
            'short_title' => ['en' => 'p11'],
            'published' => 1,
            'type' => 'cms',
            'content' => ['en' => 'ppp1'],
            'menu_id' => $menuId,
        ];
        $response1 = $this->post('api/pages?token='.$this->token, $testData1);
        $this->assertTrue($response1->getData()->success);

        $testData2 =
        [
            'title' => ['en' => PageTest::STR_PARENT_TWO],
            'url_slug' => ['en' => 'test-p2'],
            'short_title' => ['en' => 'p22'],
            'published' => 1,
            'type' => 'cms',
            'content' => ['en' => 'parent page ppp2'],
            'menu_id' => $menuId,
        ];
        $response2 = $this->post('api/pages?token='.$this->token, $testData2);
        $this->assertTrue($response2->getData()->success);

        // check pages:
        $res = $this->get('api/pages?token='.$this->token);
        $r = $res->getData();
        $this->assertTrue($r->success);

        // find parent page
        $parentId = null;
        $pages = Page::all();
        foreach ($pages as $p) {
            $title = (app(TranslationReader::class))->translatesByColumnAndLang(Page::find($p->id), 'title', 'en');
            if ($title == PageTest::STR_PARENT_TWO) {
                $parentId = $p->id;
            }
        }

        $this->assertNotEmpty($parentId);

        $testData3 =
        [
            'title' => ['en' => PageTest::STR_CHILD_ONE],
            'url_slug' => ['en' => 'test-p3'],
            'short_title' => ['en' => 'p33'],
            'published' => 1,
            'type' => 'cms',
            'content' => ['en' => 'child page ppp1'],
            'page_id' => $parentId,
            'menu_id' => $menuId,
        ];
        $response3 = $this->post('api/pages?token='.$this->token, $testData3);
        $this->assertTrue($response3->getData()->success);

        $testData4 =
        [
            'title' => ['en' => PageTest::STR_CHILD_TWO],
            'url_slug' => ['en' => 'test-p4'],
            'short_title' => ['en' => 'p44'],
            'published' => 1,
            'type' => 'cms',
            'content' => ['en' => 'child page ppp2'],
            'page_id' => $parentId,
            'menu_id' => $menuId,
        ];
        $response4 = $this->post('api/pages?token='.$this->token, $testData4);
        $this->assertTrue($response4->getData()->success);

        $testData5 =
        [
            'title' => ['en' => PageTest::STR_PARENT_TREE], // 'p5',
            'url_slug' => ['en' => 'test-p5'],
            'short_title' => ['en' => 'p55'],
            'published' => 1,
            'type' => 'cms',
            'content' => ['en' => 'pppppppp5'],
            'menu_id' => $menuId,
        ];
        $response5 = $this->post('api/pages?token='.$this->token, $testData5);
        $this->assertTrue($response5->getData()->success);

        return $parentId;
    }

    protected function getPageTestData()
    {
        $m = (app(MenuService::class))->wrapCreate(['name' => ['en' => 'About cmsRS', 'pl' => 'O cmsRS']]);
        $this->assertNotEmpty($m->id);

        $data1p = [
            'title' => ['en' => 'About me', 'pl' => 'O mnie', 'es' => 'Fake'], // require
            'url_slug' => ['en' => 'about-me', 'pl' => 'o-mnie', 'es' => 'fake'], // require
            'short_title' => ['en' => 'About me', 'pl' => 'O mnie', 'es' => 'Fake'], // require
            'description' => ['en' => 'Description... Needed for google', 'pplll' => 'Opis... potrzebne dla googla', 'es' => 'Fake'], // not require
            'published' => 1,
            'commented' => 0,
            'type' => 'cms',
            'content' => ['en' => 'Content about me', 'pl' => 'Zawartosc o mnie', 'es' => 'Fake'], // not require
            'menu_id' => $m->id,
            'images' => [
                ['name' => 'phpunittest1.jpg', 'data' => $this->getFixtureBase64('phpunittest1.jpg')],
                ['name' => 'phpunittest2.jpg', 'data' => $this->getFixtureBase64('phpunittest2.jpg'), 'alt' => ['pl' => 'jakis opis', 'es' => 'Fake']],
            ],
        ];

        return $data1p;
    }

    protected function prepareTestDataForGetByType($type, $predefinedShortTitle)
    {

        foreach ($predefinedShortTitle as $shortTitle) {
            $testData =
                [
                    'title' => ['en' => "title $shortTitle"],
                    'url_slug' => ['en' => "slug-$shortTitle"],
                    'short_title' => ['en' => $shortTitle],
                    'published' => 1,
                    'after_login' => 0,
                    // 'type' => 'slider_main',
                    'type' => $type,
                    'content' => ['en' => "content $shortTitle"],
                    'menu_id' => null,
                    'images' => [],
                ];
            $response = $this->post('api/pages?token='.$this->token, $testData);
            $res = $response->getData();
            $this->assertTrue($res->success);
        }
    }
}
