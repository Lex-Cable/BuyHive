<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MarketplaceController extends Controller
{
    public function landing(): Response
    {
        $products = Product::query()
            ->publiclyListable()
            ->with(['category', 'location', 'images'])
            ->latest()
            ->get()
            ->map(fn (Product $p) => $this->toCustomerSafeProduct($p));

        return Inertia::render('Landing', [
            'featuredProducts' => $products->where('is_featured', true)->values(),
            'bestSelling' => $products->sortByDesc('sales_count')->take(8)->values(),
            'deals' => $products->filter(fn ($p) => $p['original_price'] && $p['original_price'] > $p['price'])->values(),
            'occasions' => \Illuminate\Support\Facades\DB::table('occasions')->where('is_active', true)->get(),
            'counties' => Location::orderBy('county_code')->take(10)->get(),
            'trending' => $products->sortByDesc(fn ($p) => $p['views_count'] + ($p['sales_count'] * 4))->take(8)->values(),
            'newArrivals' => $products->sortByDesc('created_at')->take(8)->values(),
            'categories' => Category::with('subcategories')->orderBy('sort_order')->get(),
            'stats' => [
                'inspected_listings' => Product::publiclyListable()->count(),
                'categories_count' => Category::where('is_active', true)->count(),
                'counties_count' => Location::count(),
            ],
        ]);
    }

    public function categories(): Response
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->with(['subcategories' => fn ($query) => $query->withCount([
                'products' => fn ($products) => $products->publiclyListable(),
            ])])
            ->withCount(['products' => fn ($query) => $query->publiclyListable()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Customer/Categories', [
            'categories' => $categories,
        ]);
    }

    public function categoryShow(Request $request, string $category): Response
    {
        $categoryRecord = Category::query()
            ->where('is_active', true)
            ->where('slug', $category)
            ->with(['subcategories' => fn ($query) => $query->withCount([
                'products' => fn ($products) => $products->publiclyListable(),
            ])])
            ->withCount(['products' => fn ($query) => $query->publiclyListable()])
            ->firstOrFail();

        $selectedSubcategory = $request->query('subcategory');
        $products = Product::query()
            ->publiclyListable()
            ->where('category_id', $categoryRecord->id)
            ->when($selectedSubcategory, function ($query, $slug) use ($categoryRecord) {
                $query->whereHas('subcategory', fn ($subcategory) => $subcategory
                    ->where('category_id', $categoryRecord->id)
                    ->where('slug', $slug));
            })
            ->with(['location', 'images'])
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $product) => $this->toCustomerSafeProduct($product));

        return Inertia::render('Customer/CategoryShow', [
            'category' => $categoryRecord,
            'products' => $products,
            'selectedSubcategory' => $selectedSubcategory,
        ]);
    }


    public function showProduct(string $product): Response
    {
        $listing = Product::query()
            ->publiclyListable()
            ->with(['category', 'subcategory', 'location', 'images', 'variations', 'inventories', 'reviews'])
            ->where(function ($query) use ($product) {
                if (ctype_digit($product)) {
                    $query->where('id', (int) $product)->orWhere('slug', $product);
                } else {
                    $query->where('slug', $product);
                }
            })
            ->firstOrFail();

        $stockForVariation = fn (?int $variationId): int => max(
            0,
            (int) $listing->inventories
                ->where('product_variation_id', $variationId)
                ->sum('available_quantity')
        );

        return Inertia::render('Customer/ProductDetail', [
            'product' => [
                'id' => (string) $listing->id,
                'sku' => $listing->sku,
                'name' => $listing->name,
                'slug' => $listing->slug,
                'brand' => $listing->brand,
                'description' => $listing->description,
                'specifications' => $listing->specifications ?? [],
                'condition' => $listing->condition,
                'price' => (float) $listing->price,
                'original_price' => $listing->original_price !== null ? (float) $listing->original_price : null,
                'town' => $listing->town,
                'county_name' => $listing->location?->county_name,
                'delivery_available' => (bool) $listing->delivery_available,
                'collection_available' => (bool) $listing->collection_available,
                'warranty_info' => $listing->warranty_info,
                'inspection_badge' => 'BuyHive Inspected Product',
                'seller_label' => 'BuyHive Verified Seller',
                'category' => $listing->category?->only(['name', 'slug']),
                'subcategory' => $listing->subcategory?->only(['name', 'slug']),
                'images' => $listing->images->map(fn ($image) => str_starts_with($image->storage_path, 'http')
                    ? $image->storage_path
                    : Storage::url($image->storage_path))->values(),
                'stock' => $stockForVariation(null),
                'variations' => $listing->variations->map(fn ($variation) => [
                    'id' => (string) $variation->id,
                    'label' => $variation->label,
                    'size' => $variation->size,
                    'colour' => $variation->colour,
                    'model' => $variation->model,
                    'price_delta' => (float) $variation->price_delta,
                    'stock' => $stockForVariation((int) $variation->id),
                ])->values(),
                'rating_average' => (float) ($listing->reviews->avg('rating') ?? 0),
                'rating_count' => $listing->reviews->count(),
            ],
        ]);
    }

    public function dashboard(Request $request): Response
    {
        $products = Product::query()
            ->publiclyListable()
            ->with(['category', 'location', 'images'])
            ->get()
            ->map(fn (Product $p) => $this->toCustomerSafeProduct($p));

        return Inertia::render('Customer/Dashboard', [
            'categories' => Category::with('subcategories')->orderBy('sort_order')->get(),
            'occasions' => \Illuminate\Support\Facades\DB::table('occasions')->where('is_active', true)->get(),
            'counties' => Location::orderBy('county_code')->take(10)->get(),
            'deals' => $products->filter(fn ($p) => $p['original_price'] && $p['original_price'] > $p['price'])->values(),
            'trending' => $products->sortByDesc(fn ($p) => $p['views_count'] + ($p['sales_count'] * 4))->values(),
            'newArrivals' => $products->sortByDesc('created_at')->values(),
        ]);
    }

    /**
     * Strict Seller Identity Privacy projection:
     * Exposes public manufacturer brand and county fulfilment hub ONLY — never seller name, phone, email, or home address.
     */
    protected function toCustomerSafeProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'slug' => $product->slug,
            'brand' => $product->brand,
            'price' => (float) $product->price,
            'original_price' => $product->original_price ? (float) $product->original_price : null,
            'condition' => $product->condition,
            'county_name' => $product->location?->county_name,
            'town' => $product->town,
            'inspection_badge' => 'BuyHive Inspected Product',
            'seller_label' => 'BuyHive Verified Seller',
            'is_featured' => $product->is_featured,
            'views_count' => $product->views_count,
            'sales_count' => $product->sales_count,
            'created_at' => $product->created_at?->toDateString(),
            'images' => $product->images->pluck('storage_path')->all(),
        ];
    }
}
