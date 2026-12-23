<?php

declare(strict_types=1);

namespace App\Http\Controllers\Cmsrs\Api\Shop;

use App\Http\Controllers\Controller;
use App\Services\Cmsrs\ConfigService;
use App\Services\Cmsrs\Helpers\PriceHelperService;
use App\Services\Cmsrs\Shop\Product\ProductDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    public function __construct(
        private ConfigService $configService,
        private ProductDataService $productDataService,
        private PriceHelperService $priceHelperService,
    ) {}

    public function prepare(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'cart' => 'present|array|max:100',
            'cart.*.id' => 'required|integer|min:1|distinct',
            'cart.*.qty' => 'required|integer|min:1|max:100',
            'lang' => 'required|string|in:'.implode(',', $this->configService->arrGetLangs()),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $preparedCart = $this->productDataService->prepareCart(
            $validated['cart'],
            $validated['lang'],
        );
        $total = array_sum(array_column($preparedCart, 'subtotal'));

        return response()->json([
            'cart' => $preparedCart,
            'total' => $total,
            'total_description' => $this->priceHelperService->getPriceDescriptionWrap(
                $total,
            ),
        ]);
    }
}
