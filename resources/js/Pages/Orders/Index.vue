<script setup>
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { kes, when, statusLabels, statusStyles } from '@/utils'
import { ReceiptText, ChevronRight, Ticket, RotateCcw, Trash2 } from '@lucide/vue'

defineOptions({ layout: AppLayout })
const props = defineProps({ orders: Array })

const sections = computed(() =>
  [
    { key: 'active', title: 'Active', orders: props.orders.filter((o) => ['pending', 'paid'].includes(o.status)) },
    { key: 'failed', title: 'Failed payments', orders: props.orders.filter((o) => o.status === 'failed') },
    { key: 'past', title: 'Past orders', orders: props.orders.filter((o) => o.status === 'collected') },
  ].filter((s) => s.orders.length),
)

const remove = (o) => router.delete(`/orders/${o.id}`, { preserveScroll: true })
const clearFailed = (count) => {
  if (confirm(`Remove ${count} failed ${count === 1 ? 'order' : 'orders'}?`)) {
    router.delete('/orders/failed', { preserveScroll: true })
  }
}
</script>

<template>
  <header class="p-4">
    <h1 class="text-2xl font-semibold">My orders</h1>
  </header>

  <div v-if="!orders.length" class="mx-4 rounded-2xl bg-gray-50 p-8 text-center">
    <ReceiptText class="mx-auto mb-2 h-8 w-8 text-gray-400" />
    <p class="text-sm text-gray-500">You have not ordered yet.</p>
    <Link href="/" class="mt-3 inline-block rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white">Browse the menu</Link>
  </div>

  <section v-for="s in sections" :key="s.key" class="mb-5 px-4">
    <div class="mb-2 flex items-center justify-between">
      <h2 class="text-sm font-semibold text-gray-500">{{ s.title }}</h2>
      <button v-if="s.key === 'failed'" class="flex items-center gap-1 text-xs text-red-600" @click="clearFailed(s.orders.length)">
        <Trash2 class="h-3.5 w-3.5" /> Clear all
      </button>
    </div>

    <div class="space-y-3">
      <div v-for="o in s.orders" :key="o.id" class="rounded-2xl shadow-sm ring-1 ring-gray-100">
        <Link :href="`/orders/${o.id}`" class="block p-4">
          <div class="flex items-center justify-between">
            <span class="font-semibold">Order #{{ o.id }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusStyles[o.status]">{{ statusLabels[o.status] }}</span>
          </div>
          <p class="mt-1 truncate text-sm text-gray-500">{{ o.items.map((i) => `${i.quantity} × ${i.name}`).join(', ') }}</p>
          <div class="mt-2 flex items-center justify-between text-sm">
            <span class="text-gray-400">{{ when(o.created_at) }}</span>
            <span class="flex items-center gap-1 font-semibold text-orange-500">
              <Ticket v-if="o.status === 'paid'" class="h-4 w-4" /> {{ kes(o.total) }} <ChevronRight class="h-4 w-4 text-gray-400" />
            </span>
          </div>
        </Link>

        <div v-if="o.status === 'failed'" class="flex gap-2 border-t p-3">
          <Link :href="`/orders/${o.id}`" class="flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-orange-500 py-2 text-sm font-semibold text-white">
            <RotateCcw class="h-4 w-4" /> Try again
          </Link>
          <button class="flex items-center gap-1.5 rounded-xl border border-gray-200 px-4 py-2 text-sm text-gray-600" @click="remove(o)">
            <Trash2 class="h-4 w-4" /> Remove
          </button>
        </div>
      </div>
    </div>
  </section>
</template>