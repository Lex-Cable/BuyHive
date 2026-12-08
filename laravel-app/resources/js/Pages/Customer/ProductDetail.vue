<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface ProductVariation {
  id: string;
  label: string;
  size?: string | null;
  colour?: string | null;
  model?: string | null;
  price_delta: number;
  stock: number;
}

interface ProductDetail {
  id: string;
  sku: string;
  name: string;
  slug: string;
  brand?: string | null;
  description: string;
  specifications: Record<string, string | number>;
  condition: string;
  price: number;
  original_price?: number | null;
  town: string;
  county_name?: string | null;
  delivery_available: boolean;
  collection_available: boolean;
  warranty_info?: string | null;
  inspection_badge: string;
  seller_label: string;
  category?: { name: string; slug: string } | null;
  subcategory?: { name: string; slug: string } | null;
  images: string[];
  stock: number;
  variations: ProductVariation[];
  rating_average: number;
  rating_count: number;
}

const props = defineProps<{ product: ProductDetail }>();
const selectedImage = ref(0);
const selectedVariationId = ref(props.product.variations[0]?.id ?? '');
const quantity = ref(1);
const addingToCart = ref(false);
const cartMessage = ref('');
const cartError = ref('');
let csrfToken = '';
const selectedVariation = computed(() =>
  props.product.variations.find((variation) => variation.id === selectedVariationId.value) ?? null
);
const availableStock = computed(() => selectedVariation.value?.stock ?? props.product.stock);
const displayedPrice = computed(() => props.product.price + (selectedVariation.value?.price_delta ?? 0));
const imageList = computed(() => props.product.images ?? []);


async function addToCart() {
  addingToCart.value = true;
  cartMessage.value = '';
  cartError.value = '';
  try {
    if (!csrfToken) {
      const csrfResponse = await fetch('/api/storefront/csrf', { credentials: 'same-origin' });
      if (!csrfResponse.ok) throw new Error('Please sign in before adding items to your cart.');
      const csrfData = await csrfResponse.json();
      csrfToken = csrfData.csrf_token;
    }
    const response = await fetch('/api/storefront/cart/items', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        product_id: Number(props.product.id),
        variation_id: selectedVariationId.value ? Number(selectedVariationId.value) : null,
        quantity: quantity.value,
      }),
    });
    const data = await response.json().catch(() => ({}));
    if (response.status === 401) throw new Error('Please sign in to add this item to your cart.');
    if (!response.ok) {
      const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
      throw new Error(String(firstError || data.message || 'Unable to add this item right now.'));
    }
    cartMessage.value = 'Added to your cart.';
  } catch (error) {
    cartError.value = error instanceof Error ? error.message : 'Unable to add this item right now.';
  } finally {
    addingToCart.value = false;
  }
}

watch(() => props.product.id, () => {
  selectedImage.value = 0;
  selectedVariationId.value = props.product.variations[0]?.id ?? '';
  quantity.value = 1;
});
</script>

