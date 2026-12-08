<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
interface SubcategoryItem { id: number; name: string; slug: string; products_count: number }
interface CategoryItem {
  id: number; name: string; slug: string; description?: string | null;
  image_path?: string | null; products_count: number; subcategories: SubcategoryItem[];
}
interface ProductItem {
  id: number; name: string; brand?: string | null; price: number; original_price?: number | null;
  county_name?: string | null; town: string; inspection_badge: string; images: string[];
}
interface PaginationLink { url: string | null; label: string; active: boolean }
defineProps<{
  category: CategoryItem;
  products: { data: ProductItem[]; links: PaginationLink[]; total: number };
  selectedSubcategory: string | null;
}>();
</script>

<template>
  <Head :title="category.name + ' — BuyHive'" />
  <main class="min-h-screen bg-[#FAF9F6] px-4 py-10 text-[#141619] sm:px-6">
    <div class="mx-auto max-w-[1280px]">
      <div class="mb-8">
        <Link href="/categories" class="text-sm font-semibold text-amber-800 hover:underline">← All categories</Link>
        <div class="mt-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">BuyHive category</p>
            <h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ category.name }}</h1>
            <p v-if="category.description" class="mt-3 max-w-2xl text-stone-600">{{ category.description }}</p>
          </div>
          <p class="text-sm text-stone-500">{{ products.total }} inspected listings</p>
        </div>
      </div>
      <nav v-if="category.subcategories.length" class="mb-8 flex flex-wrap gap-2" aria-label="Filter by subcategory">
        <Link :href="'/categories/' + category.slug" class="rounded-full border px-4 py-2 text-sm font-medium"
          :class="!selectedSubcategory ? 'border-amber-800 bg-amber-800 text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-amber-800'">All products</Link>
        <Link v-for="subcategory in category.subcategories" :key="subcategory.id"
          :href="'/categories/' + category.slug + '?subcategory=' + subcategory.slug"
          class="rounded-full border px-4 py-2 text-sm font-medium"
          :class="selectedSubcategory === subcategory.slug ? 'border-amber-800 bg-amber-800 text-white' : 'border-stone-300 bg-white text-stone-700 hover:border-amber-800'">
          {{ subcategory.name }} <span class="opacity-70">({{ subcategory.products_count }})</span>
        </Link>
      </nav>
      <div v-if="products.data.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <Link v-for="product in products.data" :key="product.id" :href="'/products/' + product.id"
          class="overflow-hidden rounded-2xl border border-stone-200 bg-white transition hover:border-amber-700 hover:shadow-md">
          <div class="aspect-[4/3] bg-stone-100">
            <img v-if="product.images[0]" :src="product.images[0]" :alt="product.name" class="h-full w-full object-cover" />
          </div>
          <div class="space-y-2 p-4">
            <p class="text-xs font-semibold text-emerald-700">{{ product.inspection_badge }}</p>
            <h2 class="line-clamp-2 min-h-10 text-sm font-semibold">{{ product.name }}</h2>
            <p v-if="product.brand" class="text-xs text-stone-500">{{ product.brand }}</p>
            <div class="flex items-baseline gap-2">
              <span class="font-mono text-base font-bold">KSh {{ Math.round(product.price).toLocaleString() }}</span>
              <span v-if="product.original_price" class="text-xs text-stone-400 line-through">KSh {{ Math.round(product.original_price).toLocaleString() }}</span>
            </div>
            <p class="text-xs text-stone-500">{{ [product.town, product.county_name].filter(Boolean).join(', ') }}</p>
          </div>
        </Link>
      </div>
      <div v-else class="rounded-2xl border border-stone-200 bg-white p-10 text-center">
        <h2 class="font-semibold">No inspected products in this selection yet</h2>
        <p class="mt-2 text-sm text-stone-600">Try another subcategory or return to all products in this category.</p>
        <Link :href="'/categories/' + category.slug" class="mt-5 inline-flex rounded-lg bg-amber-800 px-5 py-3 text-sm font-semibold text-white">View all products</Link>
      </div>
      <div v-if="products.links.length > 3" class="mt-8 flex flex-wrap justify-center gap-2">
        <template v-for="(link, index) in products.links" :key="index">
          <Link v-if="link.url" :href="link.url" class="rounded-lg border px-3 py-2 text-sm"
            :class="link.active ? 'border-amber-800 bg-amber-800 text-white' : 'border-stone-300 bg-white text-stone-700'"
            v-html="link.label" />
          <span v-else class="rounded-lg border border-stone-200 px-3 py-2 text-sm text-stone-300" v-html="link.label" />
        </template>
      </div>
    </div>
  </main>
</template>
