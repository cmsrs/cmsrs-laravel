<?php

declare(strict_types=1);

namespace App\Data\Cmsrs\Demo\Realistic;

use App\Data\Cmsrs\Demo\DemoDataInterface;
use App\Enums\Cmsrs\Tag\TagCategoryType;
use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\Cms\MenuService;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\Shop\Product\ProductService;
use App\Services\Cmsrs\Tag\TagCategoryService;
use App\Services\Cmsrs\Tag\TagService;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

class DemoRealistic implements DemoDataInterface
{
    /** @var array<string, mixed> */
    private array $cmsData;

    /** @var list<array<string, mixed>> */
    private array $productsData;

    /** @var array<string, mixed> */
    private array $tagsData;

    public function __construct()
    {
        $dataDirectory = __DIR__;

        $this->cmsData = $this->loadJsonFile($dataDirectory.'/cms/cms.json');
        $productsPath = storage_path('app/demo/realistic/products/products.json');
        $productsData = $this->loadJsonFile($productsPath);
        $this->assertListOfObjects($productsData, $productsPath);
        $this->productsData = $productsData;
        $this->tagsData = $this->loadJsonFile($dataDirectory.'/tags/tags.json');
    }

    /**
     * @return array<string, mixed>
     */
    private function getCmsData(): array
    {
        return $this->cmsData;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getProductsData(): array
    {
        return $this->productsData;
    }

    /**
     * @return array<string, mixed>
     */
    private function getTagsData(): array
    {
        return $this->tagsData;
    }

    /**
     * @param  list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>  $tagsByType
     * @return array<string, int>
     */
    private function getTagIdsByKey(array $tagsByType): array
    {
        $tagIdsByKey = [];

        foreach ($tagsByType as $category) {
            foreach ($category['tags'] as $tag) {
                $key = Str::slug($tag['name']['en'], '_');
                $tagIdsByKey[$key] = $tag['id'];
            }
        }

        return $tagIdsByKey;
    }

    /**
     * @param  array<string, mixed>  $pageData
     * @param  array<string, int>  $tagIdsByKey
     * @return array<string, mixed>
     */
    private function replaceTagKeysWithIds(array $pageData, array $tagIdsByKey): array
    {
        if (! isset($pageData['tags']) || ! is_array($pageData['tags'])) {
            return $pageData;
        }

        $pageData['tags'] = array_map(function (string $tagKey) use ($tagIdsByKey): int {
            if (! isset($tagIdsByKey[$tagKey])) {
                throw new RuntimeException("Unknown demo page tag: {$tagKey}");
            }

            return $tagIdsByKey[$tagKey];
        }, $pageData['tags']);

        return $pageData;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function loadJsonFile(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Demo data file does not exist: {$path}");
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Unable to read demo data file: {$path}");
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Invalid JSON in demo data file: {$path}", previous: $exception);
        }

        if (! is_array($data)) {
            throw new RuntimeException("Demo data JSON must have an object or array at its root: {$path}");
        }

        return $data;
    }

    /**
     * @phpstan-assert list<array<string, mixed>> $data
     *
     * @param  array<array-key, mixed>  $data
     */
    private function assertListOfObjects(array $data, string $path): void
    {
        if (! array_is_list($data)) {
            throw new RuntimeException("Demo data JSON must contain a list: {$path}");
        }

        foreach ($data as $item) {
            if (! is_array($item)) {
                throw new RuntimeException("Every item in demo data JSON must be an object: {$path}");
            }

            foreach ($item as $key => $_value) {
                if (! is_string($key)) {
                    throw new RuntimeException("Every item in demo data JSON must be an object: {$path}");
                }
            }
        }
    }

    private function getPageObj(): PageService
    {
        $pageObj = app(PageService::class); // TODO DI

        // $pageObj->setTranslate($this->translate);
        // $pageObj->setContent($this->content);
        return $pageObj;
    }

    private function getMenuObj(): MenuService
    {
        $menuObj = app(MenuService::class); // TODO DI

        // $menuObj->setTranslate($this->translate);
        return $menuObj;
    }

    private function getProductObj(): ProductService
    {
        $productObj = app(ProductService::class); // TODO DI

        // $productObj->setTranslate($this->translate);
        return $productObj;
    }

    // private function getPrivacyPolicy()
    // {
    //     return '<p>POLITYKA COOKIES<br /> <br />Zgodnie z wymaganiami dotyczącymi serwisów internetowych, informuje Państwa, że dla zapewnienia lepszego działania serwisu używam mechanizmu plików cookies.<br /><br />1. Pliki cookies (tzw. "ciasteczka”) stanowią dane informatyczne, w szczególności pliki tekstowe, które są zapisywane i przechowywane w urządzeniu końcowym Użytkownika Serwisu ( na komputerze, smartfonie, tablecie itp.) i przeznaczone są do korzystania ze stron internetowych Serwisu. Cookies zazwyczaj zawierają nazwę strony internetowej, z której pochodzą, czas przechowywania plików cookies na urządzeniu końcowym oraz unikalny numer, służący do identyfikacji przeglądarki, z jakiej następuje połączenie ze stroną internetową.<br /> <br />2.Pliki cookies wykorzystywane są w celu:<br /><br />a) dostosowania zawartości stron internetowych Serwisu do preferencji Użytkownika oraz optymalizacji korzystania ze stron internetowych; w szczególności pliki te pozwalają rozpoznać urządzenie końcowe Użytkownika Serwisu i odpowiednio wyświetlić stronę internetową, dostosowaną do jego indywidualnych potrzeb;<br /><br />b) tworzenia statystyk, które pomagają zrozumieć, w jaki sposób Użytkownicy Serwisu korzystają ze stron internetowych, co umożliwia ulepszanie ich struktury i zawartości;<br /> <br />c) utrzymanie sesji Użytkownika Serwisu (po zalogowaniu), dzięki której Użytkownik nie musi na każdej podstronie Serwisu ponownie wpisywać loginu i hasła (o ile funkcja logowań ie jest dostępna w Serwisie).<br />  <br />3. W ramach Serwisu stosowane są dwa zasadnicze rodzaje plików cookies:<br /> <br />a) "sesyjne" (session cookies), które są plikami tymczasowymi, które przechowywane są w urządzeniu końcowym Użytkownika do czasu wylogowania, opuszczenia strony internetowej lub wyłączenia oprogramowania (przeglądarki internetowej) i które są niezbędne do działania Serwisu oraz korzystania z usług dostępnych w ramach Serwisu;<br /> <br />b) "stałe" (persistent cookies),które przechowywane są w urządzeniu końcowym Użytkownika przez czas określony w parametrach plików cookies lub do czasu ich usunięcia przez Użytkownika.<br /> <br />4. W ramach Serwisu pliki cookies mogą być wykorzystywane w celu:<br /> <br />a) zbierania informacji o sposobie korzystania przez Użytkownika ze stron internetowych Serwisu (np.: informacji na temat obszarów, które odwiedza Użytkownik, czasu jaki na nich spędza oraz problemów jakie na nich napotyka), co pozwala poprawiać działanie stron internetowych Serwisu,<br /> <br />b) zapamiętania wybranych przez Użytkownika ustawień by zapewnić personalizację interfejsu Użytkownika (np. w zakresie wybranego języka lub regionu, z którego pochodzi Użytkownik, rozmiaru czcionki, wyglądu strony internetowej) oraz by dostarczyć Użytkownikowi bardziej spersonalizowane treści i usługi;<br /> <br />5. W wielu przypadkach przeglądark i internetowe domyślnie dopuszczają przechowywanie plików cookies w urządzeniu końcowym Użytkownika. Użytkownicy Serwisu mogą dokonać w każdym czasie zmiany ustawień dotyczących plików cookies w swoich przeglądarkach internetowych. Zmiana ustawień może w szczególności polegać na blokowaniu automatycznej obsługi plików cookies bądź na informowaniu o każdorazowym zamieszczeniu plików cookies w urządzeniu końcowym Użytkownika Serwisu. Szczegółowe informacje o możliwości i sposobach obsługi plików cookies dostępne są w ustawieniach przeglądarki internetowej.<br /> <br />6. Informuje, że ograniczenia stosowania plików cookies mogą wpłynąć na niektóre funkcjonalności dostępne na stronach internetowych Serwisu, co może negatywnie wpłynąć na wygodę korzystania z Serwisu lub doprowadzić do zablokowania niektórych funkcjonalności.</p>';
    // }

    private function createMainPage(): bool
    {
        $admUrl = config('cmsrs.demo') ? '/admin-demo' : '/admin/';
        $mainPage =
        [
            'title' => ['en' => 'cmsRS demo site', 'pl' => 'cmsRS wersja demo'],
            'url_slug' => ['en' => 'main_page', 'pl' => 'main_page'],
            'h1' => ['en' => 'cmsRS demo site', 'pl' => 'cmsRS wersja demo'],
            'short_title' => ['en' => 'cmsRS demo', 'pl' => 'cmsRS demo'],
            'description' => ['en' => 'cmsRS demo site - description', 'pl' => 'cmsRS wersja demo'],
            'published' => 1,
            'commented' => 0,
            'after_login' => 0,
            'type' => 'main_page', // !!
            'content' => ['en' => "
            <div class='container pt-5 starter-template  mt-4 mb-4'>
                <h1>cmsRS demo version</h1>

                <form  class='mt-4 mb-4' action='/en/search' method='get' >
                    <div class='mt-4 mb-4 input-group'>
                        <input type='search' name='key' value='' class='form-control rounded' placeholder='Search products' aria-label='Search'
                        aria-describedby='search-addon' />
                        <button type='submit' class='btn btn-outline-primary'>Search</button>
                    </div>                
                </form>
                


                    <div class='alert alert-danger' role='alert'>
                     This demo version was created solely for demonstration purposes. All products in the store are test products, and the store does not sell real products.
                    </div>

                    <br><br>

                <p class='lead'>
                    Admin panel: <a href=\"$admUrl\">$admUrl</a>
                    <br>
                    <br>
                    admin: adm@cmsrs.pl
                    <br>
                    pass: cmsrs123
                    <br>

                    <br>
                    More information: <a title='cmsRS' href='https://www.cmsrs.pl' >https://www.cmsrs.pl</a>
                </p>
            </div> 
            
            <div class='mt-5 container'><!-- container -->      
            
          </div><!-- container -->

            ", 'pl' => "
            <div class='container pt-5 starter-template  mt-4 mb-4'>
                <h1>cmsRS wersja demo</h1>

                <form  class='mt-4 mb-4' action='/pl/search' method='get' >
                    <div class='mt-4 mb-4 input-group'>
                        <input type='search' name='key' value='' class='form-control rounded' placeholder='Wyszukiwarka produktów' aria-label='Search'
                        aria-describedby='search-addon' />
                        <button type='submit' class='btn btn-outline-primary'>Szukaj</button>
                    </div>                
                </form>




                    <div class='alert alert-danger' role='alert'>
                    Ta wersja demo została stworzona wyłącznie w celach demonstracyjnych. Wszystkie produkty w sklepie są produktami testowymi, a sklep nie prowadzi sprzedaży rzeczywistych produktów.
                    </div>

                    <br><br>

                <p class='lead'>
                    Panel administracyjny: <a href=\"$admUrl\">$admUrl</a>
                    <br>
                    <br>
                    admin: adm@cmsrs.pl
                    <br>
                    hasło: cmsrs123
                    <br>

                    <br>
                    Więcej informacji: <a title='cmsRS' href='https://www.cmsrs.pl' >https://www.cmsrs.pl</a>
                </p>
            </div>


            <div class='mt-5 container'><!-- container -->    

            
          </div><!-- container -->


            "],
            'menu_id' => null,
            'page_id' => null,
            // 'images' => []
        ];

        $this->getPageObj()->wrapCreate($mainPage);

        return true;
    }

    /**************************/
    /* public **************** */
    /**************************/

    /**
     * @param  list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>  $tags
     * @return array<string, Page>
     */
    public function pagesAndMenu(array $tags, bool $unitTest = false): array
    {
        if ($unitTest) {
            throw new RuntimeException("We don't use PHPUnit with realistic data. Maybe we'll add tests later.");
        }
        $this->createMainPage();

        $tagIdsByKey = $this->getTagIdsByKey($tags);

        $cmsData = $this->getCmsData();

        foreach ($cmsData['standalone_and_inner_pages'] ?? [] as $page) {
            $createdPage = $this->getPageObj()->wrapCreate($page, true);
            // if (empty($createdPage)) {
            //     throw new RuntimeException("Problem creating standalone page: ".print_r($page, true));
            // }
        }

        $outPages = [];
        foreach ($cmsData['navigation'] as $menuAndPages) {
            if (empty($menuAndPages['name']) || ! is_array($menuAndPages['name'])) {
                throw new RuntimeException('Problem with menu name');
            }
            $menu = $this->getMenuObj()->wrapCreate(['name' => $menuAndPages['name']]);
            // if( empty($menu) ){
            //     throw new RuntimeException("problem with create menu for ".print_r($menuAndPages, true)  );
            // }

            $pages = $menuAndPages['pages'] ?? [];
            if (empty($pages)) {
                throw new RuntimeException('I cant find pages for given menu ='.print_r($menuAndPages, true));
            }

            foreach ($pages as $page) {
                $page = $this->replaceTagKeysWithIds($page, $tagIdsByKey);
                $page['menu_id'] = $menu->id;
                $p = $this->getPageObj()->wrapCreate($page, true);
                // if( empty($p) ){
                //     throw new RuntimeException("problem with create page for menu=".print_r($menuAndPages, true)  );
                // }
                if (isset($page['type']) && ($page['type'] == 'shop') && ! empty($page['name'])) {
                    $outPages[$page['name']] = $p;
                }

                $pageChildren = $page['children'] ?? [];
                foreach ($pageChildren as $pageChild) {
                    $pageChild = $this->replaceTagKeysWithIds($pageChild, $tagIdsByKey);
                    $pageChild['page_id'] = $p->id;
                    $pageChild['menu_id'] = $menu->id;
                    $pCh = $this->getPageObj()->wrapCreate($pageChild, true);
                    // if( empty($pCh) ){
                    //     throw new RuntimeException("problem with create page for page=".print_r($pageChild, true)  );
                    // }
                    if (isset($pageChild['type']) && ($pageChild['type'] == 'shop') && ! empty($pageChild['name'])) {
                        $outPages[$pageChild['name']] = $pCh; // only childen, page_type = shop and name should't be empty
                    }
                }
            }
        }

        return $outPages;
    }

    /**
     * @param  list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>  $tags
     * @param  array<string, Page>  $p
     * @return list<Product>
     *
     * @throws RuntimeException When JSON data is invalid or a page cannot be found.
     */
    public function product(array $tags, array $p, bool $unitTest = false): array
    {

        if ($unitTest) {
            throw new RuntimeException("We don't use PHPUnit with realistic data. Maybe we'll add tests later.");
        }

        $tagIdsByKey = $this->getTagIdsByKey($tags);

        $productsData = $this->getProductsData();

        $outProducts = [];

        foreach ($productsData as $productKey => $productData) {
            $productData = $this->replaceTagKeysWithIds($productData, $tagIdsByKey);
            $productData['published'] = 1;
            if (empty($productData['page_name'])) {
                throw new RuntimeException("json data error: page_name should be set for product: $productKey");
            }
            $pageName = $productData['page_name'];
            if (! isset($p[$pageName]) || empty($p[$pageName]->getId())) {
                throw new RuntimeException("json data error: page_name '$pageName' i can't be found in pages array for product: ".print_r($productData, true));
            }

            $pageId = $p[$pageName]->getId();
            $productData['page_id'] = $pageId;
            $outProducts[] = $this->getProductObj()->wrapCreate($productData, true);
        }

        return $outProducts;
    }

    /**
     * @return array<string, list<array{id: int, name: array<string, string>, tags: list<array{id: int, name: array<string, string>}>}>>
     */
    public function createTags(): array
    {
        $createdTags = [];
        $tagCategoryService = app(TagCategoryService::class);
        $tagService = app(TagService::class);

        foreach ($this->getTagsData() as $entityType => $categories) {
            $createdTags[$entityType] = [];

            foreach ($categories as $categoryData) {
                $category = $tagCategoryService->createTagCategory([
                    'entity_type' => TagCategoryType::from($entityType),
                    'name' => $categoryData['category_name'],
                ]);

                $tags = [];
                foreach ($categoryData['tags'] as $tagData) {
                    $tag = $tagService->createTag([
                        'tag_category_id' => $category->id,
                        'name' => $tagData['name'],
                    ]);

                    $tags[] = [
                        'id' => $tag->id,
                        'name' => $tagData['name'],
                    ];
                }

                $createdTags[$entityType][] = [
                    'id' => $category->id,
                    'name' => $categoryData['category_name'],
                    'tags' => $tags,
                ];
            }
        }

        return $createdTags;
    }
}
