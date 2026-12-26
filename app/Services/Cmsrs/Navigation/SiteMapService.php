<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Navigation;

use App\Models\Cmsrs\Cms\Page;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\Shop\Product\ProductService;

class SiteMapService
{
    public function __construct(
        private readonly ConfigService $configService,
        private readonly UrlService $urlService,
        private readonly ProductService $productService,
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
        $productUrls = $this->productService->getProductsUrl();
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
}
