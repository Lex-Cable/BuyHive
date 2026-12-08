<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_category_index_lists_only_active_categories_with_public_listing_counts(): void
    {
        [$category, $subcategory, $location] = $this->catalogFixtures();
        $this->createPublicProduct($category, $subcategory, $location);
        Category::create(['name' => 'Hidden Category', 'slug' => 'hidden-category', 'is_active' => false]);

        $this->get('/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Categories')
                ->has('categories', 1)
                ->where('categories.0.name', 'Electronics')
                ->where('categories.0.products_count', 1)
                ->where('categories.0.subcategories.0.products_count', 1)
            )
            ->assertDontSee('Hidden Category');
    }

    public function test_category_detail_filters_subcategories_and_excludes_unapproved_products(): void
    {
        [$category, $subcategory, $location] = $this->catalogFixtures();
        $this->createPublicProduct($category, $subcategory, $location);

        $sellerUser = User::factory()->seller()->create();
        $seller = SellerProfile::create([
            'user_id' => $sellerUser->id, 'seller_type' => 'individual',
            'business_name' => 'Private Seller Identity', 'town' => 'Nairobi',
            'verification_status' => 'pending_verification',
        ]);
        Product::create([
            'seller_profile_id' => $seller->id, 'category_id' => $category->id,
            'subcategory_id' => $subcategory->id, 'location_id' => $location->id,
            'sku' => 'BH-CAT-HIDDEN', 'name' => 'Unapproved Product',
            'slug' => 'unapproved-product', 'description' => 'Must never be displayed.',
            'price' => 1200, 'town' => 'Nairobi',
            'stage_one_status' => 'approved', 'is_published' => true,
        ]);

        $this->get('/categories/electronics?subcategory=smartphones')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/CategoryShow')
                ->where('category.slug', 'electronics')
                ->where('selectedSubcategory', 'smartphones')
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Inspected Smartphone')
            )
            ->assertDontSee('Unapproved Product')
            ->assertDontSee('Private Seller Identity');
    }

    public function test_inactive_or_unknown_category_returns_not_found(): void
    {
        Category::create(['name' => 'Hidden Category', 'slug' => 'hidden-category', 'is_active' => false]);
        $this->get('/categories/hidden-category')->assertNotFound();
        $this->get('/categories/does-not-exist')->assertNotFound();
    }


    public function test_product_detail_exposes_only_publicly_listable_product_data(): void
    {
        [$category, $subcategory, $location] = $this->catalogFixtures();
        $product = $this->createPublicProduct($category, $subcategory, $location);

        $this->get('/products/' . $product->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/ProductDetail')
                ->where('product.id', (string) $product->id)
                ->where('product.name', 'Inspected Smartphone')
                ->where('product.category.slug', 'electronics')
                ->where('product.inspection_badge', 'BuyHive Inspected Product')
                ->missing('product.seller_profile_id')
                ->missing('product.seller_name')
            );
    }

    public function test_product_detail_hides_unapproved_seller_listings(): void
    {
        [$category, $subcategory, $location] = $this->catalogFixtures();
        $sellerUser = User::factory()->seller()->create();
        $seller = SellerProfile::create([
            'user_id' => $sellerUser->id, 'seller_type' => 'individual',
            'business_name' => 'Private Seller Identity', 'town' => 'Nairobi',
            'verification_status' => 'pending_verification',
        ]);
        $product = Product::create([
            'seller_profile_id' => $seller->id, 'category_id' => $category->id,
            'subcategory_id' => $subcategory->id, 'location_id' => $location->id,
            'sku' => 'BH-DETAIL-HIDDEN', 'name' => 'Hidden Direct Listing',
            'slug' => 'hidden-direct-listing', 'description' => 'Must not be accessible.',
            'price' => 1200, 'town' => 'Nairobi',
            'stage_one_status' => 'approved', 'is_published' => true,
        ]);

        $this->get('/products/' . $product->id)->assertNotFound();
        $this->get('/products/' . $product->slug)->assertNotFound();
    }

    private function catalogFixtures(): array
    {
        $category = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'is_active' => true, 'sort_order' => 1]);
        $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Smartphones', 'slug' => 'smartphones']);
        $location = Location::create([
            'county_code' => 47, 'county_name' => 'Nairobi', 'slug' => 'nairobi',
            'region' => 'Nairobi', 'major_towns' => ['Westlands'],
        ]);
        return [$category, $subcategory, $location];
    }

    private function createPublicProduct(Category $category, Subcategory $subcategory, Location $location): Product
    {
        $sellerUser = User::factory()->seller()->create();
        $seller = SellerProfile::create([
            'user_id' => $sellerUser->id, 'seller_type' => 'individual',
            'business_name' => 'Verified Test Seller', 'town' => 'Nairobi',
            'verification_status' => 'approved',
        ]);
        return Product::create([
            'seller_profile_id' => $seller->id, 'category_id' => $category->id,
            'subcategory_id' => $subcategory->id, 'location_id' => $location->id,
            'sku' => 'BH-CAT-PUBLIC', 'name' => 'Inspected Smartphone',
            'slug' => 'inspected-smartphone', 'description' => 'A public inspected test product.',
            'price' => 25000, 'town' => 'Westlands',
            'stage_one_status' => 'approved', 'is_published' => true,
        ]);
    }
}
