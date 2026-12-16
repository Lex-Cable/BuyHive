<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

interface Address {
  id: number; label: string; location_id: number; county_name: string; town: string;
  street_address: string; is_default: boolean;
}
interface Location {
  id: number; county_name: string; slug: string; major_towns: string[] | null;
  has_collection_hub: boolean; collection_hub_name: string | null;
}
interface CartItem {
  id: string; quantity: number; variation: string | null; variationPriceDelta: number;
  product: { name: string; price: number; image: string | null } | null;
}
interface PlacedOrder {
  id: string; order_number: string; payment_status: string; status: string;
  subtotal: number; coupon_discount: number; delivery_fee: number; total_amount: number;
  fulfilment_method: string; delivery_town: string | null; delivery_street: string | null;
}
interface Payment { id: number; reference: string; status: string; sandbox: boolean; message: string }

const csrfToken = ref('');
const loading = ref(true);
const submitting = ref(false);
const error = ref('');
const successMessage = ref('');
const items = ref<CartItem[]>([]);
const addresses = ref<Address[]>([]);
const locations = ref<Location[]>([]);
const customer = ref({ name: '', email: '', phone: '' });
const fulfilment = ref<'delivery' | 'store_collection'>('delivery');
const selectedAddressId = ref('');
const selectedLocationId = ref('');
const town = ref('');
const street = ref('');
const collectionHub = ref('');
const notes = ref('');
const paymentMethod = ref<'mpesa' | 'card' | 'paypal' | 'bank'>('mpesa');
const couponCode = ref('');
const appliedCoupon = ref('');
const couponDiscount = ref(0);
const couponMessage = ref('');
const placedOrder = ref<PlacedOrder | null>(null);
const payment = ref<Payment | null>(null);
const paymentBusy = ref(false);
const paymentResult = ref('');

const subtotal = computed(() => items.value.reduce((sum, item) =>
  sum + (item.product ? (item.product.price + item.variationPriceDelta) * item.quantity : 0), 0));
const deliveryFee = computed(() => fulfilment.value === 'delivery'
  ? (Number(selectedLocationId.value) === 47 ? 350 : 650) : 0);
const estimatedTotal = computed(() => Math.max(0, subtotal.value - couponDiscount.value + deliveryFee.value));
const collectionHubs = computed(() => locations.value.filter((location) => location.has_collection_hub && location.collection_hub_name));

