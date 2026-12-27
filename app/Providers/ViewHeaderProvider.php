<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Cmsrs\Cms\Page\PageDataService;
use App\Services\Cmsrs\Cms\Page\PageService;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\Helpers\RequestService;
use App\Services\Cmsrs\Navigation\NavigationService;
use App\Services\Cmsrs\Navigation\UrlService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewHeaderProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer('includes.header', function ($view) {
            $configService = app(ConfigService::class);
            $pageService = app(PageService::class);
            $urlService = app(UrlService::class);
            $navigationService = app(NavigationService::class);
            $requestService = app(RequestService::class);

            $lang = $requestService->getLangFromRequest();
            $langs = $configService->arrGetLangs();
            $manyLangs = $configService->isManyLangs();
            $defaultLang = $configService->getDefaultLang();

            $mainPage = $pageService->getFirstPageByTypeCache('main_page');
            $urlMainPage = $mainPage
                ? $urlService->getUrl($mainPage, $lang)
                : '/';
            $shopPage = $pageService->getFirstPageByTypeCache('shop');
            $urlShop = $shopPage
                ? $urlService->getUrl($shopPage, $lang)
                : null;

            $data = $view->getData();
            $page = $data['page'] ?? null;   //
            $productNameSlug = $data['product_name_slug'] ?? null;
            $routeName = request()->route()?->getName(); //

            $allUrlsByPageOrRouteName = $urlService->getAllUrlsByPageOrRouteName($page, $productNameSlug, $routeName);

            $view->with([
                'treeMenu' => $navigationService->getNavigationTreeCache(Auth::check()),
                'lang' => $lang,
                'langs' => $langs,
                'manyLangs' => $manyLangs,
                'defaultLang' => $defaultLang,
                'currency' => $configService->getCurrency(),
                'urlMainPage' => $urlMainPage,
                'urlShop' => $urlShop,
                'allUrlsByPageOrRouteName' => $allUrlsByPageOrRouteName,

            ]);
        });

        View::composer('includes.*footer', function ($view) {

            $pageService = app(PageService::class);
            $requestService = app(RequestService::class);

            $lang = $requestService->getLangFromRequest();
            $footerPages = $pageService->getFooterPages($lang);

            $view->with([
                'lang' => $lang,
                'footerPages' => $footerPages,
            ]);
        });

        View::composer('layouts.default', function ($view) {

            $pageService = app(PageService::class);
            $requestService = app(RequestService::class);

            $lang = $requestService->getLangFromRequest();
            $data = $view->getData();
            $page = $data['page'] ?? null;   //

            $imagesGlobal = [];
            if ($page && $page->type === 'gallery') {
                $imagesGlobal = $pageService->arrImages($page, $lang);
            }

            $view->with('imagesGlobal', $imagesGlobal);
        });

        View::composer('layouts.index', function ($view) {
            $data = $view->getData();
            $lang = $data['lang'] ?? null;
            if (! is_string($lang)) {
                $lang = app(RequestService::class)->getLangFromRequest();
            }

            $boxes = $this->getDemoMainPageBoxes(app(PageDataService::class), $lang);
            $view->with('demoMainPageBoxes', $boxes);
        });

    }

    /**
     * @return array{
     *     title1?: string, title2?: string, title3?: string,
     *     box1?: ?string, box2?: ?string, box3?: ?string
     * }
     */
    private function getDemoMainPageBoxes(PageDataService $pageDataService, string $lang): array
    {
        $boxes = [];

        foreach ([1, 2, 3] as $number) {
            $shortTitle = "main_page_box{$number}";
            $title = $pageDataService->getPageDataByShortTitleCache($shortTitle, 'title', $lang);

            if (! $title) {
                continue;
            }

            $boxes["title{$number}"] = $title;
            $boxes["box{$number}"] = $pageDataService->getPageDataByShortTitleCache($shortTitle, 'content', $lang);
        }

        return $boxes;
    }
} // END OF CLASS
