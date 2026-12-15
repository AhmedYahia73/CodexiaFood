<?php

namespace App\Http\Controllers\api\user;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessSetupResource;
use App\Models\Addon;
use App\Models\Banner;
use App\Models\BusinessSetup;
use App\Models\Category;
use App\Models\Product;
use App\Services\PriceCalculatorService;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserHomeController extends Controller
{
    public function __construct(
        protected PriceCalculatorService $priceCalculator,
        protected QrCodeService $qrCodeService
    ) {}

    private function getLocale(Request $request): string
    {
        $lang = $request->query('lang')
            ?? $request->header('Accept-Language')
            ?? $request->header('lang')
            ?? app()->getLocale();

        return str_starts_with(strtolower((string) $lang), 'en') ? 'en' : 'ar';
    }

    private function getLocalized(mixed $value, string $locale): ?string
    {
        if (is_array($value)) {
            return $value[$locale] ?? $value['ar'] ?? $value['en'] ?? null;
        }

        return is_string($value) ? $value : null;
    }

    private function formatImageUrl(?string $image): ?string
    {
        if (! $image) {
            return null;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        return url('storage/'.ltrim($image, '/'));
    }

    /**
     * Get parent categories (where category_id is null).
     */
    public function parentCategories(Request $request): JsonResponse
    {
        $validated = $request->validate([
            /**
             * Search keyword to filter parent categories by name or description.
             *
             * @var string|null
             *
             * @example "burger"
             */
            'search' => 'sometimes|nullable|string|max:255',
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $locale = $this->getLocale($request);

        $query = Category::whereNull('category_id')
            ->where('status', true);

        if (! empty($validated['search'])) {
            $search = trim((string) $validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name->ar', 'like', "%{$search}%")
                    ->orWhere('name->en', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description->ar', 'like', "%{$search}%")
                    ->orWhere('description->en', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->latest()
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $this->getLocalized($category->name, $locale),
                'description' => $this->getLocalized($category->description, $locale),
                'image' => $this->formatImageUrl($category->image),
                'status' => (bool) $category->status,
                'type' => $category->type,
            ]);

        return response()->json([
            'status' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Get sub categories (where category_id is not null), optional filter by category_id.
     */
    public function subCategories(Request $request): JsonResponse
    {
        $validated = $request->validate([
            /**
             * Category ID to filter sub categories.
             *
             * @var int|null
             *
             * @example 1
             */
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            /**
             * Search keyword to filter sub categories by name or description.
             *
             * @var string|null
             *
             * @example "burger"
             */
            'search' => 'sometimes|nullable|string|max:255',
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $locale = $this->getLocale($request);

        $query = Category::whereNotNull('category_id')->where('status', true);

        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (! empty($validated['search'])) {
            $search = trim((string) $validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name->ar', 'like', "%{$search}%")
                    ->orWhere('name->en', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description->ar', 'like', "%{$search}%")
                    ->orWhere('description->en', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->latest()
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'category_id' => $category->category_id,
                'name' => $this->getLocalized($category->name, $locale),
                'description' => $this->getLocalized($category->description, $locale),
                'image' => $this->formatImageUrl($category->image),
                'status' => (bool) $category->status,
                'type' => $category->type,
            ]);

        return response()->json([
            'status' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Get products filterable by category_id or sub_category_id.
     */
    public function products(Request $request): JsonResponse
    {
        $validated = $request->validate([
            /**
             * Category ID to filter products.
             *
             * @var int|null
             *
             * @example 1
             */
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            /**
             * Sub category ID to filter products.
             *
             * @var int|null
             *
             * @example 2
             */
            'sub_category_id' => 'sometimes|nullable|integer|exists:categories,id',
            /**
             * Search keyword to filter products by name or description.
             *
             * @var string|null
             *
             * @example "burger"
             */
            'search' => 'sometimes|nullable|string|max:255',
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $locale = $this->getLocale($request);

        $query = Product::with(['discount', 'tax'])->latest();

        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (! empty($validated['sub_category_id'])) {
            $query->where('sub_category_id', $validated['sub_category_id']);
        }

        if (! empty($validated['search'])) {
            $search = trim((string) $validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name->ar', 'like', "%{$search}%")
                    ->orWhere('name->en', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('description->ar', 'like', "%{$search}%")
                    ->orWhere('description->en', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query->get()->map(function (Product $product) use ($locale) {
            $pricing = $this->priceCalculator->calculateProduct($product);

            return [
                'id' => $product->id,
                'name' => $this->getLocalized($product->name, $locale),
                'description' => $this->getLocalized($product->description, $locale),
                'image' => $this->formatImageUrl($product->image),
                'category_id' => $product->category_id,
                'sub_category_id' => $product->sub_category_id,
                'price' => $pricing['price'],
                'discount_val' => $pricing['discount_val'],
                'tax_val' => $pricing['tax_val'],
                'final_price' => $pricing['final_price'],
                'discount' => $product->discount ? [
                    'id' => $product->discount->id,
                    'name' => $this->getLocalized($product->discount->name, $locale),
                    'type' => $product->discount->type,
                    'amount' => (float) $product->discount->amount,
                ] : null,
                'tax' => $product->tax ? [
                    'id' => $product->tax->id,
                    'name' => $this->getLocalized($product->tax->name, $locale),
                    'type' => $product->tax->type,
                    'amount' => (float) $product->tax->amount,
                ] : null,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $products,
        ]);
    }

    /**
     * Get product details with variations and options with their calculated prices.
     */
    public function productDetails(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $locale = $this->getLocale($request);

        $product->load(['discount', 'tax', 'variations.options']);

        $productPricing = $this->priceCalculator->calculateProduct($product);

        $variations = $product->variations->map(function ($variation) use ($product, $locale) {
            $options = $variation->options->map(function ($option) use ($product, $locale) {
                $optionPricing = $this->priceCalculator->calculateOption(
                    $option,
                    $product->discount,
                    $product->tax
                );

                return [
                    'id' => $option->id,
                    'name' => $this->getLocalized($option->name, $locale),
                    'price' => $optionPricing['price'],
                    'discount_val' => $optionPricing['discount_val'],
                    'tax_val' => $optionPricing['tax_val'],
                    'final_price' => $optionPricing['final_price'],
                    'status' => (bool) $option->status,
                ];
            });

            return [
                'id' => $variation->id,
                'name' => $this->getLocalized($variation->name, $locale),
                'status' => (bool) $variation->status,
                'required' => (bool) $variation->required,
                'options' => $options,
            ];
        });

        $data = [
            'id' => $product->id,
            'name' => $this->getLocalized($product->name, $locale),
            'description' => $this->getLocalized($product->description, $locale),
            'image' => $this->formatImageUrl($product->image),
            'category_id' => $product->category_id,
            'sub_category_id' => $product->sub_category_id,
            'price' => $productPricing['price'],
            'discount_val' => $productPricing['discount_val'],
            'tax_val' => $productPricing['tax_val'],
            'final_price' => $productPricing['final_price'],
            'variations' => $variations,
        ];

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get all addons with discount_val, tax_val, final_price.
     */
    public function addons(Request $request): JsonResponse
    {
        $validated = $request->validate([
            /**
             * Search keyword to filter addons by name.
             *
             * @var string|null
             *
             * @example "sauce"
             */
            'search' => 'sometimes|nullable|string|max:255',
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $locale = $this->getLocale($request);

        $query = Addon::with(['discount', 'tax']);

        if (! empty($validated['search'])) {
            $search = trim((string) $validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name->ar', 'like', "%{$search}%")
                    ->orWhere('name->en', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $addons = $query->get()
            ->map(function (Addon $addon) use ($locale) {
                $pricing = $this->priceCalculator->calculateAddon($addon);

                return [
                    'id' => $addon->id,
                    'name' => $this->getLocalized($addon->name, $locale),
                    'image' => $this->formatImageUrl($addon->image),
                    'price' => $pricing['price'],
                    'discount_val' => $pricing['discount_val'],
                    'tax_val' => $pricing['tax_val'],
                    'final_price' => $pricing['final_price'],
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $addons,
        ]);
    }

    /**
     * Get business setup details.
     */
    public function businessSetup(Request $request): JsonResponse
    {
        $request->validate([
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $businessSetup = BusinessSetup::first();

        return response()->json([
            'status' => true,
            'data' => $businessSetup ? new BusinessSetupResource($businessSetup) : null,
        ]);
    }

    /**
     * Get menu images.
     */
    public function menu(Request $request): JsonResponse
    {
        $request->validate([
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $businessSetup = BusinessSetup::first();

        $menuUrls = [];
        if ($businessSetup && is_array($businessSetup->menu)) {
            foreach ($businessSetup->menu as $item) {
                if (! is_string($item) || trim($item) === '') {
                    continue;
                }
                $menuUrls[] = $this->formatImageUrl($item);
            }
        }

        return response()->json([
            'status' => true,
            'data' => $menuUrls,
        ]);
    }

    /**
     * Get PDF menu link for public users.
     */
    public function pdfMenu(Request $request): JsonResponse
    {
        $request->validate([
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $businessSetup = BusinessSetup::first();

        return response()->json([
            'status' => true,
            'data' => [
                'pdf_menu' => $this->formatImageUrl($businessSetup?->pdf_menu),
            ],
        ]);
    }

    /**
     * Get QR code as base64 data URI for the public menu URL.
     */
    public function menuQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            /**
             * QR code size in pixels.
             *
             * @var int|null
             *
             * @example 250
             */
            'size' => 'sometimes|nullable|integer|min:100|max:1000',
        ]);

        $businessSetup = BusinessSetup::first();
        $baseUrl = rtrim((string) ($businessSetup?->table_order_url ?? ''), '/');
        $targetUrl = $baseUrl !== '' ? "{$baseUrl}/menu" : url('/menu');
        $size = (int) ($validated['size'] ?? 250);
        $qrBase64 = $this->qrCodeService->generateUrlQrBase64($targetUrl, $size);

        return response()->json([
            'status' => true,
            'data' => [
                'url' => $targetUrl,
                'qr_base64' => $qrBase64,
            ],
        ]);
    }

    /**
     * Get all banners for public users.
     */
    public function banners(Request $request): JsonResponse
    {
        $request->validate([
            /**
             * Response language ('ar' or 'en').
             *
             * @var string|null
             *
             * @example "ar"
             */
            'lang' => 'sometimes|nullable|string|in:ar,en',
        ]);

        $banners = Banner::latest('id')
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => $banner->id,
                'image' => $this->formatImageUrl($banner->image),
                'created_at' => $banner->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'status' => true,
            'data' => $banners,
        ]);
    }
}