async function request(path: string, method = 'GET', body?: Record<string, unknown>) {
  if (!csrfToken.value) {
    const csrfResponse = await fetch('/api/storefront/csrf', { credentials: 'same-origin' });
    const csrf = await csrfResponse.json();
    csrfToken.value = csrf.csrf_token;
  }
  const response = await fetch(path, {
    method, credentials: 'same-origin',
    headers: {
      Accept: 'application/json', 'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken.value, 'X-Requested-With': 'XMLHttpRequest',
    },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
    throw new Error(String(firstError || data.message || 'The request could not be completed.'));
  }
  return data;
}

async function loadCheckout() {
  loading.value = true;
  error.value = '';
  try {
    const [cart, addressData, meta, session] = await Promise.all([
      request('/api/storefront/cart'),
      request('/api/storefront/addresses'),
      request('/api/storefront/meta'),
      request('/api/storefront/session'),
    ]);
    items.value = cart.items ?? [];
    addresses.value = addressData.data ?? [];
    locations.value = meta.locations ?? [];
    customer.value = {
      name: session.user?.name ?? '',
      email: session.user?.email ?? '',
      phone: session.user?.phone ?? '',
    };
    const defaultAddress = addresses.value.find((address) => address.is_default) ?? addresses.value[0];
    if (defaultAddress) {
      selectedAddressId.value = String(defaultAddress.id);
      selectedLocationId.value = String(defaultAddress.location_id);
      town.value = defaultAddress.town;
      street.value = defaultAddress.street_address;
    }
    const hub = locations.value.find((location) => location.has_collection_hub);
    collectionHub.value = hub?.collection_hub_name ?? '';
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to load checkout.';
  } finally {
    loading.value = false;
  }
}

function selectAddress() {
  const address = addresses.value.find((entry) => String(entry.id) === selectedAddressId.value);
  if (!address) return;
  selectedLocationId.value = String(address.location_id);
  town.value = address.town;
  street.value = address.street_address;
}

async function saveNewAddress() {
  error.value = '';
  try {
    const result = await request('/api/storefront/addresses', 'POST', {
      label: 'Checkout address', location_id: Number(selectedLocationId.value),
      town: town.value, street_address: street.value, is_default: false,
    });
    addresses.value.unshift(result.data);
    selectedAddressId.value = String(result.data.id);
    successMessage.value = 'Delivery address saved to your account.';
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to save address.';
  }
}

async function applyCoupon() {
  couponMessage.value = '';
  couponDiscount.value = 0;
  appliedCoupon.value = '';
  if (!couponCode.value.trim()) return;
  try {
    const result = await request('/api/storefront/coupons/validate', 'POST', { code: couponCode.value.trim() });
    if (!result.valid) throw new Error(result.message || 'Coupon could not be applied.');
    appliedCoupon.value = result.code;
    couponDiscount.value = Number(result.discount);
    couponMessage.value = result.title ? result.title + ' applied.' : 'Coupon applied.';
  } catch (err) {
    couponMessage.value = err instanceof Error ? err.message : 'Coupon could not be applied.';
  }
}

async function placeOrder() {
  submitting.value = true;
  error.value = '';
  successMessage.value = '';
  try {
    if (fulfilment.value === 'delivery' && (!selectedLocationId.value || !town.trim() || !street.trim())) {
      throw new Error('Choose a delivery county and enter your town and street address.');
    }
    if (fulfilment.value === 'store_collection' && !collectionHub.value) {
      throw new Error('Choose an available collection hub before placing your order.');
    }
    const result = await request('/api/storefront/checkout', 'POST', {
      customer_name: customer.value.name,
      customer_phone: customer.value.phone,
      customer_email: customer.value.email,
      fulfilment_method: fulfilment.value,
      ...(fulfilment.value === 'delivery' ? {
        delivery_location_id: Number(selectedLocationId.value),
        delivery_town: town.value,
        delivery_street: street.value,
      } : { collection_hub_name: collectionHub.value }),
      order_notes: notes.value || null,
      coupon_code: appliedCoupon.value || null,
      payment_method: paymentMethod.value,
    });
    placedOrder.value = result.order;
    payment.value = result.payment;
    items.value = [];
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Unable to place your order.';
  } finally {
    submitting.value = false;
  }
}

async function confirmSandbox(succeeded: boolean) {
  if (!payment.value) return;
  paymentBusy.value = true;
  paymentResult.value = '';
  try {
    const result = await request('/api/storefront/payments/' + payment.value.id + '/sandbox-confirm', 'POST', { succeeded });
    placedOrder.value = result.order;
    payment.value = { ...payment.value!, status: succeeded ? 'verified' : 'failed' };
    paymentResult.value = succeeded
      ? 'Sandbox payment marked successful. Your order is now awaiting seller preparation and the required inspection.'
      : 'Sandbox payment failed. The order was cancelled and reserved stock was released.';
  } catch (err) {
    paymentResult.value = err instanceof Error ? err.message : 'Sandbox confirmation is unavailable.';
  } finally {
    paymentBusy.value = false;
  }
}

onMounted(loadCheckout);
</script>

<template>
  <Head title="Checkout — BuyHive" />
  <main class="min-h-screen bg-[#FAF9F6] px-4 py-10 text-[#141619] sm:px-6">
    <div class="mx-auto max-w-6xl">
      <div class="mb-8">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">BuyHive secure checkout</p>
        <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Complete your order</h1>
        <p class="mt-2 text-sm text-stone-600">Your payment is not considered successful until the payment provider confirms it.</p>
      </div>

      <p v-if="error" role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ error }}</p>
      <p v-if="successMessage" role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ successMessage }}</p>

      <div v-if="loading" class="rounded-2xl border border-stone-200 bg-white p-10 text-center text-sm text-stone-500">Loading checkout…</div>

      <section v-else-if="placedOrder" class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-9">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Order created</p>
        <h2 class="mt-2 text-2xl font-bold">Thank you for shopping with BuyHive</h2>
        <p class="mt-2 text-sm text-stone-600">Order number: <strong>{{ placedOrder.order_number }}</strong></p>
        <div class="mt-6 grid gap-3 rounded-xl bg-stone-50 p-4 sm:grid-cols-2">
          <div><p class="text-xs text-stone-500">Total</p><p class="mt-1 text-xl font-bold">KSh {{ Math.round(placedOrder.total_amount).toLocaleString() }}</p></div>
          <div><p class="text-xs text-stone-500">Payment status</p><p class="mt-1 font-semibold capitalize">{{ placedOrder.payment_status }}</p></div>
        </div>
        <p class="mt-5 text-sm text-stone-700">{{ payment?.message }}</p>
        <div v-if="payment?.sandbox" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
          <p class="font-semibold text-amber-950">Local sandbox payment controls</p>
          <p class="mt-1 text-sm text-amber-900">These buttons simulate a provider response for local testing only. They do not charge M-Pesa or a bank card.</p>
          <div class="mt-4 flex flex-wrap gap-3">
            <button type="button" :disabled="paymentBusy || payment.status !== 'initiated'" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50" @click="confirmSandbox(true)">Simulate successful payment</button>
            <button type="button" :disabled="paymentBusy || payment.status !== 'initiated'" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50" @click="confirmSandbox(false)">Simulate failed payment</button>
          </div>
          <p v-if="paymentResult" role="status" class="mt-3 text-sm">{{ paymentResult }}</p>
        </div>
        <div class="mt-7 flex flex-wrap gap-3">
          <Link href="/orders" class="rounded-lg bg-amber-800 px-5 py-3 text-sm font-semibold text-white">View my orders</Link>
          <Link href="/shop" class="rounded-lg border border-stone-300 px-5 py-3 text-sm font-semibold">Continue shopping</Link>
        </div>
      </section>

      <div v-else-if="!items.length" class="rounded-2xl border border-stone-200 bg-white p-10 text-center">
        <h2 class="text-xl font-bold">Your cart is empty</h2>
        <p class="mt-2 text-sm text-stone-600">Add available products before checking out.</p>
        <Link href="/shop" class="mt-5 inline-flex rounded-lg bg-amber-800 px-5 py-3 text-sm font-semibold text-white">Explore the shop</Link>
      </div>

      <div v-else class="grid items-start gap-6 lg:grid-cols-[1fr_350px]">
        <div class="space-y-6">
          <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-bold">1. Your contact details</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
              <label class="text-sm font-medium">Full name<input v-model="customer.name" readonly class="mt-1 w-full rounded-lg border border-stone-300 bg-stone-50 px-3 py-2.5" /></label>
              <label class="text-sm font-medium">Email<input v-model="customer.email" readonly class="mt-1 w-full rounded-lg border border-stone-300 bg-stone-50 px-3 py-2.5" /></label>
              <label class="text-sm font-medium sm:col-span-2">Phone<input v-model="customer.phone" readonly class="mt-1 w-full rounded-lg border border-stone-300 bg-stone-50 px-3 py-2.5" /></label>
            </div>
            <p class="mt-2 text-xs text-stone-500">To change these details, update your account profile first.</p>
          </section>

          <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-bold">2. Delivery or collection</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
              <button type="button" :aria-pressed="fulfilment === 'delivery'" class="rounded-xl border p-4 text-left" :class="fulfilment === 'delivery' ? 'border-amber-800 bg-amber-50' : 'border-stone-200'" @click="fulfilment = 'delivery'">
                <span class="font-semibold">Home delivery</span><span class="mt-1 block text-xs text-stone-600">Deliver to your chosen address.</span>
              </button>
              <button type="button" :aria-pressed="fulfilment === 'store_collection'" class="rounded-xl border p-4 text-left" :class="fulfilment === 'store_collection' ? 'border-amber-800 bg-amber-50' : 'border-stone-200'" @click="fulfilment = 'store_collection'">
                <span class="font-semibold">Store collection</span><span class="mt-1 block text-xs text-stone-600">Collect after payment and inspection clearance.</span>
              </button>
            </div>

            <div v-if="fulfilment === 'delivery'" class="mt-5 space-y-4">
              <label v-if="addresses.length" class="block text-sm font-medium">Saved delivery address
                <select v-model="selectedAddressId" class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5" @change="selectAddress">
                  <option value="">Enter a new address</option>
                  <option v-for="address in addresses" :key="address.id" :value="String(address.id)">{{ address.label }} — {{ address.town }}, {{ address.county_name }}</option>
                </select>
              </label>
              <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-medium">County / delivery area
                  <select v-model="selectedLocationId" class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5">
                    <option value="">Choose county</option>
                    <option v-for="location in locations" :key="location.id" :value="String(location.id)">{{ location.county_name }}</option>
                  </select>
                </label>
                <label class="text-sm font-medium">Town / estate<input v-model="town" maxlength="100" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2.5" placeholder="e.g. Westlands" /></label>
                <label class="text-sm font-medium sm:col-span-2">Street, building and delivery instructions<input v-model="street" maxlength="255" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2.5" placeholder="Building, street, estate, house number" /></label>
              </div>
              <button v-if="!selectedAddressId" type="button" class="text-sm font-semibold text-amber-800 hover:underline" @click="saveNewAddress">Save this address to my account</button>
              <p class="text-xs text-stone-500">Estimated delivery: KSh {{ deliveryFee.toLocaleString() }}. Final delivery fee is calculated and validated by the server.</p>
            </div>
            <div v-else class="mt-5 rounded-xl bg-stone-50 p-4">
              <label class="block text-sm font-medium">Choose collection hub
                <select v-model="collectionHub" class="mt-1 w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5">
                  <option value="">Choose a collection hub</option>
                  <option v-for="hub in collectionHubs" :key="hub.id" :value="hub.collection_hub_name">{{ hub.collection_hub_name }} — {{ hub.county_name }}</option>
                </select>
              </label>
              <p class="mt-2 text-sm text-stone-600">Collection is available only after payment and the required second-stage item inspection. Your collection code is not exposed before the order is cleared.</p>
            </div>
          </section>

          <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-bold">3. Discount code</h2>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
              <input v-model="couponCode" maxlength="40" class="min-w-0 flex-1 rounded-lg border border-stone-300 px-3 py-2.5" placeholder="Enter coupon code" />
              <button type="button" class="rounded-lg border border-stone-300 px-5 py-2.5 text-sm font-semibold" @click="applyCoupon">Apply coupon</button>
            </div>
            <p v-if="couponMessage" class="mt-2 text-sm" :class="couponDiscount ? 'text-emerald-700' : 'text-red-600'">{{ couponMessage }}</p>
          </section>

          <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-bold">4. Payment method</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
              <label v-for="method in (['mpesa','card','paypal','bank'] as const)" :key="method" class="flex cursor-pointer items-center gap-3 rounded-xl border p-4" :class="paymentMethod === method ? 'border-amber-800 bg-amber-50' : 'border-stone-200'">
                <input v-model="paymentMethod" type="radio" :value="method" />
                <span class="font-semibold capitalize">{{ method === 'mpesa' ? 'M-Pesa' : method === 'bank' ? 'Bank transfer' : method }}</span>
              </label>
            </div>
            <p class="mt-3 text-xs text-stone-500">Payment initiation currently uses the configured sandbox transaction flow. Live M-Pesa STK Push and card-provider processing require production gateway credentials and adapters; selecting a method here does not charge you.</p>
          </section>

          <section class="rounded-2xl border border-stone-200 bg-white p-5 sm:p-6">
            <h2 class="text-lg font-bold">5. Order notes <span class="font-normal text-stone-400">(optional)</span></h2>
            <textarea v-model="notes" maxlength="1000" rows="3" class="mt-3 w-full rounded-lg border border-stone-300 px-3 py-2.5" placeholder="Any extra delivery or collection notes…"></textarea>
          </section>
        </div>

        <aside class="rounded-2xl border border-stone-200 bg-white p-5 lg:sticky lg:top-6">
          <h2 class="text-lg font-bold">Order summary</h2>
          <div class="mt-4 space-y-3">
            <div v-for="item in items" :key="item.id" class="flex justify-between gap-3 text-sm">
              <div class="min-w-0"><p class="font-medium">{{ item.product?.name || 'Unavailable item' }}</p><p class="text-xs text-stone-500">Qty {{ item.quantity }}<span v-if="item.variation"> · {{ item.variation }}</span></p></div>
              <span class="shrink-0 font-mono">KSh {{ item.product ? Math.round((item.product.price + item.variationPriceDelta) * item.quantity).toLocaleString() : '—' }}</span>
            </div>
          </div>
          <div class="my-5 border-t border-stone-200"></div>
          <div class="space-y-3 text-sm">
            <div class="flex justify-between"><span class="text-stone-600">Subtotal</span><strong>KSh {{ Math.round(subtotal).toLocaleString() }}</strong></div>
            <div class="flex justify-between"><span class="text-stone-600">Discount</span><strong>- KSh {{ Math.round(couponDiscount).toLocaleString() }}</strong></div>
            <div class="flex justify-between"><span class="text-stone-600">{{ fulfilment === 'delivery' ? 'Delivery' : 'Collection' }}</span><strong>KSh {{ deliveryFee.toLocaleString() }}</strong></div>
          </div>
          <div class="my-5 border-t border-stone-200"></div>
          <div class="flex justify-between text-base"><span class="font-bold">Estimated total</span><strong class="font-mono text-xl">KSh {{ Math.round(estimatedTotal).toLocaleString() }}</strong></div>
          <p class="mt-2 text-xs text-stone-500">The server recalculates prices, stock, coupon eligibility and delivery charges when you place the order.</p>
          <button type="button" :disabled="submitting || !items.length || items.some(item => !item.product)" class="mt-6 w-full rounded-lg bg-amber-800 px-5 py-3.5 text-sm font-bold text-white hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-50" @click="placeOrder">
            {{ submitting ? 'Placing order…' : 'Place order & initiate payment' }}
          </button>
          <Link href="/cart" class="mt-4 block text-center text-sm font-semibold text-amber-800 hover:underline">← Return to cart</Link>
          <p class="mt-4 text-center text-xs text-stone-500">Secure session checkout · Inventory is reserved only after server-side validation.</p>
        </aside>
      </div>
    </div>
  </main>
</template>
