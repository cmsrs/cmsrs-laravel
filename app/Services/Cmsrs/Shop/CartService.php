<?php

declare(strict_types=1);

namespace App\Services\Cmsrs\Shop;

use App\Models\Cmsrs\Image;
use App\Models\Cmsrs\Shop\Product;
use App\Services\Cmsrs\Shop\Product\ProductDataService;
use App\Services\Cmsrs\Helpers\PriceHelperService;
use App\Services\Cmsrs\ImageService;

class CartService
{

    public function __construct(
        private ImageService $imageService,
        private PriceHelperService $priceHelperService,
        private ProductDataService $productDataService,
    ) {
    }

    /**
     * @param  list<array{id: int, qty: int}>  $cart
     * @return list<array{
     *     id: int,
     *     qty: int,
     *     name: string,
     *     price: int,
     *     price_description: string,
     *     url_product: string|null,
     *     url_image: string|null,
     *     subtotal: int
     * }>
     */
    public function prepareCart(array $cart, string $lang): array
    {
        $productIds = array_values(array_unique(array_column($cart, 'id')));

        $products = Product::query()
            ->where('published', 1)
            ->whereHas('page', fn ($query) => $query
                ->where('type', 'shop')
                ->where('published', 1)
                ->where('after_login', 0))
            ->whereKey($productIds)
            ->with([
                'translates' => fn ($query) => $query
                    ->where('column', 'product_name')
                    ->where('lang', $lang),
                'page',
                'images' => fn ($query) => $query
                    ->orderBy('position')
                    ->orderBy('id'),
            ])
            ->get()
            ->keyBy('id');

        $preparedCart = [];
        foreach ($cart as $item) {
            $product = $products->get($item['id']);
            if (! $product) {
                continue;
            }

            $translation = $product->translates->first();
            $name = $translation?->value;
            if (! is_string($name) || $name === '') {
                throw new \RuntimeException(
                    "Product {$product->id} has no name for language {$lang}"
                );
            }

            $price = (int) $product->price;
            if ($price <= 0) {
                throw new \RuntimeException(
                    "Product {$product->id} has invalid price"
                );
            }

            $qty = $item['qty'];

            // explanation code - for security and overflow prevention:
            // $price > PHP_INT_MAX / $qty
            // $price * $qty > PHP_INT_MAX
            if ($price > intdiv(PHP_INT_MAX, $qty)) {
                throw new \RuntimeException('Cart subtotal overflow');
            }

            $image = $product->images->first();

            $preparedCart[] = [
                'id' => $product->id,
                'qty' => $qty,
                'name' => $name,
                'price' => $price,
                'price_description' => $this->priceHelperService->getPriceDescriptionWrap($price),
                'url_product' => $this->productDataService->getProductUrl($product, $lang, $name),
                'url_image' => $image
                    ? $this->imageService->getAllImage($image, false)[Image::IMAGE_THUMB_TYPE_SMALL]
                    : null,
                'subtotal' => $price * $qty,
            ];
        }

        return $preparedCart;
    }
}