<template>
  <Head :title="product.name + ' — BuyHive'" />
  <main class="min-h-screen bg-[#FAF9F6] px-4 py-8 text-[#141619] sm:px-6">
    <div class="mx-auto max-w-[1180px]">
      <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-stone-500" aria-label="Breadcrumb">
        <Link href="/shop" class="font-semibold text-amber-800 hover:underline">Shop</Link>
        <span>/</span>
        <Link v-if="product.category" :href="'/categories/' + product.category.slug" class="hover:text-amber-800">
          {{ product.category.name }}
        </Link>
        <span v-if="product.subcategory">/</span>
        <span v-if="product.subcategory">{{ product.subcategory.name }}</span>
      </nav>

      <section class="grid items-start gap-8 lg:grid-cols-2">
        <div class="space-y-3">
          <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-white">
            <img v-if="imageList[selectedImage]" :src="imageList[selectedImage]" :alt="product.name" class="h-full w-full object-contain" />
            <span v-else class="text-sm text-stone-400">Product image coming soon</span>
          </div>
          <div v-if="imageList.length > 1" class="flex flex-wrap gap-3">
            <button v-for="(image, index) in imageList" :key="image + index" type="button"
              class="h-20 w-24 overflow-hidden rounded-lg border bg-white"
              :class="selectedImage === index ? 'border-amber-800 ring-1 ring-amber-800' : 'border-stone-200'"
              :aria-label="'View product image ' + (index + 1)" @click="selectedImage = index">
              <img :src="image" :alt="product.name + ' view ' + (index + 1)" class="h-full w-full object-cover" />
            </button>
          </div>
        </div>

        <div class="space-y-6 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">{{ product.inspection_badge }}</p>
            <p class="mt-2 text-xs text-stone-500">{{ product.brand || 'BuyHive marketplace' }} · SKU {{ product.sku }} · {{ product.condition }}</p>
            <h1 class="mt-3 text-2xl font-bold sm:text-3xl">{{ product.name }}</h1>
            <p class="mt-2 text-xs font-semibold text-stone-500">{{ product.seller_label }}</p>
            <p v-if="product.rating_count" class="mt-2 text-sm text-amber-700">
              ★ {{ product.rating_average.toFixed(1) }} · {{ product.rating_count }} verified reviews
            </p>
          </div>

          <div class="flex flex-wrap items-baseline gap-3 border-y border-stone-100 py-5">
            <span class="font-mono text-3xl font-bold">KSh {{ Math.round(displayedPrice).toLocaleString() }}</span>
            <span v-if="product.original_price && product.original_price > product.price" class="text-sm text-stone-400 line-through">
              KSh {{ Math.round(product.original_price).toLocaleString() }}
            </span>
          </div>

          <p class="whitespace-pre-line text-sm leading-7 text-stone-600">{{ product.description }}</p>

          <div v-if="product.variations.length" class="space-y-2">
            <label for="product-variation" class="block text-sm font-semibold">Available options</label>
            <select id="product-variation" v-model="selectedVariationId" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-3 text-sm">
              <option v-for="variation in product.variations" :key="variation.id" :value="variation.id">
                {{ variation.label }}{{ variation.price_delta ? ' (' + (variation.price_delta > 0 ? '+' : '') + 'KSh ' + variation.price_delta.toLocaleString() + ')' : '' }}
              </option>
            </select>
          </div>

          <div class="grid gap-3 rounded-xl bg-[#FAF9F6] p-4 text-sm sm:grid-cols-2">
            <div>
              <p class="font-semibold">Fulfilment location</p>
              <p class="mt-1 text-stone-600">{{ [product.town, product.county_name].filter(Boolean).join(', ') }}</p>
            </div>
            <div>
              <p class="font-semibold">Fulfilment options</p>
              <p class="mt-1 text-stone-600">
                {{ [product.delivery_available ? 'Doorstep delivery' : '', product.collection_available ? 'Hub collection' : ''].filter(Boolean).join(' · ') || 'Contact support for options' }}
              </p>
            </div>
          </div>

          <p v-if="cartMessage" role="status" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ cartMessage }} <Link href="/cart" class="font-semibold underline">View cart</Link></p>
          <p v-if="cartError" role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ cartError }} <Link href="/login" class="font-semibold underline">Sign in</Link></p>
          <div class="flex items-center justify-between text-sm">
            <span class="font-semibold">Availability</span>
            <span :class="availableStock > 0 ? 'text-emerald-700' : 'text-red-600'">
              {{ availableStock > 0 ? availableStock + ' units available' : 'Currently out of stock' }}
            </span>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm font-medium" for="product-quantity">Quantity</label>
            <input id="product-quantity" v-model.number="quantity" type="number" min="1" :max="Math.max(availableStock, 1)"
              :disabled="availableStock < 1" class="w-24 rounded-lg border border-stone-300 px-3 py-2 text-sm" />
          </div>
          <button type="button" :disabled="availableStock < 1 || addingToCart || quantity < 1 || quantity > availableStock" @click="addToCart"
            class="w-full rounded-lg bg-amber-800 px-5 py-3 text-sm font-semibold text-white hover:bg-amber-900 disabled:cursor-not-allowed disabled:bg-stone-300">
            {{ addingToCart ? 'Adding…' : 'Add to cart' }}
          </button>
          <p class="rounded-lg border border-emerald-100 bg-emerald-50 p-3 text-xs leading-5 text-emerald-800">
            BuyHive listings shown here have passed pre-listing inspection and belong to approved sellers. Seller contact and identity details remain private.
          </p>
          <p v-if="product.warranty_info" class="text-sm text-stone-600">Warranty: <strong class="text-[#141619]">{{ product.warranty_info }}</strong></p>
          <Link href="/support" class="inline-flex text-sm font-semibold text-amber-800 hover:underline">Need help with this product?</Link>
        </div>
      </section>

      <section class="mt-8 rounded-2xl border border-stone-200 bg-white p-6">
        <h2 class="text-lg font-bold">Product specifications</h2>
        <dl v-if="Object.keys(product.specifications || {}).length" class="mt-4 divide-y divide-stone-100">
          <div v-for="(value, key) in product.specifications" :key="key" class="flex flex-wrap justify-between gap-3 py-3 text-sm">
            <dt class="text-stone-500">{{ key }}</dt>
            <dd class="font-medium">{{ value }}</dd>
          </div>
        </dl>
        <p v-else class="mt-3 text-sm text-stone-500">No additional specifications have been provided for this listing.</p>
      </section>
    </div>
  </main>
</template>
