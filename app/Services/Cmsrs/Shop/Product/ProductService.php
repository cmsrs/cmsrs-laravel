<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Shop\Product;

use App\Enums\Cmsrs\SortDirection;
use App\Models\Cmsrs\Shop\Basket;
use App\Models\Cmsrs\Shop\Checkout;
use App\Models\Cmsrs\Shop\Product;
use App\Models\Cmsrs\Translate;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\ContentService;
use App\Services\Cmsrs\Helpers\ArrObjHelperService;
use App\Services\Cmsrs\Helpers\PriceHelperService;
use App\Services\Cmsrs\ImageService;
use App\Services\Cmsrs\Shop\DeliverService;
use App\Services\Cmsrs\Shop\PaymentService;
use App\Services\Cmsrs\Tag\TaggableService;
use App\Services\Cmsrs\TranslateService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private ImageService $imageService,
        private PriceHelperService $priceHelperService,
        private DeliverService $deliverService,
        private TranslateService $translateService,
        private ContentService $contentService,
        private ProductDataService $productDataService,
        private TaggableService $taggableService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getProductData(Product $product, string $lang): array
    {
        $data = [];
        $urls = $this->productDataService->getProductUrls($product);
        $data['url_category'] = $urls['url_category'];
        // $data['url_product'] = $urls['url_product'];
        $productArr = $this->productDataService->getProductDataByProductArr($product);
        $data['product'] = $productArr;
        $data['h1'] = $productArr['product_name'][$lang];
        $data['product_name'] = $productArr['product_name'];
        $data['product_name_slug'] = $productArr['product_name_slug'];
        $data['page_title'] = $productArr['product_name'][$lang] ?? config('app.name', 'cmsRS');
        $data['seo_description'] = $productArr['product_description'][$lang] ?? config('app.name', 'cmsRS');

        $data['images'] = $this->imageService->getImagesAndThumbsByTypeAndRefId('product', $product->id, $lang);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveCheckout(array $data, ?int $userId, ?string $sessionId): array
    {
        if (empty($data['products']) || ! is_array($data['products'])) {
            throw new \Exception('No products in post - checkout');
        }
        $payment = PaymentService::getPayment($data['payment']);
        if (empty($payment)) {
            throw new \Exception('Payment problem - checkout');
        }

        $deliver = $this->deliverService->getDeliver($data['deliver']);
        if (empty($deliver)) {
            throw new \Exception('Deliver problem - checkout');
        }

        $reindexBaskets = ArrObjHelperService::reIndexArr($data['products']);
        $productsDataAndTotalAmount = $this->createPaymentData($reindexBaskets);
        if (empty($productsDataAndTotalAmount['baskets'])) {
            throw new \Exception('No data in basket (not found data in db)');
        }
        $baskets = $productsDataAndTotalAmount['baskets'];

        unset($data['products']);
        $checkout = $data;
        $checkout['user_id'] = $userId; // Auth::check() ? Auth::user()->id : null;
        $checkout['session_id'] = $sessionId; // session()->getId();
        $checkout['price_total'] = $productsDataAndTotalAmount['totalAmount'];
        $checkout['price_deliver'] = $deliver['price'];
        $checkout['price_total_add_deliver'] = $checkout['price_total'] + $checkout['price_deliver'];

        // without transaction
        // $objCheckout = Checkout::create($checkout);
        // if (empty($objCheckout->id)) {
        //     throw new \Exception("I cant get objCheckout id - problem with save checkout");
        // }

        // foreach($baskets as $basket){
        //     $basket['checkout_id'] = $objCheckout->id;
        //     Basket::create($basket);
        //     Log::debug(' create basket: '.var_export( $basket , true ) );
        // }

        try {
            $objCheckout = DB::transaction(function () use ($checkout, $baskets) {
                $objCheckout = Checkout::create($checkout);

                if (empty($objCheckout->id)) {
                    throw new \Exception(
                        'I cant get objCheckout id - problem with save checkout'
                    );
                }

                foreach ($baskets as $basket) {
                    $basket['checkout_id'] = $objCheckout->id;
                    Basket::create($basket);
                }

                return $objCheckout;
            });

        } catch (\Throwable $e) {
            Log::error('Checkout transaction failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => $userId,
                'session_id' => $sessionId,
            ]);

            throw $e;
        }

        return [
            'productsDataAndTotalAmount' => $productsDataAndTotalAmount,
            'checkout' => $checkout,
            'objCheckout' => $objCheckout,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function getPaginationItems(string $lang, string $column, SortDirection $direction, ?string $search): LengthAwarePaginator
    {
        $query = Product::query()
            ->leftJoin('translates as product_translates', function ($join) use ($lang) {
                $join->on('product_translates.product_id', '=', 'products.id')
                    ->where('product_translates.lang', '=', $lang)
                    ->where('product_translates.column', '=', 'product_name');
            })
            ->leftJoin('translates as page_translates', function ($join) use ($lang) {
                $join->on('page_translates.page_id', '=', 'products.page_id')
                    ->where('page_translates.lang', '=', $lang)
                    ->where('page_translates.column', '=', 'short_title');
            })
            ->select(
                'products.*',
                'product_translates.value as product_name',
                'page_translates.value as page_short_title'
            );

        $search = is_string($search) ? trim($search) : '';
        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('products.sku', 'like', '%'.$search.'%')
                    ->orWhere('product_translates.value', 'like', '%'.$search.'%');
            });
        }

        $sortColumn = match ($column) {
            'product_name' => 'product_translates.value',
            'page_short_title' => 'page_translates.value',
            default => 'products.'.$column,
        };
        $sortDirection = $direction === SortDirection::DESC ? 'desc' : 'asc';

        $productsPagination = $query
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('products.id', 'asc')
            ->paginate(ConfigService::getPagination());

        $productsPagination->getCollection()->transform(function (Product $product) {
            $product->setAttribute(
                'price_description',
                $this->priceHelperService->getPriceDescriptionWrap($product->price ?? 0)
            );
            $product->setAttribute(
                'images',
                $this->imageService->getImagesAndThumbsByTypeAndRefId('product', $product->id)
            );

            return $product;
        });

        return $productsPagination;
    }

    /**
     * @param  Collection<int, Translate>  $productTranslates
     */
    public static function getDefaultProductName(Collection $productTranslates, string $lang): string
    {
        $defaultProductName = '';

        foreach ($productTranslates as $translate) {
            if (($translate->column == 'product_name') && ($translate->lang == $lang)) {
                $defaultProductName = $translate->value ?? '';
                break;
            }
        }

        return $defaultProductName;
    }

    /**
     * @param  array<int, mixed>  $arrCart
     * @return array<string, mixed>
     */
    public function createPaymentData(array $arrCart): array
    {
        $ids = array_keys($arrCart);

        $products = Product::with(['translates'])
            ->whereIn('id', $ids)
            ->orderBy('id', 'asc')
            ->get();

        $lang = ConfigService::getDefaultLang();

        $result = [
            'products' => [],
            'baskets' => [],
            'orders' => [],
            'totalAmount' => 0,
        ];

        foreach ($products as $product) {

            $item = $arrCart[$product->id];

            if (empty($item['qty'])) {
                throw new \Exception('qty empty - something wrong');
            }

            $qty = $item['qty'];

            $name = ProductService::getDefaultProductName(
                $product->translates,
                $lang
            );

            // 1. PAYMENT PRODUCTS
            $result['products'][] = [
                'name' => $name,
                'unitPrice' => $product->price,
                'quantity' => $qty,
            ];

            // 2. BASKETS
            $result['baskets'][] = [
                'qty' => $qty,
                'price' => $product->price,
                'product_id' => $product->id,
            ];

            // 3. ORDERS
            $productImage = $this->imageService
                ->getImagesAndThumbsByTypeAndRefId('product', $product->id)
                ->toArray();

            $result['orders'][] = [
                'name' => $name,
                'unitPrice' => $product->price,
                'unit_price_description' => $this->priceHelperService->getPriceDescriptionWrap($product->price ?? 0),
                'qty' => $qty,
                'product_id' => $product->id,
                'product_url' => $this->productDataService->getProductUrl($product, $lang, $name),
                'product_img' => $productImage[0]['fs']['small'] ?? '',
            ];

            $result['totalAmount'] += $product->price * $qty;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function checkIsDuplicateName(array $data, ?int $id = null): array
    {
        // it is not good because we fetch all aproducts: getAllProductsWithImages
        // $out = ['success' => true];
        // $products = $this->productDataService->getAllProductsWithImages();
        // foreach ($products as $product) {
        //     if ($product['id'] == $id) {
        //         continue;
        //     }
        //     foreach ($product['product_name'] as $lang => $name) {
        //         if (empty($data['product_name']) || empty($data['product_name'][$lang])) {
        //             throw new \Exception('product_name is empty - but is require');
        //         }
        //         $nameIn = Str::slug($data['product_name'][$lang], '-');
        //         $n = Str::slug($name, '-');

        //         if ($nameIn == $n) {
        //             $out['success'] = false;
        //             $out['error']['product_name'] = "Duplicate product name: $name ($lang)";
        //             break;
        //         }
        //     }
        // }
        // return $out;

        // new version
        if (empty($data['product_name']) || ! is_array($data['product_name'])) {
            throw new \Exception('product_name is empty - but is required');
        }

        foreach ($data['product_name'] as $lang => $name) {
            if (empty($name)) {
                throw new \Exception("product_name is empty for language: $lang");
            }

            $slug = Str::slug($name, '-');

            $duplicate = DB::table('translates')
                ->where('lang', $lang)
                ->where('column', 'product_name')
                ->when($id !== null, fn ($query) => $query->where('product_id', '!=', $id))
                ->get(['product_id', 'value'])
                ->first(fn ($translate) => Str::slug($translate->value, '-') === $slug);

            if ($duplicate) {
                return [
                    'success' => false,
                    'error' => [
                        'product_name' => "Duplicate product name: {$duplicate->value} ({$lang})",
                    ],
                ];
            }
        }

        return ['success' => true];
    }

    /**
     * use also in script to load demo (test) data
     * php artisan cmsrs:load-demo-data
     *
     * @param  array<string, mixed>  $data
     */
    public function wrapCreate(array $data, bool $cli = false): Product
    {
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $product = Product::create($data);

        if (empty($product->id)) {
            throw new \Exception('I cant get product id');
        }
        $this->createTranslate(['product_id' => $product->id, 'data' => $data]);

        if (! empty($data['images']) && is_array($data['images'])) {
            // $this->imageService->setTranslate($this->translateService);
            $this->imageService->createImages($data['images'], 'product', $product->id, $cli);
        }

        if (! empty($tags) && is_array($tags)) {
            $this->taggableService->updateTags($product, $tags);
        }

        return $product;
    }

    /**
     * @param  array<string, mixed>  $dd
     */
    public function createTranslate(array $dd, bool $create = true): void
    {
        $this->translateService->wrapCreate($dd, $create);
        $this->contentService->wrapCreate($dd, $create);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function wrapUpdate(Product $mProduct, array $data): bool
    {
        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        $res = $mProduct->update($data);
        $this->createTranslate(['product_id' => $mProduct->id, 'data' => $data], false);

        if (is_array($tags)) {
            $this->taggableService->updateTags($mProduct, $tags);
        }

        return $res;
    }

    public function getProductBySlug(string $productSlug, string $lang): ?Product
    {
        // old solution - it is not good solution, because it is load all products and then search by slug
        // $productOut = null;
        // $products = $this->productDataService->getAllProductsWithTranslates();
        // foreach ($products as $product) {
        //     $arrProduct = $this->productDataService->getProductDataFormat($product);
        //     if ($productSlug == Str::slug($arrProduct['product_name'][$lang], '-')) {
        //         $productOut = $product;
        //         break;
        //     }
        // }
        // return $productOut;

        // optimalization perpouse - it is better solution, because it is search by slug in db
        $productId = DB::table('translates')
            ->where('lang', $lang)
            ->where('column', 'product_name')
            ->orderBy('product_id')
            ->get(['product_id', 'value'])
            ->first(function ($translate) use ($productSlug) {
                return Str::slug($translate->value, '-') === $productSlug;
            });

        if (! $productId) {
            return null;
        }

        return Product::with(['translates', 'contents'])
            ->whereKey($productId->product_id)
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function getProductWithTranslatesContentsAndImages(Product $mProduct): array
    {
        $productOut = Product::with(['translates', 'contents'])->find($mProduct->id);
        if (! $productOut) { // phpstan8 fix
            throw new \Exception('Product not found');
        }

        $data = $this->productDataService->getProductDataByProductArr($productOut);
        $data['tags'] = $this->taggableService->getTagIds($productOut);

        return $data;
    }

    /**
     * It is needed for sitemap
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


    /**
     * It is needed for sitemap
     *
     * ____return array<int, array<string, string|null>>
     */
    /*
    public function getProductsUrl(): array
    {
        $urls = [];
        $products = Product::with(['translates', 'contents', 'page'])->where('published', '=', 1)->orderBy('id', 'asc')->get();
        $i = 0;
        foreach ($products as $product) {
            if ($product['page']->published && $product->published) {
                $arrProduct = $this->productDataService->getProductDataFormat($product);
                $langs = ConfigService::arrGetLangsEnv();
                foreach ($langs as $lang) {
                    $urls[$i][$lang] = $this->productDataService->getProductUrl($product, $lang, $arrProduct['product_name'][$lang]);
                }
                $i++;
            }
        }

        return $urls;
    }
    */
}
