<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

interface CartItem {
  id: string;
  productId: string;
  variationId: string | null;
  quantity: number;
  product: { name: string; price: number; image: string | null } | null;
  variation: string | null;
}

const items = ref<CartItem[]>([]);
const loading = ref(true);
const busyId = ref<string | null>(null);
const error = ref('');
const csrfToken = ref('');

const subtotal = computed(() => items.value.reduce((sum, item) =>
  sum + (item.product ? item.product.price * item.quantity : 0), 0));
const unavailableCount = computed(() => items.value.filter((item) => !item.product).length);

async function request(path: string, method = 'GET', body?: Record<string, unknown>) {
  if (!csrfToken.value) {
    const csrf = await fetch('/api/storefront/csrf', { credentials: 'same-origin' });
    const data = await csrf.json();
    csrfToken.value = data.csrf_token;
  }
  const response = await fetch(path, {
    method,
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken.value,
      'X-Requested-With': 'XMLHttpRequest',
    },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(String(firstError || data.message || 'We could not update your cart. Please try again.'));
  }
  return data;
}

async function loadCart() {
  loading.value = true;
  error.value = '';
  try {
    const data = await request('/api/storefront/cart');
    items.value = data.items ?? [];
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load your cart.';
  } finally {
    loading.value = false;
  }
}

async function updateQuantity(item: CartItem, quantity: number) {
  if (quantity < 1 || quantity > 50) return;
  busyId.value = item.id;
  error.value = '';
  try {
    const data = await request('/api/storefront/cart/items/' + item.id, 'PATCH', { quantity });
    items.value = data.items ?? [];
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to update quantity.';
  } finally {
    busyId.value = null;
  }
}

async function removeItem(item: CartItem) {
  busyId.value = item.id;
  error.value = '';
  try {
    const data = await request('/api/storefront/cart/items/' + item.id, 'DELETE');
    items.value = data.items ?? [];
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to remove this item.';
  } finally {
    busyId.value = null;
  }
}

onMounted(loadCart);
</script>

<template>
  <Head title="Your Cart — BuyHive" />
  <main class="min-h-screen bg-[#FAF9F6] px-4 py-10 text-[#141619] sm:px-6">
    <div class="mx-auto max-w-5xl">
      <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">BuyHive checkout</p>
          <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Your shopping cart</h1>
          <p class="mt-2 text-sm text-stone-600">Review your inspected items before continuing.</p>
        </div>
        <Link href="/shop" class="text-sm font-semibold text-amber-800 hover:underline">← Continue shopping</Link>
      </div>

      <p v-if="error" role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ error }}</p>

      <div v-if="loading" class="rounded-2xl border border-stone-200 bg-white p-10 text-center text-sm text-stone-500">
        Loading your cart…
      </div>

      <div v-else-if="!items.length" class="rounded-2xl border border-stone-200 bg-white p-12 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-2xl">🛒</div>
        <h2 class="mt-4 text-xl font-bold">Your cart is waiting</h2>
        <p class="mt-2 text-sm text-stone-600">Explore approved, inspected listings and add something you love.</p>
        <Link href="/shop" class="mt-6 inline-flex rounded-lg bg-amber-800 px-6 py-3 text-sm font-semibold text-white hover:bg-amber-900">Explore the shop</Link>
      </div>

      <div v-else class="grid items-start gap-6 lg:grid-cols-[1fr_320px]">
        <section class="space-y-3">
          <article v-for="item in items" :key="item.id" class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-center">
            <div class="h-24 w-28 shrink-0 overflow-hidden rounded-xl bg-stone-100">
              <img v-if="item.product?.image" :src="item.product.image" :alt="item.product.name" class="h-full w-full object-cover" />
              <div v-else class="flex h-full items-center justify-center text-xs text-stone-400">Unavailable</div>
            </div>
            <div class="min-w-0 flex-1">
              <h2 class="font-semibold">{{ item.product?.name || 'This listing is no longer available' }}</h2>
              <p v-if="item.variation" class="mt-1 text-xs text-stone-500">{{ item.variation }}</p>
              <p v-if="item.product" class="mt-2 font-mono text-sm font-bold">KSh {{ Math.round(item.product.price).toLocaleString() }}</p>
              <p v-else class="mt-2 text-xs text-red-600">Remove this item to continue checkout.</p>
            </div>
            <div class="flex items-center gap-3">
              <label class="sr-only" :for="'qty-' + item.id">Quantity</label>
              <input :id="'qty-' + item.id" type="number" min="1" max="50" :value="item.quantity"
                :disabled="!item.product || busyId === item.id"
                class="w-20 rounded-lg border border-stone-300 px-3 py-2 text-sm"
                @change="updateQuantity(item, Number(($event.target as HTMLInputElement).value))" />
              <button type="button" :disabled="busyId === item.id" class="text-sm font-semibold text-red-600 hover:underline disabled:opacity-50" @click="removeItem(item)">
                Remove
              </button>
            </div>
            <p v-if="item.product" class="min-w-24 text-right font-mono text-sm font-bold">
              KSh {{ Math.round(item.product.price * item.quantity).toLocaleString() }}
            </p>
          </article>
        </section>

        <aside class="rounded-2xl border border-stone-200 bg-white p-5">
          <h2 class="text-lg font-bold">Order summary</h2>
          <div class="mt-5 flex justify-between text-sm">
            <span class="text-stone-600">Subtotal</span>
            <strong class="font-mono">KSh {{ Math.round(subtotal).toLocaleString() }}</strong>
          </div>
          <p class="mt-2 text-xs text-stone-500">Delivery or collection fees and any eligible discounts are calculated at checkout.</p>
          <p v-if="unavailableCount" class="mt-3 text-xs text-red-600">{{ unavailableCount }} unavailable item(s) must be removed before checkout.</p>
          <Link v-if="!unavailableCount" href="/checkout" class="mt-6 flex w-full justify-center rounded-lg bg-amber-800 px-5 py-3 text-sm font-semibold text-white hover:bg-amber-900">
            Continue to checkout
          </Link>
          <button v-else type="button" disabled class="mt-6 w-full rounded-lg bg-stone-200 px-5 py-3 text-sm font-semibold text-stone-500">Remove unavailable items first</button>
          <p class="mt-4 text-center text-xs text-stone-500">Secure session-based checkout · No seller contact details are shared</p>
        </aside>
      </div>
    </div>
  </main>
</template>
