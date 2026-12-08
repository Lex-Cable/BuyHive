<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
interface SubcategoryItem { id: number; name: string; slug: string; products_count: number }
interface CategoryItem {
  id: number; name: string; slug: string; description?: string | null;
  image_path?: string | null; products_count: number; subcategories: SubcategoryItem[];
}
defineProps<{ categories: CategoryItem[] }>();
</script>

<template>
  <Head title="Shop by Category" />
  <main class="min-h-screen bg-[#FAF9F6] px-4 py-10 text-[#141619] sm:px-6">
    <div class="mx-auto max-w-[1280px]">
      <div class="mb-8">
        <Link href="/" class="text-sm font-semibold text-amber-800 hover:underline">← Back to BuyHive</Link>
        <p class="mt-5 text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Explore the marketplace</p>
        <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Shop by category</h1>
        <p class="mt-3 max-w-2xl text-stone-600">Browse BuyHive categories. Public listings must pass Stage-1 inspection and seller verification.</p>
      </div>
      <div v-if="categories.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <Link v-for="category in categories" :key="category.id" :href="'/categories/' + category.slug"
          class="group overflow-hidden rounded-2xl border border-stone-200 bg-white transition hover:-translate-y-0.5 hover:border-amber-700 hover:shadow-md">
          <div class="aspect-[16/9] bg-stone-100">
            <img v-if="category.image_path" :src="category.image_path" :alt="category.name" class="h-full w-full object-cover" />
            <div v-else class="flex h-full items-center justify-center text-3xl font-bold text-stone-300">{{ category.name.charAt(0) }}</div>
          </div>
          <div class="p-5">
            <h2 class="font-semibold group-hover:text-amber-800">{{ category.name }}</h2>
            <p v-if="category.description" class="mt-2 line-clamp-2 text-sm text-stone-600">{{ category.description }}</p>
            <div class="mt-4 flex items-center justify-between text-xs text-stone-500">
              <span>{{ category.subcategories.length }} subcategories</span>
              <span>{{ category.products_count }} inspected listings</span>
            </div>
          </div>
        </Link>
      </div>
      <div v-else class="rounded-2xl border border-stone-200 bg-white p-10 text-center text-stone-600">Categories are being prepared. Please check back soon.</div>
    </div>
  </main>
</template>
