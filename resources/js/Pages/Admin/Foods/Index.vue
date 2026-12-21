<script setup>
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { kes } from '@/utils'
import { Plus, Pencil, Trash2, ToggleLeft, ToggleRight, UtensilsCrossed } from '@lucide/vue'

defineOptions({ layout: AdminLayout })
defineProps({ foods: Array })

const toggle = (f) => router.patch(`/admin/foods/${f.id}/toggle`, {}, { preserveScroll: true })
const remove = (f) => {
  if (confirm(`Delete ${f.name}? Past orders will still show it.`)) {
    router.delete(`/admin/foods/${f.id}`, { preserveScroll: true })
  }
}
</script>

<template>
  <div class="mb-4 flex items-center justify-between">
    <h1 class="text-xl font-semibold">Foods</h1>
    <Link href="/admin/foods/create" class="flex items-center gap-1.5 rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white">
      <Plus class="h-4 w-4" /> Add food
    </Link>
  </div>

  <div v-if="!foods.length" class="rounded-2xl bg-white p-10 text-center ring-1 ring-gray-100">
    <UtensilsCrossed class="mx-auto mb-2 h-8 w-8 text-gray-400" />
    <p class="text-sm text-gray-500">No foods yet. Add your first one so students can order.</p>
  </div>

  <div v-else class="overflow-x-auto rounded-2xl bg-white ring-1 ring-gray-100">
    <table class="w-full text-left text-sm">
      <thead class="border-b bg-gray-50 text-gray-500">
        <tr>
          <th class="p-3 font-medium">Food</th>
          <th class="p-3 font-medium">Category</th>
          <th class="p-3 font-medium">Price</th>
          <th class="p-3 font-medium">Availability</th>
          <th class="p-3"></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="f in foods" :key="f.id" class="border-b last:border-0">
          <td class="p-3">
            <div class="flex items-center gap-3">
              <img v-if="f.image_url" :src="f.image_url" :alt="f.name" class="h-12 w-12 rounded-lg object-cover" />
              <span v-else class="flex h-12 w-12 items-center justify-center rounded-lg bg-orange-50 text-orange-400"><UtensilsCrossed class="h-5 w-5" /></span>
              <div>
                <p class="font-medium">{{ f.name }}</p>
                <p v-if="f.description" class="max-w-xs truncate text-xs text-gray-500">{{ f.description }}</p>
              </div>
            </div>
          </td>
          <td class="p-3 text-gray-600">{{ f.category }}</td>
          <td class="p-3 font-medium">{{ kes(f.price) }}</td>
          <td class="p-3">
            <button class="flex items-center gap-1.5" :class="f.is_available ? 'text-green-600' : 'text-gray-400'" @click="toggle(f)">
              <component :is="f.is_available ? ToggleRight : ToggleLeft" class="h-7 w-7" />
              <span class="text-xs">{{ f.is_available ? 'Available' : 'Not available' }}</span>
            </button>
          </td>
          <td class="p-3">
            <div class="flex justify-end gap-1">
              <Link :href="`/admin/foods/${f.id}/edit`" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Edit"><Pencil class="h-4 w-4" /></Link>
              <button class="rounded-lg p-2 text-red-500 hover:bg-red-50" title="Delete" @click="remove(f)"><Trash2 class="h-4 w-4" /></button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
