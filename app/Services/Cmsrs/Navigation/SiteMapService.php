<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Navigation;

use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\Shop\Product\ProductDataService;

class SiteMapService
{
    public function __construct(
        private readonly ConfigService $configService,
        private readonly UrlService $urlService,
        private readonly ProductDataService $productDataService,
    ) {}

    /**
     * we dont put login and rwgister pages in sitemap, because they are not indexed by search engines - they have got 302 status
     *
     * @return list<string>
     */
    public function getUrls(): array
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $langs = $this->configService->arrGetLangs();
        $pages = Page::query()
            ->where('after_login', '=', 0)
            ->where('published', '=', 1)
            ->where('type', '!=', 'inner')
            ->get();
        $productUrls = $this->getProductsUrl();
        $urls = [];

        foreach ($langs as $lang) {
            foreach ($pages as $page) {
                $pageUrl = $this->urlService->getUrl($page, $lang);
                if ($pageUrl !== null) {
                    $urls[] = $appUrl.$pageUrl;
                }
            }

            foreach ($productUrls as $productUrl) {
                if (isset($productUrl[$lang])) {
                    $urls[] = $appUrl.$productUrl[$lang];
                }
            }
        }

        if (config('cmsrs.features.shop')) {
            foreach ($langs as $lang) {
                $urls[] = $this->configService->isManyLangs()
                    ? route('checkout', ['lang' => $lang])
                    : route('checkout');
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * It is needed for sitemap -- and use in tests therefore it is public
     *
     * @return array<int, array<string, string|null>>
     */
    public function getProductsUrl(): array
    {
        $urls = [];
        $langs = ConfigService::arrGetLangsEnv();

        Product::with(['translates', 'contents', 'page'])
            ->where('published', '=', 1)
            ->whereHas('page', function ($query) {
                $query->where('published', '=', 1);
            })
            ->orderBy('id')
            ->chunkById(500, function ($products) use (&$urls, $langs) {
                foreach ($products as $product) {
                    $arrProduct = $this->productDataService->getProductDataFormat($product);

                    foreach ($langs as $lang) {
                        $urls[][$lang] = $this->productDataService->getProductUrl(
                            $product,
                            $lang,
                            $arrProduct['product_name'][$lang]
                        );
                    }
                }
            });

        return $urls;
    }
}
