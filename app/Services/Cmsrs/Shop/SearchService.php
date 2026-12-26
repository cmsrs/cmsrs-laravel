<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Shop;

use App\Models\Cmsrs\Cms\Page;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\Shop\Product\ProductDataService;

class SearchService
{
    public function __construct(
        private ProductDataService $productDataService,
    ) {}

    /**
     * todo sprawdzic indexy dla:
     * page_id
     * created_at
     * updated_at
     * price
     * wykorzystaj: EXPLAIN
     *
     * @return array{
     *     products: array<int, array<string, mixed>>,
     *     pagination: array{
     *         current_page: int,
     *         per_page: int,
     *         total: int,
     *         last_page: int,
     *         sort_by: string,
     *         sort_direction: string
     *     }
     * }
     */
    public function getPaginatedProductsWithImagesByPageId(
        ?int $pageId,
        string $lang,
        int $page,
        string $sortBy = 'created_at',
        string $sortDirection = 'desc',
        bool $withUrls = false,
        ?string $searchKey = null
    ): array {
        $perPage = max(1, ConfigService::getPaginationFront());

        $allowedSortColumns = [
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'name' => 'product_name',
            'price' => 'price',
        ];

        $sortBy = array_key_exists($sortBy, $allowedSortColumns) ? $sortBy : 'created_at';
        $sortColumn = $allowedSortColumns[$sortBy];
        $sortDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        $query = Product::query();

        // Filter by category (pageId) if provided
        if ($pageId !== null) {
            $pageExists = Page::find($pageId);
            if (! $pageExists) {
                throw new \InvalidArgumentException("Page with ID {$pageId} does not exist.");
            }

            $query->whereIn(
                'products.page_id',
                $this->productDataService->getPageIdsWithShopChildren($pageId)
            );
        } else {
            $query
                ->where('products.published', 1)
                ->whereHas('page', function ($pageQuery): void {
                    $pageQuery->where('published', 1)
                        ->where('after_login', 0);
                });
        }

        $searchKey = trim((string) $searchKey);

        if ($searchKey !== '') {
            $query->whereHas('translates', function ($q) use ($lang, $searchKey) {
                $q->where('lang', $lang)
                    ->where('column', 'product_name')
                    ->where('value', 'like', '%'.$searchKey.'%');
            });
        }

        $total = $query->count();

        // moze sprawdzic w testach -- co sie stanie jak nie bedzie produktow

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);

        if ($sortColumn === 'product_name') {
            // Wariant z subquery:
            // $nameSubquery = DB::table('translates')
            //     ->select('value')
            //     ->whereColumn('translates.product_id', 'products.id')
            //     ->where('column', 'product_name')
            //     ->where('lang', $lang)
            //     ->limit(1);
            // $query->orderBy($nameSubquery, $sortDirection);

            $query
                ->select('products.*')
                ->leftJoin('translates', function ($join) use ($lang): void {
                    $join->on('translates.product_id', '=', 'products.id')
                        ->where('translates.column', '=', 'product_name')
                        ->where('translates.lang', '=', $lang);
                })
                ->orderBy('translates.value', $sortDirection);
        } else {
            $query->orderBy($sortColumn, $sortDirection);
        }

        $products = $query
            ->orderBy('products.id', 'asc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'products' => $this->productDataService->getAllProductsWithImagesArr(
                $products,
                $withUrls,
                $lang
            ),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'sort_by' => $sortBy,
                'sort_direction' => $sortDirection,
            ],
        ];
    }
}
