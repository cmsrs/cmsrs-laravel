<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Cms\Page;

use App\Models\Cmsrs\Cms\Page;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\ImageService;
use App\Services\Cmsrs\Navigation\UrlService;
use App\Services\Cmsrs\Translation\TranslationReader;

class PageViewService
{
    public function __construct(
        private PageDataService $pageDataService,
        private UrlService $urlService,
        private ImageService $imageService,
        private ConfigService $configService,
        private TranslationReader $translationReader
    ) {}

    /**
     * @param  array<string, mixed>  $dataIn
     * @return array<string, mixed>
     */
    public function getDataToView(Page $mPage, array $dataIn): array
    {
        if (empty($dataIn['lang'])) {
            throw new \Exception('Now lang in dataIn');
        }
        $lang = $dataIn['lang'];

        $langs = $dataIn['langs'];
        $view = $this->getViewNameByType($mPage);
        $dataDependOnView = $this->getDataDependOnView($mPage, $view, $lang);

        $data = [
            'page' => $mPage,
            'menus' => isset($dataIn['menus']) ? $dataIn['menus'] : null,
            'images' => $this->imageService->getImagesAndThumbsByTypeAndRefId('page', $mPage->id),
            // to powinno byc rozdzielone na h1 i title, ale w cmsRS jest tylko h1, wiec title = h1
            'h1_title' => $this->translationReader->translatesByColumnAndLang($mPage, 'h1', $lang)
                ?? $this->translationReader->translatesByColumnAndLang($mPage, 'title', $lang)
                ?? config('app.name', 'cmsRS'),
            'content' => $this->translationReader->translatesByColumnAndLang($mPage, 'content', $lang),
            'seo_description' => $this->translationReader->translatesByColumnAndLang($mPage, 'description', $lang) ?? config('app.name', 'cmsRS'),
            'products' => null,
            'lang' => $lang,
            'langs' => $langs,
            're_public' => config('cmsrs.recaptcha.public'),  // env('GOOGLE_RECAPTCHA_PUBLIC', ''),
            'view' => 'cmsrs.'.$view,
            'companyData' => $this->pageDataService->getPageDataByShortTitleCache('company_data', 'content', $lang),
        ];

        return array_merge($data, $dataDependOnView, $dataIn);
    }

    private function getViewNameByType(Page $mPage): string
    {
        $type = $mPage->type;
        if ($type == 'projects') {
            $view = 'projects';
        } elseif ($type == 'clear') {
            $view = 'clear';
        } elseif ($type == 'privacy_policy') { // it is used in footer, not related in menu
            $view = 'in'; // (before: 'in' ) it can be cms (each language have got own language, not one language in each pages)
        } elseif ($type == 'gallery') {
            $view = 'gallery';
        } elseif ($type == 'shop') {
            $view = 'shop';
            // } elseif ($type == 'checkout') {
            //     $view = 'checkout';
            // } elseif ($type == 'register') {
            //     $view = 'register';
            // } elseif ($type == 'home') {
            //     $view = 'home';
            // } elseif ($type == 'shoppingsuccess') {
            //     $view = 'shoppingsuccess';
            // } elseif ($type == 'search') {
            //     $view = 'search';
            // } elseif ($type == 'forgot') {
            //     $view = 'forgot';
        } else {
            $view = 'cms';
        }

        return $view;
    }

    /**
     * @return array<string, mixed>
     */
    private function getDataDependOnView(Page $mPage, string $view, string $lang): array
    {
        $data = [];
        if ($view == 'projects') {
            $data['content_default_lang'] = $this->translationReader->translatesByColumnAndLang($mPage, 'content', $this->configService->getDefaultLang());
        } elseif ($view == 'shop') {
            $data['page_url'] = $this->urlService->getUrl($mPage, $lang);
        }

        return $data;
    }

    /**
     * @return array{
     *     title1?: string, title2?: string, title3?: string,
     *     box1?: ?string, box2?: ?string, box3?: ?string
     * }
     */
    public function getMainPageBoxes(string $lang): array
    {
        $boxes = [];

        foreach ([1, 2, 3] as $number) {
            $shortTitle = "main_page_box{$number}";
            $title = $this->pageDataService->getPageDataByShortTitleCache($shortTitle, 'title', $lang);

            if (! $title) {
                continue;
            }

            $boxes["title{$number}"] = $title;
            $boxes["box{$number}"] = $this->pageDataService->getPageDataByShortTitleCache($shortTitle, 'content', $lang);
        }

        return $boxes;
    }

    
}
